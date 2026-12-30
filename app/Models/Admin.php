<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['name', 'email', 'password', 'is_active', 'last_login_at'])]
#[Hidden(['password'])]
class Admin extends Authenticatable
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<AdminToken, $this>
     */
    public function tokens(): HasMany
    {
        return $this->hasMany(AdminToken::class);
    }

    /**
     * @return HasMany<AdminAction, $this>
     */
    public function actions(): HasMany
    {
        return $this->hasMany(AdminAction::class);
    }
}
