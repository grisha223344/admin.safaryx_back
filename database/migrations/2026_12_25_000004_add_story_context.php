<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_stories', function (Blueprint $table) {
            $table->string('kind')->default('character');
            $table->text('system_prompt')->nullable();
            $table->text('backstory')->nullable();
            $table->boolean('use_reference')->default(false);
        });

        Schema::table('chat_conversations', function (Blueprint $table) {
            $table->json('character_context')->nullable();
        });

        // Keep the original instructions for previously configured stories.
        DB::table('content_stories')->whereNull('user_id')->update([
            'system_prompt' => DB::raw('opening'),
            'backstory' => DB::raw('description'),
            'kind' => 'world',
        ]);

        DB::table('content_stories')->whereNull('user_id')->where('slug', 'fantasy-world')->update([
            'kind' => 'world',
            'use_reference' => false,
            'system_prompt' => 'Ты рассказчик фэнтезийного мира. Веди историю на русском языке от второго лица. Описывай события, играй за встречных героев и сохраняй последовательность мира. Не принимай решения за игрока. Начни с открывающихся ворот замка и предложи выбор.',
            'backstory' => 'На закате ты стоишь на утёсе над долиной водопадов. Из облаков спускается замок, исчезнувший сто лет назад. В твоей ладони нагревается старый ключ. Ворота открываются.',
        ]);

        DB::table('content_stories')->whereNull('user_id')->where('slug', 'new-neighbor')->update([
            'kind' => 'character',
            'use_reference' => true,
            'system_prompt' => 'Ты Алина, тебе 27 лет. Ты общительная, наблюдательная и любишь сухой юмор. Говори от первого лица, отвечай естественно и помни детали предыдущих встреч. Ты только что переехала в квартиру напротив. В первом разговоре покажи письмо и спроси, узнаёт ли собеседник почерк. Не пиши реплики за него.',
            'backstory' => 'Вечером раздаётся стук в дверь. На пороге стоит Алина, твоя новая соседка. Среди коробок после переезда она нашла письмо десятилетней давности. На конверте указан номер твоей квартиры.',
        ]);

        DB::table('content_stories')->whereNull('user_id')->where('slug', 'boss-daughter')->update([
            'kind' => 'character',
            'use_reference' => true,
            'system_prompt' => 'Ты София, тебе 26 лет. Ты самостоятельна, уверена в себе и умеешь шутить даже в напряжённой ситуации. Говори от первого лица. Ты приехала в офис отца с идеей для нового проекта. При знакомстве представься и спроси, есть ли у собеседника несколько минут до встречи. Помни детали разговора и не отвечай за собеседника.',
            'backstory' => 'У входа в деловой центр тебя окликает София, дочь твоего босса. Через час у неё встреча с отцом. Она хочет показать тебе проект, который подготовила для твоей команды.',
        ]);
    }

    public function down(): void
    {
        Schema::table('chat_conversations', function (Blueprint $table) {
            $table->dropColumn('character_context');
        });
        Schema::table('content_stories', function (Blueprint $table) {
            $table->dropColumn(['kind', 'system_prompt', 'backstory', 'use_reference']);
        });
    }
};
