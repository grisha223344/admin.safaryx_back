<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['admin_id', 'token_hash'])]
class AdminToken extends Model
{
    /**
     * @return BelongsTo<Admin, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public static function issue(Admin $admin): string
    {
        $plain = Str::random(48);

        static::query()->create([
            'admin_id' => $admin->id,
            'token_hash' => hash('sha256', $plain),
        ]);

        return $plain;
    }
}
