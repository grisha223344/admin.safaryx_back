<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminAction;
use App\Models\ChatCharacter;
use App\Models\ContentStory;
use App\Models\ContentTemplate;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ContentController extends Controller
{
    public function templates(): JsonResponse
    {
        return response()->json([
            'data' => ContentTemplate::query()->orderBy('sort_order')->orderBy('id')->get()->map(fn (ContentTemplate $template) => $this->templatePayload($template)),
        ]);
    }

    public function showTemplate(ContentTemplate $template): JsonResponse
    {
        return response()->json(['data' => $this->templatePayload($template)]);
    }

    public function storeTemplate(Request $request): JsonResponse
    {
        $template = ContentTemplate::query()->create($this->templateData($request));
        $this->log($request, 'content.template', $template, 'Добавлен шаблон '.$template->name);

        return response()->json(['data' => $this->templatePayload($template)], 201);
    }

    public function updateTemplate(Request $request, ContentTemplate $template): JsonResponse
    {
        $template->fill($this->templateData($request, $template));
        $template->save();
        $this->log($request, 'content.template', $template, 'Обновлён шаблон '.$template->name);

        return response()->json(['data' => $this->templatePayload($template)]);
    }

    public function destroyTemplate(Request $request, ContentTemplate $template): JsonResponse
    {
        $name = $template->name;
        $template->delete();
        $this->log($request, 'content.template', null, 'Удалён шаблон '.$name);

        return response()->json(['ok' => true]);
    }

    public function stories(): JsonResponse
    {
        return response()->json([
            'data' => ContentStory::query()->with('user')->orderBy('sort_order')->orderBy('id')->get()->map(fn (ContentStory $story) => $this->storyPayload($story)),
        ]);
    }

    public function showStory(ContentStory $story): JsonResponse
    {
        $story->loadMissing('user');

        return response()->json(['data' => $this->storyPayload($story)]);
    }

    public function storeStory(Request $request): JsonResponse
    {
        $story = ContentStory::query()->create($this->storyData($request));
        $this->log($request, 'content.story', $story, 'Добавлен персонаж '.$story->name);

        return response()->json(['data' => $this->storyPayload($story)], 201);
    }

    public function updateStory(Request $request, ContentStory $story): JsonResponse
    {
        $story->fill($this->storyData($request, $story));
        $story->save();
        $this->log($request, 'content.story', $story, 'Обновлён персонаж '.$story->name);

        return response()->json(['data' => $this->storyPayload($story)]);
    }

    public function destroyStory(Request $request, ContentStory $story): JsonResponse
    {
        $name = $story->name;
        $story->delete();
        $this->log($request, 'content.story', null, 'Удалён персонаж '.$name);

        return response()->json(['ok' => true]);
    }

    public function characters(): JsonResponse
    {
        $rows = ChatCharacter::query()->with('user')->latest()->get()->map(fn (ChatCharacter $character) => $this->characterPayload($character));

        return response()->json(['data' => $rows]);
    }

    public function showCharacter(ChatCharacter $character): JsonResponse
    {
        $character->load('user');

        return response()->json(['data' => $this->characterPayload($character)]);
    }

    public function storeCharacter(Request $request): JsonResponse
    {
        $character = ChatCharacter::query()->create($this->characterData($request));
        $character->load('user');
        $this->log($request, 'content.character', $character, 'Добавлен персонаж '.$character->name);

        return response()->json(['data' => $this->characterPayload($character)], 201);
    }

    public function updateCharacter(Request $request, ChatCharacter $character): JsonResponse
    {
        $character->fill($this->characterData($request));
        $character->save();
        $character->load('user');
        $this->log($request, 'content.character', $character, 'Обновлён персонаж '.$character->name);

        return response()->json(['data' => $this->characterPayload($character)]);
    }

    public function destroyCharacter(Request $request, ChatCharacter $character): JsonResponse
    {
        $name = $character->name;
        $character->delete();
        $this->log($request, 'content.character', null, 'Удалён персонаж '.$name);

        return response()->json(['ok' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function templateData(Request $request, ?ContentTemplate $current = null): array
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('content_templates', 'slug')->ignore($current?->id)],
            'name' => ['required', 'string', 'max:120'],
            'modality' => ['required', 'in:photo,video,text'],
            'collection' => ['required', 'in:personal,business'],
            'category' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'image' => ['required', 'string', 'max:500'],
            'model' => ['required', 'string', 'max:80', Rule::exists('ai_models', 'slug')
                ->where('is_active', true)->where('modality', $request->input('modality'))],
            'prompt' => ['required', 'string', 'max:4000'],
            'aspect_ratio' => ['nullable', 'string', 'max:12'],
            'video_source' => ['nullable', 'in:text,reference'],
            'input_mode' => ['nullable', 'in:prompt,photo,photo_prompt'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ], [
            'slug.unique' => 'Такой адрес шаблона уже есть.',
            'slug.regex' => 'Адрес: латиница, цифры и дефис.',
            'category.regex' => 'Категория: латиница, цифры и дефис.',
        ]);

        $data['aspect_ratio'] = $data['aspect_ratio'] ?: null;
        $data['input_mode'] = $data['modality'] === 'text' ? 'prompt' : ($data['input_mode'] ??
            (($data['video_source'] ?? null) === 'reference' ? 'photo_prompt' : 'prompt'));
        $data['video_source'] = $data['modality'] === 'video'
            ? ($data['input_mode'] === 'prompt' ? 'text' : 'reference')
            : null;

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function storyData(Request $request, ?ContentStory $current = null): array
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::notIn(['default']), Rule::unique('content_stories', 'slug')->ignore($current?->id)],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'image' => ['nullable', 'string', 'max:500'],
            'image_file' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'description' => ['required', 'string', 'max:500'],
            'opening' => ['required_without:system_prompt', 'nullable', 'string', 'max:4000'],
            'kind' => ['sometimes', 'in:character,world'],
            'system_prompt' => ['sometimes', 'required', 'string', 'max:4000'],
            'backstory' => ['required_with:system_prompt', 'nullable', 'string', 'max:4000'],
            'use_reference' => ['sometimes', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ], [
            'slug.unique' => 'Такой адрес персонажа уже есть.',
            'slug.regex' => 'Адрес: латиница, цифры и дефис.',
            'category.regex' => 'Категория: латиница, цифры и дефис.',
            'image_file.max' => 'Размер изображения не должен превышать 8 МБ.',
            'image_file.mimes' => 'Загрузите JPG, PNG или WebP.',
        ]);

        $data['opening'] ??= $current?->opening ?? '';
        $data['image'] ??= '';
        $data['kind'] ??= $current?->kind ?? 'world';
        $data['use_reference'] ??= $current?->use_reference ?? ($data['kind'] === 'character');
        if ($request->hasFile('image_file')) {
            $data['image'] = '/creative/'.$request->file('image_file')->store('', 'creative');
            unset($data['image_file']);
        }
        if ($data['use_reference']) {
            if (! preg_match('~^/creative/([a-zA-Z0-9_-]+\.(?:webp|png|jpe?g))$~D', $data['image'], $match)
                || ! Storage::disk('creative')->exists($match[1])) {
                throw ValidationException::withMessages(['image' => 'Для закрепления внешности загрузите фото или укажите существующий файл из /creative/.']);
            }
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function templatePayload(ContentTemplate $template): array
    {
        return [
            'id' => $template->id,
            'slug' => $template->slug,
            'name' => $template->name,
            'modality' => $template->modality,
            'collection' => $template->collection,
            'category' => $template->category,
            'image' => $template->image,
            'model' => $template->model,
            'prompt' => $template->prompt,
            'aspect_ratio' => $template->aspect_ratio,
            'video_source' => $template->video_source,
            'input_mode' => $template->inputMode(),
            'sort_order' => $template->sort_order,
            'is_active' => $template->is_active,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function storyPayload(ContentStory $story): array
    {
        return [
            'id' => $story->id,
            'slug' => $story->slug,
            'name' => $story->name,
            'category' => $story->category,
            'image' => $story->image,
            'description' => $story->description,
            'opening' => $story->opening,
            'kind' => $story->kind ?? 'world',
            'system_prompt' => $story->system_prompt ?? $story->opening,
            'backstory' => $story->backstory ?? $story->description,
            'use_reference' => (bool) $story->use_reference,
            'sort_order' => $story->sort_order,
            'is_active' => $story->is_active,
            'user' => $story->user ? [
                'id' => $story->user->id,
                'name' => $story->user->name,
                'email' => $story->user->email,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function characterData(Request $request): array
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'name' => ['required', 'string', 'max:40'],
            'persona' => ['required', 'string', 'max:500'],
            'manner' => ['required', 'string', 'max:300'],
            'rules' => ['nullable', 'string', 'max:1000'],
        ], [
            'user_id.required' => 'Выберите аккаунт.',
            'user_id.exists' => 'Такого аккаунта нет.',
            'name.required' => 'Напишите имя персонажа.',
            'persona.required' => 'Опишите, кто это.',
            'manner.required' => 'Опишите, как персонаж говорит.',
        ]);
        $data['name'] = trim($data['name']);
        $data['persona'] = trim($data['persona']);
        $data['manner'] = trim($data['manner']);
        $data['rules'] = trim((string) ($data['rules'] ?? '')) ?: null;

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function characterPayload(ChatCharacter $character): array
    {
        $user = $character->user;

        return [
            'id' => $character->id,
            'user_id' => $character->user_id,
            'user' => $user instanceof User ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ] : null,
            'name' => $character->name,
            'persona' => $character->persona,
            'manner' => $character->manner,
            'rules' => $character->rules,
        ];
    }

    private function log(Request $request, string $action, ContentTemplate|ContentStory|ChatCharacter|null $subject, string $summary): void
    {
        /** @var Admin $admin */
        $admin = $request->user();
        AdminAction::write($admin, $action, $subject, $summary);
    }
}
