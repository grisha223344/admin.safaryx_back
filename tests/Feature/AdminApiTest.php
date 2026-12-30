<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AdminAction;
use App\Models\ChatCharacter;
use App\Models\ContentStory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_user_cannot_enter_the_admin(): void
    {
        User::query()->create([
            'name' => 'Демо',
            'email' => 'demo@safaryx.test',
            'password' => 'safaryx1',
            'token_balance' => 10,
        ]);

        $this->postJson('/api/login', [
            'email' => 'demo@safaryx.test',
            'password' => 'safaryx1',
        ])->assertStatus(422)->assertJsonPath('errors.email.0', 'Неверная почта или пароль.');
    }

    public function test_admin_can_sign_in_and_adjust_a_user(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Администратор',
            'email' => 'admin@safaryx.test',
            'password' => 'safaryx-admin',
            'is_active' => true,
        ]);

        $login = $this->postJson('/api/login', [
            'email' => 'admin@safaryx.test',
            'password' => 'safaryx-admin',
        ])->assertOk();

        $token = $login->json('token');
        $this->assertNotEmpty($token);
        $admin->refresh();
        $this->assertNotNull($admin->last_login_at);

        $this->getJson('/api/overview')->assertUnauthorized();
        $this->getJson('/api/models')->assertUnauthorized();

        config(['services.comfy.api_key' => 'test-key']);
        Http::fake([
            'https://cloud.comfy.org/api/billing/usage/timeseries' => Http::sequence()
                ->push(['summary' => ['balance' => ['amount_micros' => 4250, 'currency' => 'USD']]])
                ->push(['summary' => ['balance' => ['amount_micros' => 0, 'currency' => 'USD']]])
                ->push([], 403),
        ]);
        $this->withToken($token)->getJson('/api/models')
            ->assertOk()->assertJsonPath('balance.usd', 42.5)->assertJsonPath('balance.credits', 8967.5);
        $this->withToken($token)->getJson('/api/models')->assertJsonPath('balance.credits', 0);
        $this->withToken($token)->getJson('/api/models')->assertJsonPath('balance', null);

        $user = User::query()->create([
            'name' => 'Демо',
            'email' => 'demo@safaryx.test',
            'password' => 'safaryx1',
            'token_balance' => 10,
            'plan' => 'base',
        ]);

        $this->withToken($token)
            ->patchJson("/api/users/{$user->id}", [
                'token_balance' => 40,
                'plan' => 'pro',
            ])
            ->assertOk()
            ->assertJsonPath('data.token_balance', 40)
            ->assertJsonPath('data.plan', 'pro');

        $this->assertDatabaseHas('admin_actions', [
            'admin_id' => $admin->id,
            'action' => 'user.update',
            'subject_id' => $user->id,
        ]);
    }

    public function test_admin_cannot_remove_their_own_account(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Администратор',
            'email' => 'admin@safaryx.test',
            'password' => 'safaryx-admin',
            'is_active' => true,
        ]);
        $token = $this->postJson('/api/login', [
            'email' => 'admin@safaryx.test',
            'password' => 'safaryx-admin',
        ])->json('token');

        $this->withToken($token)
            ->deleteJson("/api/admins/{$admin->id}")
            ->assertStatus(422);

        $this->assertModelExists($admin);
        $this->assertSame(0, AdminAction::query()->count());
    }

    public function test_admin_can_add_a_story_world(): void
    {
        Admin::query()->create([
            'name' => 'Администратор',
            'email' => 'admin@safaryx.test',
            'password' => 'safaryx-admin',
            'is_active' => true,
        ]);
        $token = $this->postJson('/api/login', [
            'email' => 'admin@safaryx.test',
            'password' => 'safaryx-admin',
        ])->json('token');

        $this->withToken($token)->postJson('/api/content/stories', [
            'slug' => 'glass-harbor',
            'name' => 'Стеклянная гавань',
            'category' => 'future',
            'image' => '/creative/planet.webp',
            'description' => 'Порт, где приливы ходят по расписанию диспетчера.',
            'opening' => 'Начни историю в стеклянной гавани.',
            'sort_order' => 3,
            'is_active' => true,
        ])->assertCreated()->assertJsonPath('data.slug', 'glass-harbor');

        $this->assertTrue(ContentStory::query()->where('slug', 'glass-harbor')->exists());

        Storage::fake('creative');
        $id = ContentStory::query()->where('slug', 'glass-harbor')->value('id');
        $form = [
            '_method' => 'PATCH',
            'slug' => 'glass-harbor',
            'name' => 'Диспетчер',
            'category' => 'life',
            'kind' => 'character',
            'image' => '/creative/planet.webp',
            'description' => 'Диспетчер порта.',
            'backstory' => 'Прилив опаздывает.',
            'system_prompt' => 'Говори от лица диспетчера.',
            'use_reference' => '1',
            'sort_order' => '3',
            'is_active' => '1',
        ];
        $this->withToken($token)->post("/api/content/stories/{$id}", $form)
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $response = $this->withToken($token)->post("/api/content/stories/{$id}", [
            ...$form,
            'image_file' => UploadedFile::fake()->image('portrait.jpg'),
        ])->assertOk()
            ->assertJsonPath('data.use_reference', true)
            ->assertJsonPath('data.system_prompt', $form['system_prompt'])
            ->assertJsonPath('data.backstory', $form['backstory']);
        Storage::disk('creative')->assertExists(basename($response->json('data.image')));
    }

    public function test_admin_can_add_a_chat_character_without_charging_the_account(): void
    {
        Admin::query()->create([
            'name' => 'Администратор',
            'email' => 'admin@safaryx.test',
            'password' => 'safaryx-admin',
            'is_active' => true,
        ]);
        $user = User::query()->create([
            'name' => 'Демо',
            'email' => 'demo@safaryx.test',
            'password' => 'safaryx1',
            'token_balance' => 92,
        ]);
        $token = $this->postJson('/api/login', [
            'email' => 'admin@safaryx.test',
            'password' => 'safaryx-admin',
        ])->json('token');

        $this->withToken($token)->postJson('/api/content/characters', [
            'user_id' => $user->id,
            'name' => 'Ночной диспетчер',
            'persona' => 'Держит порт.',
            'manner' => 'Коротко.',
            'rules' => '',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Ночной диспетчер')
            ->assertJsonPath('data.user.email', 'demo@safaryx.test');

        $this->assertSame(92, $user->fresh()->token_balance);
        $this->assertSame(1, ChatCharacter::query()->count());
    }
}
