#!/bin/sh
set -eu

cd /var/www/html

export COMPOSER_ALLOW_SUPERUSER=1
export HOME="${HOME:-/tmp}"
export COMPOSER_HOME="${COMPOSER_HOME:-/tmp/composer}"
mkdir -p "$COMPOSER_HOME" storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R ugo+rwX storage bootstrap/cache

echo "Waiting for PostgreSQL..."
attempt=0
until php -r '
  $dsn = sprintf(
      "pgsql:host=%s;port=%s;dbname=%s;sslmode=%s",
      getenv("DB_HOST"),
      getenv("DB_PORT"),
      getenv("DB_DATABASE"),
      getenv("DB_SSLMODE") ?: "prefer",
  );
  new PDO($dsn, getenv("DB_USERNAME"), getenv("DB_PASSWORD"));
' >/dev/null 2>&1; do
  attempt=$((attempt + 1))
  if [ "$attempt" -gt 40 ]; then
    echo "PostgreSQL did not become ready" >&2
    exit 1
  fi
  sleep 1
done

if [ ! -f vendor/autoload.php ]; then
  composer install --no-interaction --prefer-dist
fi

if [ ! -f .env ]; then
  cp .env.example .env
fi

# php artisan serve starts php -S without the container environment.
# Requests then read .env, so runtime values must be written there first.
php docker/sync-env.php

if ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --force --no-interaction
fi

php artisan migrate --force --no-interaction
php artisan db:seed --force --no-interaction

exec "$@"
