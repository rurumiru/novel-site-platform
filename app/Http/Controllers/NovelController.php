<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\BetaReader;
use App\Models\Novel;
use App\Models\Chapter;
use App\Models\NovelPromotion;
use App\Models\ReadingProgress;
use App\Models\NovelView;
use App\Models\Setting;
use App\Services\BookVisibility;
use App\Services\BookSearch;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NovelController extends Controller {
    public function index(Request $request) {
        $visibility = app(BookVisibility::class);
        $visible = $visibility->books(...);

        $layoutConfig = null;
        if (Auth::check()) {
            $userLayout = \App\Models\UserHomepageLayout::where('user_id', Auth::id())->first();
            if ($userLayout) $layoutConfig = $userLayout->layout;
        }
        if (!$layoutConfig) {
            $layoutConfig = json_decode(Setting::retrieve('homepage_layout', '[]'), true);
        }
        $blocks = [];
        foreach ($layoutConfig ?? [] as $config) {
            if (($config['visible'] ?? true) === false) continue;

            $type = $config['type'] ?? 'collection';
            if ($type === 'block') $type = 'collection';

            if ($type === 'collection') {
                $query = $visible(Novel::query());
                $sort = $config['sort'] ?? 'views';

                if ($sort === 'views') {
                    $period = $config['period'] ?? 'month';
                    if ($period === 'day') $query->withCount(['viewsLog' => fn($q) => $q->where('viewed_at', now()->toDateString())])->orderByDesc('views_log_count');
                    elseif ($period === 'month') $query->withCount(['viewsLog' => fn($q) => $q->where('viewed_at', '>=', now()->subDays(30)->toDateString())])->orderByDesc('views_log_count');
                    else $query->orderByDesc('views');
                } elseif ($sort === 'rating') {
                    $query->withCount(['ratings as avg_rating' => fn($q) => $q->select(DB::raw('coalesce(avg(score),0)'))])->orderByDesc('avg_rating');
                } else {
                    $query->latest();
                }

                $limit = ($config['rows'] ?? 1) * 5;
                $config['data'] = $query->withCount(['chapters' => fn($q) => $q->published()])->take($limit)->get();
                $config['type'] = 'block';

            } elseif ($type === 'continue' && Auth::check()) {
                $config['data'] = ReadingProgress::where('user_id', Auth::id())
                    ->whereHas('novel', $visible)
                    ->with(['novel' => fn($q) => $q->select('id', 'title', 'cover_image'), 'chapter:id,title,novel_id'])
                    ->latest('updated_at')->take(6)->get()->unique('novel_id')->values();
                if ($config['data']->isEmpty()) continue;

            } elseif ($type === 'favorites' && Auth::check()) {
                $favNovelIds = Auth::user()->favorites()->pluck('novels.id');
                if ($favNovelIds->isEmpty()) continue;
                $config['data'] = Chapter::published()
                    ->whereIn('novel_id', $favNovelIds)
                    ->whereHas('novel', $visible)
                    ->with(['novel' => fn($q) => $q->select('id', 'title', 'cover_image')])
                    ->orderByRaw('COALESCE(published_at, created_at) DESC')->take(10)->get();
                if ($config['data']->isEmpty()) continue;

            } elseif ($type === 'top_rated') {
                $config['data'] = $visible(Novel::query())
                    ->withCount(['ratings as avg_rating' => fn($q) => $q->select(DB::raw('coalesce(avg(score),0)'))])
                    ->whereHas('ratings')
                    ->orderByDesc('avg_rating')
                    ->withCount(['chapters' => fn($q) => $q->published()])->take(10)->get();
                $config['type'] = 'block';

            } elseif ($type === 'random') {
                $config['data'] = $visible(Novel::query())
                    ->inRandomOrder()->withCount(['chapters' => fn($q) => $q->published()])->take(10)->get();
                $config['type'] = 'block';

            } elseif ($type === 'schedule') {
                $config['data'] = Chapter::where('is_published', true)->whereHas('novel', $visible)
                    ->whereNotNull('published_at')->where('published_at', '>', now())
                    ->with(['novel' => fn($q) => $q->select('id', 'title', 'cover_image')])
                    ->orderBy('published_at')->take(10)->get();
                if ($config['data']->isEmpty()) continue;

            } elseif ($type === 'banner_custom') {
            } else {
                continue;
            }

            $blocks[] = $config;
        }

        $featuredNovels = NovelPromotion::active()->where('type', 'homepage_featured')
            ->whereHas('novel', $visible)->with('novel.publisher')->get()->pluck('novel')->filter()->values();
        $homeEvents = NovelPromotion::active()->whereHas('novel', $visible)
            ->with('novel:id,title,cover_image')->latest('starts_at')->take(3)->get();

        $discovery = (new \App\Services\BookDiscovery())->forHome($visibility);
        $latest = $this->chapterFeed($visibility)->limit(48)->get();
        $reviews = \App\Models\Review::forShelf()->category('review')->where('is_pinned', false)
            ->with(['user:id,name', 'novel:id,title,cover_image'])->limit(4);
        $reviewsLatest = (clone $reviews)->latest()->orderByDesc('id')->get();
        $reviewsPopular = $reviews->orderByDesc('recommends_count')->orderByDesc('views_count')->latest()->get();

        $topics = \App\Forum\Models\Thread::visibleTo(auth()->user())
            ->where('is_locked',false)->with(['section','author:id,name'])
            ->latest('last_post_at')->orderByDesc('id')->limit(5)->get();
        $shelf = $visibility->books(Novel::query())->whereHas('publishedChapters')
            ->withCount('publishedChapters')->with(['genres'=>$visibility->genres(...), 'publisher:id,name'])
            ->latest('updated_at')->orderByDesc('id');
        $shelves = collect([
            'Завершённые' => (clone $shelf)->where('status','completed')->take(6)->get(),
            'Новинки Plus' => (clone $shelf)->where('price','>',0)->take(6)->get(),
        ])->filter(fn ($books) => $books->isNotEmpty());

        return view('welcome', compact('topics','shelves','reviewsLatest', 'reviewsPopular', 'latest', 'discovery', 'blocks', 'featuredNovels', 'homeEvents'));
    }

    private function chapterFeed(BookVisibility $visibility)
    {
        return Chapter::published()
            ->select(['id','novel_id','title','is_locked','published_at','created_at'])
            ->whereHas('novel', $visibility->books(...))
            ->with('novel:id,title,cover_image')
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('id');
    }

    public function updates(Request $request) {
        $term = mb_substr(trim($request->string('q')->toString()),0,120);
        $free = $request->boolean('free');
        $chapters = $this->chapterFeed(app(BookVisibility::class))
            ->when($free, fn ($q) => $q->where('is_locked',false))
            ->when($term !== '', fn ($q) => $q->where(fn ($s) => BookSearch::matches($s, $term, ['title'])
                ->orWhereHas('novel', fn ($n) => BookSearch::matches($n, $term, ['title','author_name']))))
            ->paginate(50)->withQueryString();

        return view('updates.index', compact('chapters','term','free'));
    }
    public function show(Request $request, $id) {
        $visibility = app(BookVisibility::class);
        $novel = Novel::with([
            'publisher' => fn($q) => $q->withCount(['novels' => $visibility->books(...)]),
            'tags' => fn($q) => $visibility->tags($q)->orderBy('tags.sort_order')->orderBy('tags.name'),
            'genres' => fn($q) => $visibility->genres($q)->orderBy('genres.sort_order')->orderBy('genres.name'),
        ])->findOrFail($id);

        if (!Auth::check()) {
            if ($novel->hide_from_guests) abort(404);
            if ($novel->is_adult && filter_var(Setting::retrieve('hide_adult_for_guests', '1'), FILTER_VALIDATE_BOOLEAN)) abort(404);
        }

        $ip = $request->ip();
        $today = now()->toDateString();

        if (!NovelView::where('novel_id', $id)->where('ip_address', $ip)->where('viewed_at', $today)->exists()) {
            NovelView::create(['novel_id' => $id, 'ip_address' => $ip, 'user_agent' => $request->userAgent(), 'viewed_at' => $today]);
            $novel->increment('views');
        }

        $stats = [
            'day'   => NovelView::where('novel_id', $id)->where('viewed_at', $today)->count(),
            'month' => NovelView::where('novel_id', $id)->where('viewed_at', '>=', now()->subDays(30)->toDateString())->count(),
            'year'  => NovelView::where('novel_id', $id)->where('viewed_at', '>=', now()->subYear()->toDateString())->count(),
            'total' => $novel->views,
        ];

        $chapters = $novel->publishedChapters()->withCount(['comments', 'likes'])->orderBy('id')->get();
        $novel->setRelation('publishedChapters', $chapters);
        $byVolume = $chapters->groupBy('volume_id');
        $chapterGroups = $novel->volumes()->get()
            ->filter(fn ($volume) => $byVolume->has($volume->id))
            ->map(fn ($volume) => ['id' => $volume->id, 'title' => $volume->title, 'items' => $byVolume->get($volume->id)]);
        $unbound = $chapters->whereNull('volume_id');
        if ($unbound->isNotEmpty()) {
            $chapterGroups->push(['id' => null, 'title' => $chapterGroups->isEmpty() ? null : 'Без тома', 'items' => $unbound]);
        }

        $guestLimitEnabled = !Auth::check() && filter_var(Setting::retrieve('guest_chapter_limit_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        $guestChapterLimit = (int) Setting::retrieve('guest_chapter_limit', 3);

        $shelf = $visibility->books(Novel::query())->whereKeyNot($novel->id)->whereHas('publishedChapters')
            ->with(['genres' => $visibility->genres(...), 'publisher:id,name'])
            ->withCount('publishedChapters');
        $otherBooks = $novel->publisher ? (clone $shelf)->where('user_id', $novel->user_id)
            ->orderByDesc('views')->orderBy('id')->limit(3)->get() : collect();

        $genres = $novel->genres->modelKeys();
        $tags = $novel->tags->modelKeys();
        $similar = $shelf->whereNotIn('novels.id', $otherBooks->pluck('id'))
            ->withCount([
                'tags as shared_tags' => fn($q) => $q->whereIn('tags.id', $tags),
                'genres as shared_genres' => fn($q) => $q->whereIn('genres.id', $genres),
            ])->orderByDesc('shared_tags')->orderByDesc('shared_genres')
            ->orderByDesc('views')->orderBy('id')->limit(4)->get();

        $reading = Auth::check() ? ReadingProgress::where('user_id', Auth::id())
            ->where('novel_id', $novel->id)->orderByDesc('updated_at')->orderByDesc('id')
            ->pluck('percent', 'chapter_id')->intersectByKeys($chapters->keyBy('id')) : collect();
        $novelReviews = \App\Models\Review::published()->where('novel_id', $novel->id)
            ->with('user:id,name,username,avatar')->orderByDesc('recommends_count')->latest()->take(12)->get();

        return view('novel.show', compact('otherBooks', 'similar', 'novel', 'chapterGroups', 'stats',
            'reading', 'novelReviews', 'guestLimitEnabled', 'guestChapterLimit'));
    }
    public function read($novel_id, $chapter_id) {
        $novel   = Novel::findOrFail($novel_id);
        $chapter = Chapter::where('novel_id', $novel_id)->findOrFail($chapter_id);

        if (!Auth::check()) {
            if ($novel->hide_from_guests) abort(404);
            if ($novel->is_adult && filter_var(Setting::retrieve('hide_adult_for_guests', '1'), FILTER_VALIDATE_BOOLEAN)) abort(404);
        }

        $isBetaReader = Auth::check() && BetaReader::where('novel_id', $novel_id)->where('user_id', Auth::id())->exists();
        if (!$isBetaReader) {
            abort_if(!$novel->is_published || !$chapter->is_published || $chapter->published_at?->isFuture(), 404);
        }

        // All reader controls use one ordered list. No chapter bodies are loaded for the index.
        $contents = $novel->chapters()->when(!$isBetaReader, fn($q) => $q->published())
            ->orderBy('id')->get(['id', 'volume_id', 'title', 'is_locked', 'is_published', 'published_at']);
        $index = $contents->search(fn($row) => $row->id === $chapter->id);
        abort_if($index === false, 404);
        if (!Auth::check() && filter_var(Setting::retrieve('guest_chapter_limit_enabled', '0'), FILTER_VALIDATE_BOOLEAN)
            && $index >= (int) Setting::retrieve('guest_chapter_limit', 3)) {
            return view('novel.guest-restricted', compact('novel', 'chapter'));
        }

        if (!$chapter->is_unlocked) return view('novel.locked', compact('novel', 'chapter'));

        if ($chapter->is_patron_advance) {
            $days = (int) ($chapter->patron_advance_days ?? 0);
            $age = $chapter->published_at ? $chapter->published_at->diffInDays(now()) : 0;
            $expired = $days > 0 && $age >= $days;

            $hasAccess = false;
            if ($expired) {
                $hasAccess = true;
            } elseif (Auth::check()) {
                $u = Auth::user();
                $hasAccess = $u->canReadAdvance($novel_id)
                    || $u->hasRole(['super_admin', 'moderator', 'deputy_admin', 'owner'])
                    || ($novel->user_id === $u->id);
            }
            if (!$hasAccess) {
                return view('novel.locked', compact('novel', 'chapter'))->with('lockReason', 'patron');
            }
        }

        $volumeNames = $novel->volumes()->pluck('title', 'id');
        $progress = $recent = $marks = $unlocked = collect();
        if ($user = Auth::user()) {
            $entry = ReadingProgress::firstOrCreate(
                ['user_id' => $user->id, 'novel_id' => $novel_id, 'chapter_id' => $chapter_id],
                ['is_completed' => false, 'percent' => 0]
            );
            if (!$entry->wasRecentlyCreated) $entry->touch();
            $progress = $user->readingProgress()->where('novel_id', $novel_id)->pluck('percent', 'chapter_id');
            $marks = \App\Models\ChapterBookmark::where('user_id', $user->id)->where('novel_id', $novel_id)
                ->pluck('percent', 'chapter_id');
            $recent = app(\App\Services\ReaderLibrary::class)->history($user)
                ->with(['novel:id,title,cover_image', 'chapter:id,title'])
                ->latest('updated_at')->orderByDesc('id')->limit(12)->get();
            if ($contents->contains('is_locked', true)) {
                $readAll = $isBetaReader || $user->id === $novel->user_id || $user->hasRole('super_admin')
                    || DB::table('novel_editors')->where('novel_id', $novel_id)->where('user_id', $user->id)
                        ->where('can_read_paid', true)->exists();
                $unlocked = $readAll ? $contents->pluck('id')
                    : $user->unlockedChapters()->where('chapters.novel_id', $novel_id)->pluck('chapters.id');
            }
        }
        $initialPercent = request()->boolean('bookmark') && $marks->has($chapter->id)
            ? (float) $marks[$chapter->id] : (float) $progress->get($chapter->id, 0);

        return view('novel.read', compact('novel', 'chapter', 'isBetaReader', 'contents', 'volumeNames',
            'index', 'progress', 'marks', 'recent', 'unlocked', 'initialPercent'));
    }

    public function chapterContent($novel_id, $chapter_id) {
        $novel = Novel::findOrFail($novel_id);
        $chapter = Chapter::where('novel_id', $novel_id)->findOrFail($chapter_id);
        abort_if(!$novel->is_published || !$chapter->is_published, 404);
        if (!$chapter->is_unlocked) return response()->json(['error' => 'locked'], 403);
        $html = view('novel.partials.chapter-content-block', [
            'chapter' => $chapter,
            'fontSize' => request('font_size', 20),
        ])->render();
        $next = $chapter->nextChapter();
        $prev = $chapter->prevChapter();
        return response()->json([
            'id' => $chapter->id,
            'title' => $chapter->title,
            'html' => $html,
            'next_id' => $next?->id,
            'prev_id' => $prev?->id,
            'comments_count' => $chapter->comments()->count(),
        ]);
    }
}
