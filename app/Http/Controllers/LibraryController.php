<?php

namespace App\Http\Controllers;

use App\Models\BetaReader;
use App\Models\ChapterBookmark;
use App\Models\Novel;
use App\Services\ReaderLibrary;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    private function search(Request $request): string
    {
        return mb_substr(trim($request->string('q')->toString()), 0, 100);
    }

    public function index(Request $request, ReaderLibrary $library)
    {
        $user = $request->user();
        $counts = $library->counts($user);
        $shelves = ['total' => 'Все книги', 'reading' => 'Читаю', 'favorites' => 'Избранное',
            'finished' => 'Прочитано', 'paused' => 'На паузе', 'bookmarks' => 'Закладки'];
        $beta = Novel::whereIn('id', BetaReader::where('user_id', $user->id)->select('novel_id'));
        if ($counts['beta'] = (clone $beta)->count()) {
            $shelves['beta'] = 'Бета-чтение';
        }
        $shelf = $request->string('shelf')->toString();
        if (! isset($shelves[$shelf])) {
            $shelf = 'total';
        }
        $sort = $request->query('sort') === 'title' ? 'title' : 'recent';
        $search = $this->search($request);

        if ($shelf === 'bookmarks') {
            $query = $library->bookmarks($user)->with(['novel:id,title,cover_image,user_id', 'novel.publisher:id,name', 'chapter:id,title'])
                ->when($search !== '', fn ($q) => $library->searchChapters($q, $search));
            if ($sort === 'title') {
                $query->orderBy(Novel::select('title')->whereColumn('novels.id', 'chapter_bookmarks.novel_id'));
            }
            $query->latest();
        } else {
            $query = $shelf === 'beta' ? $beta->with(['publisher:id,name', 'genres:id,name'])->withCount('chapters as published_chapters_count') : $library->books($user);
            if ($shelf === 'favorites') {
                $query->whereNotNull('saved_id');
            } elseif (in_array($shelf, ['reading', 'paused', 'finished'], true)) {
                $query->where('shelf', $shelf);
            }
            $query->when($search !== '', fn ($q) => $library->searchBooks($q, $search));
            if ($sort === 'title') {
                $query->orderBy('title');
            } elseif ($shelf === 'beta') {
                $query->latest();
            } elseif ($shelf === 'favorites') {
                $query->orderByDesc('saved_at');
            } else {
                $query->orderByRaw('COALESCE(visited_at,saved_at) DESC');
            }
        }
        $items = $query->orderByDesc('id')->paginate(18)->withQueryString();

        return view('library.index', compact('user', 'shelves', 'counts', 'items', 'search', 'shelf', 'sort'));
    }

    public function history(Request $request, ReaderLibrary $library)
    {
        $user = $request->user();
        $search = $this->search($request);
        $period = $request->integer('days');
        if (! in_array($period, [7, 30, 90], true)) {
            $period = 0;
        }
        $items = $library->history($user)
            ->when($period, fn ($q) => $q->where('updated_at', '>=', now()->startOfDay()->subDays($period - 1)))
            ->when($search !== '', fn ($q) => $library->searchChapters($q, $search))
            ->with(['novel:id,title,cover_image,user_id', 'novel.publisher:id,name', 'chapter:id,title'])
            ->latest('updated_at')->orderByDesc('id')->paginate(24)->withQueryString();

        return view('library.history', compact('user', 'items', 'search', 'period'));
    }

    public function remove(Request $request, string $kind, int $id)
    {
        $user = $request->user();
        match ($kind) {
            'history' => $user->readingProgress()->whereKey($id)->delete(),
            'bookmarks' => ChapterBookmark::where('user_id', $user->id)->whereKey($id)->delete(),
            'favorites' => $user->favorites()->detach($id),
            default => abort(404),
        };

        return back()->with('success', match ($kind) {
            'history' => 'Запись и позиция чтения этой главы удалены.',
            'bookmarks' => 'Закладка удалена.',
            'favorites' => 'Книга убрана из избранного.',
        });
    }
}
