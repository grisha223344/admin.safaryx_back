<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'plan' => $this->plan ?? 'base',
            'token_balance' => $this->token_balance,
            'email_verified_at' => $this->email_verified_at,
            'has_google' => $this->google_subject !== null,
            'has_telegram' => $this->telegram_subject !== null,
            'generations_count' => $this->generations_count ?? $this->generations()->count(),
            'created_at' => $this->created_at,
        ];
    }
}
