<?php

namespace App\Filament\Widgets;

use App\Models\Novel;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;

class TopNovelsWidget extends Widget
{
    protected string $view = 'filament.widgets.top-novels';

    protected static ?int $sort = 11;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 1];

    protected function getViewData(): array
    {
        $weekAgo = now()->subDays(6)->toDateString();

        $novels = Novel::where('is_published', true)
            ->withCount(['viewsLog as views_week' => fn ($q) => $q->where('viewed_at', '>=', $weekAgo)])
            ->withCount(['ratings as avg_rating' => fn ($q) => $q->select(DB::raw('coalesce(avg(score),0)'))])
            ->withCount(['chapters' => fn ($q) => $q->published()])
            ->orderByDesc('views_week')
            ->take(8)
            ->get();

        return ['novels' => $novels];
    }
}
