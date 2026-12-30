<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'slug',
    'name',
    'category',
    'image',
    'description',
    'opening',
    'kind',
    'system_prompt',
    'backstory',
    'use_reference',
    'sort_order',
    'is_active',
])]
class ContentStory extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'use_reference' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
