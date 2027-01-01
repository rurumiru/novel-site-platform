<?php

namespace App\Forum\Http;

use App\Forum\Models\Thread;
use App\Forum\Services\AccessService;
use App\Models\Chapter;
use App\Models\Novel;
use App\Models\User;
use App\Services\BookVisibility;
use App\Services\ReviewContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TopicRequest extends FormRequest
{
    public const ROLES = ['author'=>'Авторы', 'editor'=>'Редакторы', 'translator'=>'Переводчики', 'premium_reader'=>'Читатели Plus'];

    public function authorize(): bool
    {
        $section = $this->route('section');
        $thread = $this->route('thread');
        if ($thread) {
            abort_unless($thread->section_id === $section->id, 404);
            return $this->user()->can('update', $thread);
        }
        return app(AccessService::class)->canCreateThreadInSection($this->user(), $section);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('_tags') && !is_array($this->input('_tags'))) {
            $tags = collect(explode(',', (string) $this->input('_tags')))
                ->map(fn ($value) => Str::squish(ltrim(trim($value), '#')))
                ->filter(fn ($value) => $value !== '')->unique(fn ($value) => Str::slug($value));
            $this->merge(['tags'=>$tags->values()->all()]);
        }
    }

    public function rules(): array
    {
        return [
            'title'=>'required|string|min:3|max:200',
            'body'=>'required|string|min:5|max:'.($this->input('format') === 'html' ? 200000 : 30000),
            'format'=>'nullable|in:html,markdown',
            'novel_id'=>'nullable|integer|min:1',
            'chapter_id'=>'nullable|integer|min:1',
            'tags'=>'array|max:8',
            'tags.*'=>['required','string','max:40', function ($field, $value, $fail) {
                if (is_string($value) && Str::slug($value) === '') $fail('Добавьте в тег буквы или цифры.');
            }],
            'visibility'=>'sometimes|in:public,private_roles,private_users',
            'allowed_roles'=>'required_if:visibility,private_roles|array',
            'allowed_roles.*'=>'in:'.implode(',', array_keys(self::ROLES)),
            'members'=>'required_if:visibility,private_users|nullable|string|max:1500',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'=>'Введите заголовок темы.', 'title.min'=>'В заголовке должно быть не менее 3 символов.',
            'title.max'=>'Сократите заголовок до 200 символов.', 'body.required'=>'Добавьте текст темы.',
            'body.min'=>'Добавьте хотя бы 5 символов текста.', 'body.max'=>'Сократите текст темы.',
            'tags.max'=>'Можно добавить до 8 тегов.', 'tags.*.max'=>'В теге может быть до 40 символов.',
            'members.required_if'=>'Укажите имена участников.', 'allowed_roles.required_if'=>'Выберите хотя бы одну роль.',
        ];
    }

    public function topicData(?Thread $thread = null): array
    {
        $data = $this->validated();
        if ($thread && $this->boolean('body_unchanged')) {
            unset($data['body']);
        } elseif (($data['format'] ?? '') === 'html') {
            $html = app(ReviewContent::class)->validated($data['body']);
            if (mb_strlen(ReviewContent::text($html)) < 5 && !str_contains($html, '<img ')) {
                throw ValidationException::withMessages(['body'=>'Добавьте хотя бы 5 символов текста.']);
            }
            $data['body'] = $data['body_html'] = $html;
        }
        if ($this->hasAny(['novel_id', 'chapter_id'])) {
            $chapter = !empty($data['chapter_id']) ? Chapter::published()->find($data['chapter_id']) : null;
            $id = $data['novel_id'] ?? $chapter?->novel_id;
            if (!empty($data['chapter_id']) && (!$chapter || $chapter->novel_id !== (int) $id)) {
                throw ValidationException::withMessages(['chapter_id'=>'Выберите опубликованную главу этой книги.']);
            }
            if ($id && !app(BookVisibility::class)->books(Novel::query())->whereKey($id)->exists()) {
                throw ValidationException::withMessages(['novel_id'=>'Выберите доступную книгу.']);
            }
            $data['novel_id'] = $id;
            $data['chapter_id'] = $chapter?->id;
        }
        if (isset($data['visibility'])) {
            $mode = $data['visibility'];
            if ($mode !== 'public' || ($thread && $thread->visibility !== 'public')) {
                abort_unless($this->user()->hasRole('author') || app(AccessService::class)->canModerate($this->user()), 403);
            }
            $data['allowed_roles'] = $mode === 'private_roles' ? $data['allowed_roles'] : null;
            $data['participants'] = [];
            if ($mode === 'private_users') {
                $names = collect(preg_split('/[\s,]+/u', $data['members']))->map(fn ($v) => ltrim($v, '@'))->filter()->unique();
                $users = User::whereIn('username', $names)->pluck('id');
                if (!$users->count() || $users->count() !== $names->count()) {
                    throw ValidationException::withMessages(['members'=>'Проверьте имена участников. Укажите логины через запятую.']);
                }
                $data['participants'] = $users->all();
            }
        }
        return $data;
    }
}
