<?php

namespace App\Http\Controllers;

use App\Models\Novel;
use App\Services\BookVisibility;
use Illuminate\Http\Request;

class RankingsController extends Controller
{
    public function index(Request $request, BookVisibility $visibility)
    {
        $sort = $request->query('sort', 'views');
        if (! in_array($sort, ['rating', 'subs', 'views'], true)) {
            $sort = 'views';
        }
        $period = $request->query('period', 'all');
        if ($sort !== 'views' || ! in_array($period, ['month', 'week'], true)) {
            $period = 'all';
        }

        $query = $visibility->books(Novel::query())->whereHas('publishedChapters')
            ->with(['publisher:id,name', 'genres' => $visibility->genres(...)])
            ->withCount('publishedChapters')
            ->withAvg('ratings', 'score')
            ->withCount(['subscriptions as subs_count' => fn ($q) => $q->where('status', 'active')
                ->where(fn ($s) => $s->whereNull('expires_at')->orWhere('expires_at', '>', now()))]);

        if ($sort === 'views' && $period !== 'all') {
            $since = now()->subDays($period === 'week' ? 6 : 29)->toDateString();
            $query->withCount(['viewsLog as views_period' => fn ($q) => $q->where('viewed_at', '>=', $since)])
                ->orderByDesc('views_period');
        } elseif ($sort === 'subs') {
            $query->orderByDesc('subs_count');
        } elseif ($sort === 'rating') {
            $query->withExists('ratings')->orderByDesc('ratings_exists')->orderByDesc('ratings_avg_score');
        }
        $novels = $query->orderByDesc('views')->orderBy('id')->paginate(30)->withQueryString();

        return view('rankings.index', compact('novels', 'sort', 'period'));
    }
}
