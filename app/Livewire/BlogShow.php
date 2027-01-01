<?php

namespace App\Livewire;

use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class BlogShow extends Component
{
    #[Locked] public int $postId;

    public function mount(string $slug): void
    {
        $post = Post::where('slug', $slug)->firstOrFail();
        $this->postId = $post->id;
        $key = 'viewed_post_'.$post->id;
        if ($post->is_published && $post->user_id !== auth()->id() && !session()->has($key)) {
            Post::withoutTimestamps(fn () => $post->increment('views'));
            session()->put($key, true);
        }
    }

    public function recommend(): void
    {
        abort_unless(auth()->check(), 403);
        DB::transaction(function () {
            $post = Post::published()->lockForUpdate()->findOrFail($this->postId);
            $post->recommendations()->toggle([auth()->id()]);
        });
    }

    public function render()
    {
        $manage = auth()->user()?->can('manage-blog') ?? false;
        $post = Post::with('author:id,name,username,avatar')->withCount(['comments','recommendations'])
            ->when(!$manage, fn ($query) => $query->published())->findOrFail($this->postId);
        $recommended = auth()->check() && $post->recommendations()->whereKey(auth()->id())->exists();
        $body = $post->html();
        $other = Post::published()->whereKeyNot($post->id);
        $related = (clone $other)->inCategory($post->section)->latest('published_at')->limit(3)->get();
        $latest = (clone $other)->whereNotIn('id',$related->modelKeys())->latest('published_at')->limit(4)->get();

        return view('livewire.blog-show', compact('post','body','related','latest','recommended','manage'))
            ->extends('layouts.app', ['title'=>$post->title.' — Блог Rurumi'])->section('content');
    }
}
