<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('generations', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('client_key', 36)->index();
            $table->foreignId('ai_model_id')->constrained()->cascadeOnDelete();
            $table->string('modality');
            $table->text('prompt');
            $table->string('source_image_path')->nullable();
            $table->string('status');
            $table->text('result_text')->nullable();
            $table->string('result_path')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['client_key', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('generations');
    }
};
