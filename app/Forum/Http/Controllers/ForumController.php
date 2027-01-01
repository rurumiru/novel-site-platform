<?php

namespace App\Forum\Http\Controllers;

use App\Forum\Models\Section;
use App\Forum\Models\Thread;
use App\Forum\Services\AccessService;
use App\Services\BookSearch;
use App\Services\BookVisibility;
use Illuminate\Http\Request;

class ForumController extends BaseForumController
{
    public function index(Request $request, AccessService $access, BookVisibility $visibility, ?Section $section = null)
    {
        $user = $request->user();
        if ($section) abort_unless($access->canViewSection($user, $section), 403);

        $sections = Section::visibleTo($user)->with('category')
            ->withCount(['threads' => fn ($q) => $q->visibleTo($user)])
            ->orderBy('sort_order')->get()->sortBy('category.sort_order');
        $write = $section ?: $sections->firstWhere('slug', 'general') ?: $sections->first();
        if ($user && $write && !$access->canCreateThreadInSection($user, $write)) {
            $write = $section ? null : $sections->first(fn ($item) => $access->canCreateThreadInSection($user, $item));
        }
        $filters = ['all'=>'Все темы', 'unanswered'=>'Без ответов'];
        if ($user) $filters += ['mine'=>'Мои темы', 'following'=>'Подписки'];
        $tab = array_key_exists((string) $request->string('tab'), $filters) ? (string) $request->string('tab') : 'all';
        $sort = (string) $request->string('sort');
        $search = (string) $request->string('q')->squish()->substr(0, 100);
        $tag = (string) $request->string('tag')->trim()->substr(0, 40);
        $base = Thread::visibleTo($user)->with(['section', 'author', 'tags',
            'novel'=>fn ($q) => $visibility->books($q)->with('publisher:id,name')]);
        $hot = (clone $base)->where('is_locked', false)->where('posts_count', '>', 1)
            ->orderByDesc('posts_count')->orderByDesc('reactions_count')->latest('last_post_at')->limit(5)->get();
        $threads = $base->when($section, fn ($q) => $q->where('section_id', $section->id))
            ->when($tab === 'unanswered', fn ($q) => $q->where('posts_count', '<=', 1)->where('is_locked', false))
            ->when($tab === 'mine', fn ($q) => $q->where('user_id', $user->id))
            ->when($tab === 'following', fn ($q) => $q->whereHas('subscribers', fn ($sub) => $sub->where('users.id', $user->id)))
            ->when($tag !== '', fn ($q) => $q->whereHas('tags', fn ($t) => $t->where('name', $tag)))
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search, $visibility) {
                BookSearch::matches($inner, $search, ['title'])
                    ->orWhereHas('author', fn ($a) => BookSearch::matches($a, $search, ['name','username']))
                    ->orWhereHas('tags', fn ($t) => BookSearch::matches($t, ltrim($search, '#'), ['name']))
                    ->orWhereHas('novel', fn ($n) => BookSearch::matches($visibility->books($n), $search, ['title']));
            }))
            ->orderByDesc('is_pinned')
            ->when($sort === 'popular', fn ($q) => $q->orderByDesc('posts_count')->orderByDesc('reactions_count'))
            ->latest($sort === 'new' ? 'created_at' : 'last_post_at')->orderByDesc('id')
            ->paginate(15)->withQueryString()->fragment('topics');

        return view('forum.index', compact('section','sections','write','filters','tab','sort','search','tag','hot','threads'));
    }
}
