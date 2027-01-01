<?php

namespace App\Livewire;

use App\Models\Chapter;
use App\Models\Genre;
use App\Models\Novel;
use App\Models\NovelPromotion;
use App\Models\Tag;
use App\Services\BookSearch;
use App\Services\BookVisibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Catalog extends Component
{
    use WithPagination;

    public $genre = '';

    public $search = '';

    public $selectedTags = [];

    public $status = '';

    public $sort = 'latest';

    public $year = '';

    public $author = '';

    public $country = '';

    public $minimum = '';

    public $access = '';

    protected $queryString = [
        'genre', 'search', 'selectedTags', 'status', 'sort', 'year', 'author',
        'country', 'minimum', 'access',
    ];

    private const FILTERS = ['genre', 'search', 'selectedTags', 'status', 'year', 'author', 'country', 'minimum', 'access'];

    private const STATUS = ['ongoing' => 'Выходит', 'completed' => 'Завершён', 'hiatus' => 'Заморожен'];

    public function mount(): void
    {
        if (is_string(request('tags')) && ! $this->selectedTags) {
            $this->selectedTags = explode(',', request('tags'));
        }
        $this->normalizeFilters();
    }

    private function normalizeFilters(): void
    {
        foreach ([...self::FILTERS, 'sort'] as $name) {
            if ($name !== 'selectedTags') {
                $this->$name = is_scalar($this->$name) ? mb_substr((string) $this->$name, 0, 120) : '';
            }
        }
        $this->selectedTags = collect((array) $this->selectedTags)
            ->filter(fn ($id) => is_scalar($id) && ctype_digit((string) $id) && (int) $id > 0)
            ->map(fn ($id) => (string) (int) $id)->unique()->take(50)->values()->all();
        if (! isset(self::STATUS[$this->status])) {
            $this->status = '';
        }
        if (! in_array($this->access, ['open', 'paid'], true)) {
            $this->access = '';
        }
        if (! ctype_digit($this->genre)) {
            $this->genre = '';
        }
        if (! ctype_digit($this->minimum) || (int) $this->minimum > 100000) {
            $this->minimum = '';
        }
        if (! ctype_digit($this->year) || strlen($this->year) > 4) {
            $this->year = '';
        }
        if ($this->sort === 'views') {
            $this->sort = 'popular';
        }
        if (! in_array($this->sort, ['latest', 'popular', 'rating', 'updated', 'longest'], true)) {
            $this->sort = 'latest';
        }
    }

    public function resetFilters(): void
    {
        $this->reset(self::FILTERS);
        $this->resetPage();
    }

    public function clearFilter(string $name): void
    {
        if (in_array($name, self::FILTERS, true)) {
            $this->reset($name);
        }
        $this->resetPage();
    }

    public function updated($key): void
    {
        if (str_starts_with($key, 'paginators')) {
            return;
        }
        $this->normalizeFilters();
        $this->resetPage();
    }

    private function results(Builder $query, BookVisibility $visibility): Builder
    {
        if ($this->genre) {
            $query->whereHas('genres', fn ($q) => $visibility->genres($q)->whereKey((int) $this->genre));
        }
        if ($this->status) {
            $query->where('status', $this->status);
        }
        if ($this->year) {
            $query->where('release_year', (int) $this->year);
        }
        if ($this->country) {
            $query->whereLike('country', '%'.trim($this->country).'%');
        }
        if ($this->minimum) {
            $query->has('publishedChapters', '>=', (int) $this->minimum);
        }
        if ($this->access === 'open') {
            $query->has('publishedChapters')->whereDoesntHave('publishedChapters', fn ($q) => $q->where('is_locked', true));
        } elseif ($this->access === 'paid') {
            $query->whereHas('publishedChapters', fn ($q) => $q->where('is_locked', true));
        }
        if ($this->selectedTags) {
            $query->whereHas('tags', fn ($q) => $visibility->tags($q)->whereIn('tags.id', $this->selectedTags));
        }

        foreach (['search', 'author'] as $field) {
            $terms = preg_split('/\s+/u', trim($this->$field), -1, PREG_SPLIT_NO_EMPTY);
            foreach (array_slice($terms, 0, 8) as $term) {
                $query->where(function ($q) use ($field, $term, $visibility) {
                    $columns = ['author_name', 'original_author'];
                    if ($field === 'search') {
                        $columns[] = 'title';
                    }
                    BookSearch::matches($q, $term, $columns)
                        ->orWhereHas('publisher', fn ($p) => BookSearch::matches($p, $term, ['name', 'username']));
                    if ($field === 'search') {
                        $q->orWhereHas('tags', fn ($t) => BookSearch::matches($visibility->tags($t), $term, ['name']))
                            ->orWhereHas('genres', fn ($g) => BookSearch::matches($visibility->genres($g), $term, ['name']));
                    }
                });
            }
        }

        return $query->with(['genres' => $visibility->genres(...), 'publisher:id,name'])
            ->withCount(['publishedChapters', 'ratings'])->withAvg('ratings', 'score');
    }

    private function orderByRating(Builder $query): Builder
    {
        [$average, $threshold] = Novel::ratingGlobals();

        return $query->orderByDesc(DB::table('ratings')
            ->selectRaw('CASE WHEN COUNT(*) = 0 THEN 0 ELSE (SUM(score) + ?) * 1.0 / (COUNT(*) + ?) END',
                [$average * $threshold, $threshold])->whereColumn('ratings.novel_id', 'novels.id'))
            ->orderByDesc('ratings_count');
    }

    public function render()
    {
        $visibility = app(BookVisibility::class);
        $visible = $visibility->books(...);
        $query = $this->results($visible(Novel::query()), $visibility);
        $promotedNovels = $this->getPage() == 1
            ? (clone $query)->whereIn('id', NovelPromotion::active()->where('type', 'catalog_top')
                ->where('starts_at', '<=', now())->select('novel_id'))->limit(6)->get()
            : collect();
        match ($this->sort) {
            'popular' => $query->orderByDesc('views'),
            'longest' => $query->orderByDesc('published_chapters_count'),
            'rating' => $this->orderByRating($query),
            'updated' => $query->orderByDesc(Chapter::published()->whereColumn('chapters.novel_id', 'novels.id')
                ->selectRaw("COALESCE(MAX(COALESCE(published_at,created_at)), '1970-01-01')")),
            default => $query->latest(),
        };

        $genres = $visibility->genres(Genre::query())
            ->withCount(['novels' => $visible])->orderByDesc('novels_count')->orderBy('name')->get();
        $tags = $visibility->tags(Tag::query())->whereHas('novels', $visible)->orderBy('name')->get();
        $active = array_filter([
            'genre' => $this->genre ? ($genres->firstWhere('id', $this->genre)?->name ?? 'Жанр') : '',
            'search' => trim($this->search),
            'status' => self::STATUS[$this->status] ?? '',
            'year' => $this->year,
            'author' => trim($this->author),
            'country' => trim($this->country),
            'minimum' => $this->minimum ? 'От '.$this->minimum.' гл.' : '',
            'access' => ['open' => 'Все главы открыты', 'paid' => 'Есть закрытые главы'][$this->access] ?? '',
            'selectedTags' => $this->selectedTags ? ($tags->whereIn('id', $this->selectedTags)->pluck('name')->map(fn ($name) => '#'.$name)->join(' · ') ?: 'Теги') : '',
        ], fn ($label) => $label !== '');

        return view('livewire.catalog', [
            'genres' => $genres, 'tags' => $tags, 'active' => $active, 'statuses' => self::STATUS,
            'novels' => $query->orderByDesc('id')->paginate(18),
            'promotedNovels' => $promotedNovels,
        ])->layout('layouts.app')->title('Каталог');
    }
}
