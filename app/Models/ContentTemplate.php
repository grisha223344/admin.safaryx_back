<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'slug',
    'name',
    'modality',
    'collection',
    'category',
    'image',
    'model',
    'prompt',
    'aspect_ratio',
    'video_source',
    'input_mode',
    'sort_order',
    'is_active',
])]
class ContentTemplate extends Model
{
    public function inputMode(): string
    {
        return $this->input_mode ?? ($this->video_source === 'reference' ? 'photo_prompt' : 'prompt');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
