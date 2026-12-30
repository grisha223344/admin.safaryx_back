<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GenerationResource;
use App\Models\AiModel;
use App\Models\Generation;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class OverviewController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $recent = Generation::query()
            ->with(['user', 'aiModel'])
            ->latest()
            ->limit(6)
            ->get();

        $byStatus = Generation::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'users' => User::query()->count(),
            'users_week' => User::query()->where('created_at', '>=', now()->subDays(7))->count(),
            'generations' => Generation::query()->count(),
            'generations_today' => Generation::query()->where('created_at', '>=', now()->startOfDay())->count(),
            'failed' => (int) ($byStatus['failed'] ?? 0),
            'pending' => (int) ($byStatus['pending'] ?? 0),
            'completed' => (int) ($byStatus['completed'] ?? 0),
            'balances' => (int) User::query()->sum('token_balance'),
            'models' => AiModel::query()->count(),
            'models_active' => AiModel::query()->where('is_active', true)->count(),
            'recent' => GenerationResource::collection($recent)->resolve(),
        ]);
    }
}
