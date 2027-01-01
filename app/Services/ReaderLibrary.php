<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\ChapterBookmark;
use App\Models\Novel;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class ReaderLibrary
{
    public function __construct(private BookVisibility $visibility) {}

    public function history(User $user): Builder
    {
        return ReadingProgress::where('reading_progress.user_id', $user->id)
            ->whereHas('novel', $this->visibility->books(...))
            ->whereHas('chapter', fn ($q) => $q->published()->whereColumn('chapters.novel_id', 'reading_progress.novel_id'));
    }

    public function bookmarks(User $user): Builder
    {
        return ChapterBookmark::where('user_id', $user->id)
            ->whereHas('novel', $this->visibility->books(...))
            ->whereHas('chapter', fn ($q) => $q->published()->whereColumn('chapters.novel_id', 'chapter_bookmarks.novel_id'));
    }

    /** One row per book, with the most recently visited chapter and progress over all public chapters. */
    public function books(User $user): Builder
    {
        $visits = $this->history($user)->select(['novel_id', 'chapter_id', 'updated_at', 'percent'])
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY novel_id ORDER BY updated_at DESC, id DESC) AS position_in_book')
            ->selectRaw('SUM(CASE WHEN percent > 90 THEN 100 ELSE percent END) OVER (PARTITION BY novel_id) AS points');
        $totals = Chapter::published()->select('novel_id')->selectRaw('COUNT(*) AS released')->groupBy('novel_id');

        $rows = $this->visibility->books(Novel::query())
            ->leftJoinSub($visits, 'visits', fn ($j) => $j->on('visits.novel_id', 'novels.id')->where('position_in_book', 1))
            ->leftJoinSub($totals, 'totals', 'totals.novel_id', 'novels.id')
            ->leftJoin('favorites', fn ($j) => $j->on('favorites.novel_id', 'novels.id')->where('favorites.user_id', $user->id))
            ->leftJoin('chapters as current_chapter', 'current_chapter.id', 'visits.chapter_id')
            ->where(fn ($q) => $q->whereNotNull('visits.chapter_id')->orWhereNotNull('favorites.id'))
            ->select(['novels.id', 'novels.title', 'novels.cover_image', 'novels.user_id', 'novels.author_name', 'novels.status',
                'visits.chapter_id', 'visits.percent', 'visits.updated_at as visited_at', 'current_chapter.title as chapter_title',
                'favorites.id as saved_id', 'favorites.created_at as saved_at'])
            ->addSelect(['next_chapter_id' => Chapter::published()->select('chapters.id')
                ->whereColumn('chapters.novel_id', 'novels.id')
                ->whereColumn('chapters.sort_order', '>', 'current_chapter.sort_order')
                ->where('visits.percent', '>', 90)
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('reading_progress')
                    ->where('user_id', $user->id)->whereColumn('chapter_id', 'chapters.id')->where('percent', '>', 90))
                ->orderBy('sort_order')->orderBy('id')->limit(1)])
            ->selectRaw('COALESCE(totals.released,0) AS published_chapters_count')
            ->selectRaw('COALESCE(visits.points / NULLIF(totals.released,0),0) AS book_percent')
            ->selectRaw("CASE WHEN visits.chapter_id IS NULL THEN 'unread'
                WHEN visits.points >= 100 * totals.released AND novels.status = 'completed' THEN 'finished'
                WHEN visits.updated_at < ? THEN 'paused' ELSE 'reading' END AS shelf", [now()->subDays(30)]);

        return Novel::query()->fromSub($rows, 'novels')
            ->with(['genres' => $this->visibility->genres(...), 'publisher:id,name'])
            ->withCasts(['visited_at' => 'datetime', 'saved_at' => 'datetime']);
    }

    public function searchChapters(Builder $query, string $search): Builder
    {
        $byTitle = fn ($q) => BookSearch::matches($q, $search, ['title']);

        return $query->where(fn ($q) => $q->whereHas('novel', $byTitle)->orWhereHas('chapter', $byTitle));
    }

    public function searchBooks(Builder $query, string $search): Builder
    {
        return $query->where(fn ($q) => BookSearch::matches($q, $search, ['title', 'author_name'])
            ->orWhereHas('publisher', fn ($p) => BookSearch::matches($p, $search, ['name', 'username'])));
    }

    public function counts(User $user): array
    {
        $stats = DB::query()->fromSub($this->books($user), 'books')
            ->selectRaw('COUNT(*) AS total, COUNT(saved_id) AS favorites')
            ->selectRaw("COUNT(CASE WHEN shelf = 'reading' THEN 1 END) AS reading")
            ->selectRaw("COUNT(CASE WHEN shelf = 'finished' THEN 1 END) AS finished")
            ->selectRaw("COUNT(CASE WHEN shelf = 'paused' THEN 1 END) AS paused")->first();

        return (array) $stats + ['bookmarks' => $this->bookmarks($user)->count()];
    }
}
