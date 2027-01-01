<?php

namespace App\Forum\Http\Controllers;

use App\Forum\Models\Section;
use App\Forum\Models\Thread;
use App\Forum\Services\AccessService;
use App\Forum\Services\SubscriptionService;
use App\Forum\Services\ThreadService;
use App\Forum\Http\TopicRequest;
use App\Forum\Support\ReplyContent;
use App\Http\Controllers\BookLookupController;
use App\Services\BookVisibility;
use App\Services\ReviewContent;
use App\Models\Novel;
use App\Models\Chapter;
use Illuminate\Http\Request;

class ThreadController extends BaseForumController
{
    public function __construct(
        private readonly ThreadService $threads,
        private readonly SubscriptionService $subscriptions,
        private readonly AccessService $access,
    ) {}

    public function create(Request $request, Section $section)
    {
        abort_unless($this->access->canCreateThreadInSection($request->user(), $section), 403);
        return $this->form($section, new Thread([
            'novel_id'=>$request->integer('novel_id') ?: null, 'chapter_id'=>$request->integer('chapter_id') ?: null,
            'visibility'=>'public',
        ]));
    }

    public function edit(Section $section, Thread $thread)
    {
        abort_unless($thread->section_id === $section->id, 404);
        $this->authorize('update', $thread);
        return $this->form($section, $thread);
    }

    private function form(Section $section, Thread $thread)
    {
        $user = auth()->user();
        $sections = Section::visibleTo($user)->with('category')->orderBy('sort_order')->get()
            ->filter(fn ($row) => $this->access->canCreateThreadInSection($user, $row))->sortBy('category.sort_order');
        $canRestrict = $user->hasRole('author') || $this->access->canModerate($user);
        $id = (int) old('novel_id', $thread->novel_id);
        if (!$id && !$thread->exists && $thread->chapter_id && !session()->hasOldInput('novel_id')) {
            $id = Chapter::published()->whereKey($thread->chapter_id)->value('novel_id');
        }
        $selected = $id ? app(BookVisibility::class)->books(Novel::query())->with('publisher:id,name')->find($id) : null;
        $book = $selected ? BookLookupController::item($selected) : null;
        $source = old('body', $thread->body_html ?? \App\Forum\Support\MarkdownRenderer::render($thread->body));
        $body = app(ReviewContent::class)->clean(is_string($source) ? $source : '');
        return view('forum.threads.form', compact('section','sections','thread','book','body','canRestrict'));
    }

    public function chapters(Request $request, BookVisibility $visibility)
    {
        $novel = $visibility->books(Novel::query())->findOrFail($request->integer('novel_id'));
        return response()->json($novel->publishedChapters()->get(['id','title']));
    }

    public function store(TopicRequest $request, Section $section)
    {
        $thread = $this->threads->create($request->user(), $section, $request->topicData());
        return redirect()->to($thread->url())->with('success', 'Тема создана');
    }

    public function update(TopicRequest $request, Section $section, Thread $thread)
    {
        $this->threads->update($request->user(), $thread, $request->topicData($thread));
        return redirect()->to($thread->url())->with('success', 'Тема обновлена');
    }

    public function show(Request $request, Section $section, Thread $thread, BookVisibility $visibility)
    {
        abort_unless($thread->section_id === $section->id, 404);
        $thread->setRelation('section', $section);
        $user = $request->user();
        abort_unless($this->access->canViewThread($user, $thread), 403);
        $this->threads->recordView($thread, $user, $user ? 'u'.$user->id : 'sess_'.substr(md5($request->session()->getId()), 0, 8));

        $thread->load(['tags', 'author', 'reactions', 'novel'=>fn ($q) => $visibility->books($q)->with('publisher:id,name'),
            'chapter'=>fn ($q) => $q->published()->where('novel_id', $thread->novel_id)]);
        $related = Thread::visibleTo($user)->with(['section','author'])->whereKeyNot($thread->id)
            ->orderByRaw('case when section_id = ? then 0 else 1 end', [$section->id])
            ->latest('last_post_at')->limit(5)->get();
        $body = app(ReviewContent::class)->clean($thread->body_html ?? \App\Forum\Support\MarkdownRenderer::render($thread->body));
        $isSubscribed = $user && $thread->subscribers()->where('users.id', $user->id)->exists();
        $canReply = $this->access->canPostInThread($user, $thread);
        $stickers = $canReply ? ReplyContent::stickers()->orderBy('id')->get() : collect();
        [$posts, $sort, $target] = $this->discussion($request, $thread);

        if ($user) $this->subscriptions->markRead($user, $thread, $target ?: $posts->getCollection()->max('id'));
        return view('forum.threads.show', compact('section','thread','body','posts','sort','target','related','canReply','isSubscribed','stickers'));
    }

    private function discussion(Request $request, Thread $thread): array
    {
        $perPage = 15;
        $sort = in_array($request->query('sort'), ['new','best'], true) ? $request->query('sort') : 'old';
        $page = max(1, $request->integer('page', 1));
        $all = $thread->posts()->reorder()->where('is_first', false);
        // Replies to a removed message or to the legacy first post are top-level.
        $roots = (clone $all)->whereDoesntHave('parent', fn ($q) => $q->where('is_first', false)->where('thread_id', $thread->id));
        $target = $request->integer('post');
        if ($target && ($item = (clone $all)->find($target))) {
            $sort = 'old';
            while ($item->parent_id && $item->parent_id < $item->id && ($parent = (clone $all)->find($item->parent_id))) {
                $item = $parent;
            }
            $page = intdiv((clone $roots)->where('id', '<', $item->id)->count(), $perPage) + 1;
        }
        $posts = $roots->with(['author','reactions'])
            ->when($sort === 'best', fn ($q) => $q->orderByDesc('reactions_count'))
            ->orderBy('id', $sort === 'new' ? 'desc' : 'asc')->paginate($perPage, ['*'], 'page', $page)
            ->appends(['sort'=>$sort])->fragment('discussion');

        // Load one level at a time for the visible roots, without a query per message.
        $level = $posts->getCollection();
        while ($level->isNotEmpty()) {
            $next = (clone $all)->with(['author','reactions'])->whereIn('parent_id', $level->modelKeys())
                ->whereColumn('id', '>', 'parent_id')->orderBy('id')->get();
            $groups = $next->groupBy('parent_id');
            foreach ($level as $item) {
                $item->setRelation('thread', $thread)->setRelation('replies', $groups->get($item->id, collect()));
                foreach ($item->replies as $child) $child->setRelation('parent', $item);
            }
            $level = $next;
        }
        return [$posts, $sort, $target];
    }

    public function destroy(Request $request, Section $section, Thread $thread)
    {
        if ($thread->section_id !== $section->id) abort(404);
        $this->authorize('delete', $thread);

        $this->threads->softDelete($request->user(), $thread);
        return redirect()->route('forum.sections.show', $section)->with('success', 'Тема удалена');
    }

    public function pin(Request $request, Section $section, Thread $thread)
    {
        if ($thread->section_id !== $section->id) abort(404);
        $this->authorize('pin', Thread::class);
        $this->threads->pin($request->user(), $thread, !$thread->is_pinned);
        return back();
    }

    public function lock(Request $request, Section $section, Thread $thread)
    {
        if ($thread->section_id !== $section->id) abort(404);
        $this->authorize('lock', Thread::class);
        $this->threads->lock($request->user(), $thread, !$thread->is_locked);
        return back();
    }

    public function subscribe(Request $request, Section $section, Thread $thread)
    {
        if ($thread->section_id !== $section->id) abort(404);
        \abort_unless($request->user(), 401);
        \abort_unless($this->access->canViewThread($request->user(), $thread), 403);

        $subscribed = $this->subscriptions->toggle($request->user(), $thread);
        return response()->json(['subscribed' => $subscribed]);
    }
}
