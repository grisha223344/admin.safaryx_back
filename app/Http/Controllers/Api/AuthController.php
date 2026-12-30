<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminResource;
use App\Models\Admin;
use App\Models\AdminToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Напишите почту.',
            'password.required' => 'Напишите пароль.',
        ]);

        $admin = Admin::query()->where('email', $data['email'])->first();

        if ($admin === null || ! Hash::check($data['password'], $admin->password)) {
            throw ValidationException::withMessages([
                'email' => 'Неверная почта или пароль.',
            ]);
        }

        if (! $admin->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Этот администратор отключён.',
            ]);
        }

        $admin->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'token' => AdminToken::issue($admin),
            'admin' => (new AdminResource($admin))->resolve(),
        ]);
    }

    public function me(Request $request): AdminResource
    {
        /** @var Admin $admin */
        $admin = $request->user();

        return new AdminResource($admin);
    }

    public function logout(Request $request): JsonResponse
    {
        $plain = $request->bearerToken();

        if ($plain) {
            AdminToken::query()->where('token_hash', hash('sha256', $plain))->delete();
        }

        return response()->json(['ok' => true]);
    }
}
