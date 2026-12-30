<?php

namespace App\Http\Resources;

use App\Models\Generation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Generation
 */
class GenerationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $meta = $this->meta ?? [];

        return [
            'id' => $this->id,
            'public_id' => $this->public_id,
            'modality' => $this->modality,
            'prompt' => $this->prompt,
            'status' => $this->status,
            'error' => is_string($meta['error'] ?? null) ? $meta['error'] : null,
            'result_url' => $this->resultUrl(),
            'text_preview' => $this->modality === 'text' && $this->result_text !== null
                ? mb_substr($this->result_text, 0, 100)
                : null,
            'has_source' => $this->source_image_path !== null,
            'user' => $this->user === null ? null : [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ],
            'model' => $this->aiModel === null ? null : [
                'id' => $this->aiModel->id,
                'name' => $this->aiModel->name,
                'slug' => $this->aiModel->slug,
            ],
            'created_at' => $this->created_at,
        ];
    }

    private function resultUrl(): ?string
    {
        if ($this->result_path === null || $this->result_path === '') {
            return null;
        }

        return rtrim((string) config('services.media.url'), '/').'/storage/'.$this->result_path;
    }
}
