<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\Novel;
use App\Models\Review;
use App\Models\User;
use App\Services\BookSearch;
use App\Services\BookVisibility;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request, BookVisibility $visibility)
    {
        $search = mb_substr(trim($request->string('q')->toString()), 0, 80);
        $authors = $request->boolean('authors');
        $users = User::withCount(['novels' => $visibility->books(...)])
            ->when($authors, fn ($q) => $q->whereHas('novels', $visibility->books(...)))
            ->when($search !== '', fn ($q) => BookSearch::matches($q, $search, ['name', 'username']))
            ->orderByDesc('novels_count')->orderByDesc('id')
            ->paginate(24)->withQueryString();

        return view('users.index', compact('users', 'search', 'authors'));
    }

    public function show(Request $request, BookVisibility $visibility, $id)
    {
        $user = User::with('roles')->findOrFail($id);
        $books = $visibility->books(Novel::query())->where('user_id', $user->id);
        $stats = (clone $books)->select(['id', 'views'])->withCount(['favorites', 'publishedChapters'])->get();
        $isAuthor = $stats->isNotEmpty() || $user->hasRole('author');
        if (! $isAuthor) {
            $reviews = Review::forShelf()->where('user_id', $user->id)->where('category', 'review')
                ->where(fn ($q) => $q->whereNull('novel_id')->orWhereHas('novel', $visibility->books(...)))
                ->with(['novel:id,title,cover_image,user_id', 'novel.publisher:id,name'])
                ->latest()->orderByDesc('id')->paginate(8);

            return view('users.show', compact('user', 'stats', 'isAuthor', 'reviews'));
        }
        $tab = $request->query('tab') === 'updates' ? 'updates' : 'books';
        $sort = $request->query('sort') === 'popular' ? 'popular' : 'new';
        $status = $request->query('status');
        $statuses = ['ongoing' => 'Выходит', 'completed' => 'Завершён', 'hiatus' => 'Заморожен'];
        if (! is_string($status) || ! isset($statuses[$status])) {
            $status = null;
        }

        $items = $tab === 'updates'
            ? Chapter::published()->whereIn('novel_id', $books->select('id'))
                ->select('id', 'novel_id', 'title', 'published_at', 'created_at', 'is_locked')
                ->with('novel:id,title,cover_image')
                ->orderByRaw('COALESCE(published_at, created_at) DESC')->orderByDesc('id')
                ->paginate(15)->withQueryString()
            : $books->when($status, fn ($q) => $q->where('status', $status))
                ->with(['genres' => $visibility->genres(...), 'publisher:id,name'])
                ->withCount(['publishedChapters', 'ratings'])->withAvg('ratings', 'score')
                ->orderByDesc($sort === 'popular' ? 'views' : 'created_at')->orderByDesc('id')
                ->paginate(12)->withQueryString();

        return view('users.show', compact('user', 'stats', 'isAuthor', 'tab', 'sort', 'status', 'statuses', 'items'));
    }
}
