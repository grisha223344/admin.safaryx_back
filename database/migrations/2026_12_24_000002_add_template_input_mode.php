<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_templates', function (Blueprint $table) {
            $table->string('input_mode')->nullable();
        });
        DB::table('content_templates')->where('video_source', 'reference')->update(['input_mode' => 'photo_prompt']);
        DB::table('content_templates')->whereIn('slug', ['pet-studio', 'sneaker'])->update(['input_mode' => 'photo_prompt']);
        DB::table('content_templates')->whereIn('slug', ['monochrome-man', 'video-cat'])->update(['input_mode' => 'photo']);
    }

    public function down(): void
    {
        Schema::table('content_templates', function (Blueprint $table) {
            $table->dropColumn('input_mode');
        });
    }
};
