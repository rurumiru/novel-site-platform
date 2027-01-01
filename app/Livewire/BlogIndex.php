<?php

namespace App\Livewire;

use App\Models\Post;
use App\Services\BookSearch;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class BlogIndex extends Component
{
    use WithPagination;

    #[Url] public string $tab = 'all';
    #[Url] public string $q = '';
    #[Url] public string $sort = 'latest';

    public function updatingTab(): void { $this->resetPage(); }
    public function updatingSort(): void { $this->resetPage(); }
    public function updatingQ(): void { $this->resetPage(); }

    public function clearFilters(): void
    {
        $this->reset('tab','q','sort');
        $this->resetPage();
    }

    public function render()
    {
        $manage = auth()->user()?->can('manage-blog') ?? false;
        $tabs = ['all'=>'Все'] + Post::CATEGORIES;
        if ($manage) $tabs['drafts'] = 'Черновики';

        $tab = isset($tabs[$this->tab]) ? $this->tab : 'all';
        $drafts = $tab === 'drafts';
        $term = mb_substr(trim($this->q), 0, 120);
        $query = Post::where('is_published', !$drafts)->with('author:id,name,username,avatar')
            ->withCount(['comments','recommendations'])
            ->when(isset(Post::CATEGORIES[$tab]), fn ($posts) => $posts->inCategory($tab));
        if ($term !== '') {
            $query->where(fn ($posts) => BookSearch::matches($posts, $term, ['title'])
                ->orWhereHas('author', fn ($user) => BookSearch::matches($user, $term, ['name','username'])));
        }
        if ($drafts) {
            $query->latest('updated_at');
        } else {
            match ($this->sort) {
                'popular' => $query->orderByDesc('views'),
                'discussed' => $query->orderByDesc('comments_count'),
                'best' => $query->orderByDesc('recommendations_count'),
                default => $query->orderByDesc('is_pinned'),
            };
            $query->latest('published_at');
        }
        $posts = $query->orderByDesc('id')->paginate(10);
        $featured = ($tab === 'all' && $term === '' && $this->sort === 'latest' && $posts->onFirstPage())
            ? $posts->first() : null;
        $popular = Post::published()->when($featured, fn ($q) => $q->whereKeyNot($featured->id))
            ->orderByDesc('views')->latest('published_at')->limit(5)
            ->get(['id','title','category','is_recruitment','slug','views']);
        $jobs = Post::published()->inCategory('recruitment')->latest('published_at')->limit(3)->get(['slug','title']);

        return view('livewire.blog-index', compact('posts','tabs','tab','drafts','featured','popular','jobs','manage'))
            ->extends('layouts.app', ['title'=>'Блог Rurumi'])->section('content');
    }
}
