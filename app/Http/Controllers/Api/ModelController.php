<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ModelController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $models = AiModel::query()->where('is_active', true)->orderBy('sort_order')
            ->get()->map->only(['name', 'slug', 'modality', 'provider', 'token_cost', 'pricing']);

        return response()->json([
            'models' => $models,
            'balance' => $request->boolean('balance', true) ? $this->balance() : null,
        ]);
    }

    private function balance(): ?array
    {
        $key = config('services.comfy.api_key');
        if (! $key) {
            return null;
        }

        try {
            $response = Http::acceptJson()->withHeaders(['X-API-Key' => $key])
                ->connectTimeout(3)->timeout(6)
                ->get(config('services.comfy.base_url').'/api/billing/usage/timeseries');
        } catch (ConnectionException) {
            return null;
        }

        $amount = $response->json('summary.balance.amount_micros');
        if (! $response->successful() || ! is_numeric($amount) || $response->json('summary.balance.currency', 'USD') !== 'USD') {
            return null;
        }

        // The balance fields use cents despite the _micros suffix.
        $usd = (float) $amount / 100;

        return ['usd' => $usd, 'credits' => round($usd * 211, 2)];
    }
}
