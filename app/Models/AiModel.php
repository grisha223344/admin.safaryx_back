<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'slug',
    'name',
    'modality',
    'description',
    'accepts_image',
    'requires_image',
    'provider',
    'sort_order',
    'is_active',
    'token_cost',
    'pricing',
])]
class AiModel extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accepts_image' => 'boolean',
            'requires_image' => 'boolean',
            'is_active' => 'boolean',
            'token_cost' => 'integer',
            'pricing' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Generation, $this>
     */
    public function generations(): HasMany
    {
        return $this->hasMany(Generation::class);
    }
}
