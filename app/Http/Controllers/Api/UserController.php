<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Admin;
use App\Models\AdminAction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $page = User::query()
            ->withCount('generations')
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($inner) use ($needle) {
                    $inner->whereRaw('lower(email) like ?', [$needle])
                        ->orWhereRaw('lower(name) like ?', [$needle]);
                });
            })
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => UserResource::collection($page)->resolve(),
            'meta' => $this->pageMeta($page),
        ]);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->loadCount('generations'));
    }

    public function update(Request $request, User $user): UserResource
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:80'],
            'plan' => ['sometimes', 'string', 'in:base,lite,pro,max'],
            'token_balance' => ['sometimes', 'integer', 'min:0', 'max:10000000'],
        ], [
            'plan.in' => 'Тариф: base, lite, pro или max.',
            'token_balance.min' => 'Баланс не может быть отрицательным.',
        ]);

        $before = [
            'name' => $user->name,
            'plan' => $user->plan ?? 'base',
            'token_balance' => $user->token_balance,
        ];

        $user->fill($data);
        $user->save();

        /** @var Admin $admin */
        $admin = $request->user();
        $changes = [];

        if (array_key_exists('token_balance', $data) && $before['token_balance'] !== $user->token_balance) {
            $changes[] = "баланс {$before['token_balance']} → {$user->token_balance}";
        }

        if (array_key_exists('plan', $data) && $before['plan'] !== ($user->plan ?? 'base')) {
            $changes[] = "тариф {$before['plan']} → {$user->plan}";
        }

        if (array_key_exists('name', $data) && $before['name'] !== $user->name) {
            $changes[] = 'имя изменено';
        }

        if ($changes !== []) {
            AdminAction::write($admin, 'user.update', $user, $user->email.': '.implode(', ', $changes));
        }

        $user->loadCount('generations');

        return new UserResource($user);
    }
}
