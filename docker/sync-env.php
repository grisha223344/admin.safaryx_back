<?php

$path = '.env';
$lines = is_file($path) ? file($path, FILE_IGNORE_NEW_LINES) : [];
$keys = [];

foreach ($lines as $line) {
    if (preg_match('/^([A-Z][A-Z0-9_]*)=/', $line, $match) === 1) {
        $keys[$match[1]] = true;
    }
}

foreach ([
    'APP_NAME', 'APP_ENV', 'APP_KEY', 'APP_DEBUG', 'APP_URL', 'APP_LOCALE',
    'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME',
    'DB_PASSWORD', 'DB_SSLMODE', 'CORS_ALLOWED_ORIGINS', 'MEDIA_URL',
    'COMFY_BASE_URL', 'COMFY_API_KEY', 'CREATIVE_PATH', 'LOG_LEVEL',
] as $key) {
    $keys[$key] = true;
}

$updates = [];
foreach (array_keys($keys) as $key) {
    $value = getenv($key);
    if ($value === false) {
        continue;
    }
    $updates[$key] = encodeEnv($value);
}

$seen = [];
foreach ($lines as $index => $line) {
    if (preg_match('/^([A-Z][A-Z0-9_]*)=/', $line, $match) !== 1) {
        continue;
    }
    $key = $match[1];
    if (! array_key_exists($key, $updates)) {
        continue;
    }
    $lines[$index] = $key.'='.$updates[$key];
    $seen[$key] = true;
}

foreach ($updates as $key => $value) {
    if (! isset($seen[$key])) {
        $lines[] = $key.'='.$value;
    }
}

file_put_contents($path, implode(PHP_EOL, $lines).PHP_EOL);

function encodeEnv(string $value): string
{
    if ($value === '' || preg_match('/[\s#"\'\\\\$]/', $value) === 1) {
        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }

    return $value;
}
