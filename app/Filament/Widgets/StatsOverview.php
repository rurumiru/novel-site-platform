<?php

namespace App\Filament\Widgets;

use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Novel;
use App\Models\NovelView;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Schema;

class StatsOverview extends Widget
{
    protected static ?int $sort = -3;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.metrics';

    protected int|string|array $columnSpan = 'full';

    public int $period = 7;

    protected function getViewData(): array
    {
        $days = in_array($this->period, [7, 30, 90], true) ? $this->period : 7;
        $today = now()->toDateString();
        $start = now()->subDays($days - 1)->toDateString();
        $format = fn ($n) => number_format($n, 0, ',', ' ');

        $traffic = NovelView::whereBetween('viewed_at', [$start, $today])
            ->selectRaw('viewed_at, COUNT(*) as n')->groupBy('viewed_at')->pluck('n', 'viewed_at');
        $daily = collect(range($days - 1, 0))->map(fn ($offset) => [
            'day' => now()->subDays($offset)->format('d.m'),
            'count' => (int) $traffic->get(now()->subDays($offset)->toDateString(), 0),
        ]);
        $max = max(1, $daily->max('count'));
        $signups = User::where('created_at', '>=', $start)->count();
        $comments = Comment::where('created_at', '>=', $start)->count();
        $commentsToday = Comment::whereDate('created_at', $today)->count();
        $payments = Transaction::where('status', 'completed')->where('created_at', '>=', $start);
        $revenue = (clone $payments)->sum('amount');
        $revenueToday = $payments->whereDate('created_at', $today)->sum('amount');
        $active = Subscription::where('status', 'active')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
        $subs = Schema::hasTable('subscriptions') ? (clone $active)->count() : 0;
        $newSubs = $subs ? $active->where('created_at', '>=', $start)->count() : 0;
        $books = Novel::where('is_published', true)->count();
        $chapters = Chapter::published()->whereHas('novel', fn ($q) => $q->where('is_published', true))->count();
        $period = 'за '.$days.' дней';

        return [
            'days' => $days, 'daily' => $daily, 'max' => $max,
            'metrics' => [
                ['Просмотры', $format($traffic->sum()), $format($traffic->get($today, 0)).' сегодня', 'eye', null],
                ['Пользователи', $format(User::count()), '+'.$format($signups).' '.$period, 'users', url('/admin/users')],
                ['Книги', $format($books), 'Глав опубликовано · '.$format($chapters), 'book-open', url('/admin/novels')],
                ['Комментарии '.$period, $format($comments), $format($commentsToday).' сегодня', 'comments', url('/admin/comments')],
                ['Активные подписки', $format($subs), '+'.$format($newSubs).' '.$period, 'bookmark', null],
                ['Доход '.$period, $format($revenue).' ₽', $format($revenueToday).' ₽ сегодня', 'wallet', null],
            ],
        ];
    }
}
