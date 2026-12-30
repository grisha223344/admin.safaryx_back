<?php

namespace App\Http\Middleware;

use App\Models\AdminToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAdminToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        $token = $plain
            ? AdminToken::query()->where('token_hash', hash('sha256', $plain))->first()
            : null;
        $admin = $token?->admin;

        if ($admin === null || ! $admin->is_active) {
            abort(401, 'Нужно войти в админку.');
        }

        $request->setUserResolver(fn () => $admin);

        return $next($request);
    }
}
