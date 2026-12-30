<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminResource;
use App\Models\Admin;
use App\Models\AdminAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function index(): JsonResponse
    {
        $admins = Admin::query()->orderBy('name')->get();

        return response()->json([
            'data' => AdminResource::collection($admins)->resolve(),
        ]);
    }

    public function show(Admin $admin): AdminResource
    {
        return new AdminResource($admin);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', 'unique:admins,email'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'name.required' => 'Напишите имя.',
            'email.required' => 'Напишите почту.',
            'email.unique' => 'Такая почта уже есть среди администраторов.',
            'password.min' => 'Пароль короче 8 символов.',
        ]);

        $admin = Admin::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_active' => true,
        ]);

        /** @var Admin $actor */
        $actor = $request->user();
        AdminAction::write($actor, 'admin.create', $admin, 'Добавлен '.$admin->email);

        return (new AdminResource($admin))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, Admin $admin): AdminResource
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:80'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($admin->id)],
            'password' => ['sometimes', 'nullable', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'email.unique' => 'Такая почта уже есть среди администраторов.',
            'password.min' => 'Пароль короче 8 символов.',
        ]);

        /** @var Admin $actor */
        $actor = $request->user();

        if (array_key_exists('is_active', $data) && $data['is_active'] === false) {
            $this->guardActiveAdmin($actor, $admin);
        }

        if (array_key_exists('password', $data) && ($data['password'] === null || $data['password'] === '')) {
            unset($data['password']);
        }

        $admin->fill($data);
        $admin->save();

        $summary = $admin->is_active
            ? 'Обновлён '.$admin->email
            : 'Отключён '.$admin->email;
        AdminAction::write($actor, 'admin.update', $admin, $summary);

        return new AdminResource($admin);
    }

    public function destroy(Request $request, Admin $admin): JsonResponse
    {
        /** @var Admin $actor */
        $actor = $request->user();
        $this->guardActiveAdmin($actor, $admin);

        $email = $admin->email;
        $admin->delete();
        AdminAction::write($actor, 'admin.delete', null, 'Удалён '.$email);

        return response()->json(['ok' => true]);
    }

    private function guardActiveAdmin(Admin $actor, Admin $admin): void
    {
        if ($actor->id === $admin->id) {
            throw ValidationException::withMessages([
                'admin' => 'Нельзя отключить или удалить свою учётную запись.',
            ]);
        }

        $others = Admin::query()
            ->where('is_active', true)
            ->whereKeyNot($admin->id)
            ->exists();

        if ($admin->is_active && ! $others) {
            throw ValidationException::withMessages([
                'admin' => 'Нужен хотя бы один активный администратор.',
            ]);
        }
    }
}
