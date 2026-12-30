<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['photo' => 10, 'video' => 50, 'text' => 2] as $modality => $price) {
            DB::table('ai_models')->where('modality', $modality)->update(['token_cost' => $price]);
        }
    }

    public function down(): void
    {
        foreach (['seedream' => 8, 'nano-banana' => 6, 'seedance' => 28, 'wan' => 18] as $slug => $price) {
            DB::table('ai_models')->where('slug', $slug)->update(['token_cost' => $price]);
        }
    }
};
