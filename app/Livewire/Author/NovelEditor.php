<?php
namespace App\Livewire\Author;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\Concerns\InteractsWithActions;
use Illuminate\Validation\ValidationException;
use Filament\Schemas\Schema;
use RuntimeException;
use Throwable;
use App\Models\Genre;
use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Novel;
use App\Models\Tag;
use App\Services\ContentRenderer;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;

class NovelEditor extends Component implements HasForms, HasActions {
    use InteractsWithActions;
    use WithFileUploads, InteractsWithForms;

    #[Locked]
    public $novelId;
    public $title, $description, $status = 'ongoing', $price = 0, $tags = [], $genres = [];
    public $cover_image, $background_image;
    #[Locked]
    public $existingCover, $existingBackground;
    public $author_name, $original_author, $original_source, $release_year, $extra_info;
    public $is_adult = false;
    public $auto_unlock_interval_days;
    #[Locked]
    public bool $isEditor = false;
    #[Locked]
    public bool $editorCanReadPaid = false;

    public function mount($id = null) {
        if ($id) {
            $novel = Novel::findOrFail($id);
            $isOwner = $novel->user_id === Auth::id();
            $isAdmin = Auth::user()->hasRole(['super_admin', 'moderator']);
            $editorPivot = $novel->editors()->where('users.id', Auth::id())->first();
            $this->isEditor = !$isOwner && !$isAdmin && !!$editorPivot;
            $this->editorCanReadPaid = $editorPivot?->pivot?->can_read_paid ?? false;
            if (!$isOwner && !$isAdmin && !$this->isEditor) {
                abort(403);
            }
            $this->novelId = $novel->id;
            $this->title = $novel->title;
            $this->description = ContentRenderer::htmlToMarkdown($novel->description);
            $this->status = $novel->status;
            $this->price = $novel->price;
            $this->tags = $novel->tags->pluck('id')->toArray();
            $this->existingCover = $novel->cover_image;
            $this->existingBackground = $novel->background_image;
            $this->author_name = $novel->author_name;
            $this->original_author = $novel->original_author;
            $this->original_source = $novel->original_source;
            $this->release_year = $novel->release_year;
            $this->extra_info = $novel->extra_info;
            $this->genres = $novel->genres->pluck('id')->toArray();
            $this->is_adult = $novel->is_adult;
            $this->auto_unlock_interval_days = $novel->auto_unlock_interval_days;
        }
        $this->form->fill(['description' => $this->description ?? '']);
    }

    private function mediaDisk(): string
    {
        return config('filesystems.media');
    }

    protected function rules(): array
    {
        return [
            'title' => 'required|string|min:3|max:255',
            'description' => 'required|string|min:10|max:12000',
            'author_name' => 'nullable|string|max:255',
            'original_author' => 'nullable|string|max:255',
            'original_source' => 'nullable|string|url:http,https|max:255',
            'release_year' => 'nullable|integer|between:1900,2100',
            'status' => 'required|in:ongoing,completed,hiatus',
            'price' => 'required|numeric|decimal:0,2|between:0,99999999.99',
            'auto_unlock_interval_days' => 'nullable|integer|between:1,365',
            'extra_info' => 'nullable|string|max:5000',
            'tags' => 'array',
            'tags.*' => 'integer|distinct|exists:tags,id',
            'genres' => 'array',
            'genres.*' => 'integer|distinct|exists:genres,id',
            'is_adult' => 'boolean',
            'cover_image' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:5120',
            'background_image' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:10240',
        ];
    }

    protected function messages(): array
    {
        return [
            'title.*' => 'Укажите название от 3 до 255 символов.',
            'description.*' => 'Аннотация должна содержать от 10 до 12 000 символов.',
            'price.*' => 'Введите цену от 0 до 99 999 999,99 ₽ с точностью до копеек.',
            'status.*' => 'Выберите статус из списка.',
            'original_source.*' => 'Укажите адрес с http:// или https:// до 255 символов.',
            'release_year.*' => 'Укажите год от 1900 до 2100.',
            'auto_unlock_interval_days.*' => 'Введите интервал от 1 до 365 дней или оставьте поле пустым.',
            'author_name.*' => 'Сократите псевдоним до 255 символов.',
            'original_author.*' => 'Сократите имя автора до 255 символов.',
            'extra_info.*' => 'Сократите примечание до 5 000 символов.',
            'genres.*.*' => 'Проверьте выбранные жанры.',
            'tags.*.*' => 'Проверьте выбранные теги.',
            'cover_image.*' => 'Выберите изображение JPG, PNG, GIF или WebP до 5 МБ.',
            'background_image.*' => 'Выберите изображение JPG, PNG, GIF или WebP до 10 МБ.',
        ];
    }

    public function updated($field): void
    {
        if (in_array($field, ['cover_image','background_image'], true)) {
            try {
                $this->validateOnly($field);
            } catch (ValidationException $e) {
                $this->{$field} = null;
                throw $e;
            }
        }
    }

    public function form(Schema $schema): Schema {
        return $schema->components([
            MarkdownEditor::make('description')
                ->label('Аннотация')->hiddenLabel()
                ->placeholder('Краткое описание новеллы. Поддерживается Markdown.')
                ->fileAttachmentsDisk($this->mediaDisk())
                ->fileAttachmentsDirectory('novels_media')

                ->required(),
        ]);
    }

    public function save()
    {
        $user = Auth::user();
        abort_unless($user, 403);
        $creating = !$this->novelId;
        $novel = $creating ? new Novel : Novel::findOrFail($this->novelId);
        abort_unless($creating || $novel->user_id === $user->id || $user->hasRole(['super_admin','moderator']), 403);

        foreach (['title','description','author_name','original_source','original_author','release_year','auto_unlock_interval_days'] as $key) {
            if (is_string($this->$key)) {
                $value = trim($this->$key);
                $this->$key = $value === '' ? null : $value;
            }
        }
        $data = $this->validate();
        unset($data['tags'], $data['genres'], $data['cover_image'], $data['background_image']);
        if (!$user->hasRole('super_admin')) unset($data['is_adult']);

        $review = !$user->can_create_novels && !$user->hasRole('super_admin');
        if ($creating) {
            $data['user_id'] = $user->id;
            $data['is_published'] = !$review;
            $data['moderation_status'] = $review ? 'pending' : 'approved';
        }
        if ($creating || $this->cover_image) {
            $data['cover_moderation_status'] = $review ? 'pending' : 'approved';
        }
        if ($review && ($creating || trim((string)ContentRenderer::htmlToMarkdown($novel->description)) !== $this->description)) {
            $data['description_moderation_status'] = 'pending';
        }

        $disk = $this->mediaDisk();
        $uploaded = [];
        try {
            foreach (['cover_image'=>'covers','background_image'=>'backgrounds'] as $field => $folder) {
                if (!$this->$field) continue;
                $path = $this->$field->store($folder, $disk);
                if (!$path) throw new RuntimeException('Media write failed');
                $uploaded[] = $path;
                $data[$field] = $path;
            }
            DB::transaction(function () use ($novel, $data) {
                $novel->fill($data)->saveOrFail();
                $novel->tags()->sync($this->tags);
                $novel->genres()->sync($this->genres);
            });
        } catch (Throwable $e) {
            report($e);
            if ($uploaded) Storage::disk($disk)->delete($uploaded);
            $this->addError('save', 'Не удалось сохранить тайтл. Данные остались в форме. Повторите попытку.');
            return;
        }

        $this->novelId = $novel->id;
        $this->existingCover = $novel->cover_image;
        $this->existingBackground = $novel->background_image;
        $this->cover_image = $this->background_image = null;
        session()->flash('success', $creating
            ? ($review ? 'Тайтл отправлен на модерацию.' : 'Тайтл создан. Теперь можно добавить главы.')
            : 'Изменения сохранены.');
        if ($creating) return redirect()->route('author.novel.edit', $novel->id);
    }

    public function render() {
        return view('livewire.author.novel-editor', [
            'allTags' => Tag::all(),
            'allGenres' => Genre::orderBy('name')->get(),
            'novel' => $this->novelId ? Novel::find($this->novelId) : null
        ])
        ->layout('layouts.app')
        ->title($this->novelId ? 'Редактирование' : 'Создание');
    }
}
