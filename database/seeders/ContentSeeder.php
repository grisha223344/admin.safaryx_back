<?php

namespace Database\Seeders;

use App\Models\ContentStory;
use App\Models\ContentTemplate;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    /**
     * Fill templates and stories once. Later edits in the admin are kept.
     */
    public function run(): void
    {
        $path = database_path('seeders/data/content.json');
        if (! is_file($path)) {
            return;
        }

        /** @var array{templates?: array<int, array<string, mixed>>, stories?: array<int, array<string, mixed>>} $data */
        $data = json_decode((string) file_get_contents($path), true) ?? [];

        foreach ($data['templates'] ?? [] as $index => $row) {
            ContentTemplate::query()->firstOrCreate(
                ['slug' => $row['id']],
                [
                    'name' => $row['name'],
                    'modality' => $row['modality'],
                    'collection' => $row['collection'],
                    'category' => $row['category'],
                    'image' => $row['image'],
                    'model' => $row['model'],
                    'prompt' => $row['prompt'],
                    'aspect_ratio' => $row['aspectRatio'] ?? null,
                    'video_source' => $row['videoSource'] ?? null,
                    'input_mode' => $row['inputMode'] ?? null,
                    'sort_order' => $index,
                    'is_active' => true,
                ],
            );
        }

        foreach ($data['stories'] ?? [] as $index => $row) {
            ContentStory::query()->firstOrCreate(
                ['slug' => $row['id']],
                [
                    'name' => $row['name'],
                    'category' => $row['category'],
                    'image' => $row['image'],
                    'description' => $row['description'],
                    'opening' => $row['opening'],
                    'sort_order' => $index,
                    'is_active' => true,
                ],
            );
        }
    }
}
