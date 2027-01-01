<?php

namespace App\Livewire;

use App\Models\Review;
use App\Models\Novel;
use App\Services\BookVisibility;
use App\Services\BookSearch;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ReviewsIndex extends Component
{
    use WithPagination;

    #[Url(as: 'tab')]
    public string $tab = 'all';

    #[Url(as: 'sort')]
    public string $sort = 'latest';

    #[Url(as: 'q')]
    public string $q = '';

    public function updatingTab()
    {
        $this->resetPage();
    }

    public function updatingSort()
    {
        $this->resetPage();
    }

    public function updatingQ()
    {
        $this->resetPage();
    }

    #[Url]
    public ?int $novel = null;

    public function clearBook(): void
    {
        $this->novel = null;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('novel','q','sort','tab');
        $this->resetPage();
    }

    public function render()
    {
        $visibility = app(BookVisibility::class);
        $mine = $this->tab === 'mine' && auth()->check();
        $base = $mine ? Review::where('user_id',auth()->id()) : Review::forShelf();
        $query = $base->with(['user:id,name,avatar', 'novel:id,title,cover_image,user_id'])
            ->withCount('comments as reply_total')
            ->when($this->novel, fn ($q) => $q->where('novel_id', $this->novel))
            ->when(in_array($this->tab, ['review', 'promotion', 'notice'], true), fn ($q) => $q->where('category', $this->tab));

        $term = mb_substr(trim($this->q), 0, 120);
        if ($term !== '') {
            $query->where(fn ($q) => BookSearch::matches($q, $term, ['title'])
                ->orWhereHas('user', fn ($user) => BookSearch::matches($user, $term, ['name','username']))
                ->orWhereHas('novel', fn ($n) => BookSearch::matches($n, $term, ['title'])));
        }
        if ($mine) $query->orderBy('is_published');
        $query->orderByDesc('is_pinned');
        match ($this->sort) {
            'popular' => $query->orderByDesc('views_count'),
            'recommends' => $query->orderByDesc('recommends_count'),
            'discussed' => $query->orderByDesc('reply_total'),
            default => $query->latest($mine ? 'updated_at' : 'created_at'),
        };

        $book = $this->novel ? $visibility->books(Novel::query())->find($this->novel) : null;
        $popular = $visibility->books(Novel::query())
            ->joinSub(Review::published()->whereNotNull('novel_id')
                ->selectRaw('novel_id, count(*) as review_total, sum(views_count) as hits')
                ->groupBy('novel_id'), 'stats', 'novels.id', '=', 'stats.novel_id')
            ->orderByDesc('stats.review_total')->orderByDesc('stats.hits')->orderBy('novels.id')
            ->limit(5)->get(['novels.id','novels.title','novels.cover_image','stats.review_total']);

        return view('livewire.reviews-index', [
            'book'=>$book, 'popular'=>$popular, 'mine'=>$mine,
            'reviews' => $query->orderByDesc('id')->paginate(12),
        ])->extends('layouts.app', ['title' => 'Обзоры читателей'])->section('content');
    }
}
