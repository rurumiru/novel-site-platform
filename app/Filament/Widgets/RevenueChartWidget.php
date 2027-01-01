<?php

namespace App\Filament\Widgets;

use App\Models\Transaction;
use Filament\Widgets\ChartWidget;

class RevenueChartWidget extends ChartWidget
{
    protected ?string $heading = 'Доход';

    protected ?string $description = 'Сумма успешных транзакций по дням, ₽';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '235px';

    public ?string $filter = '30';

    protected function getFilters(): ?array
    {
        return ['7' => '7 дней', '30' => '30 дней', '90' => '90 дней'];
    }

    protected function getData(): array
    {
        $days = in_array($this->filter, ['7', '30', '90'], true) ? (int) $this->filter : 30;
        $labels = [];
        $values = [];

        $rows = Transaction::where('status', 'completed')
            ->where('created_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->selectRaw('DATE(created_at) as d, SUM(amount) as total')
            ->groupBy('d')
            ->pluck('total', 'd');

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $labels[] = now()->subDays($i)->format('d.m');
            $values[] = (int) ($rows[$date] ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Доход, ₽',
                    'data' => $values,
                    'borderColor' => '#797979',
                    'backgroundColor' => 'rgba(125,125,125,0.10)',
                    'tension' => 0.35,
                    'fill' => true,
                    'pointRadius' => 0,
                    'pointHoverRadius' => 5,
                    'borderWidth' => 2,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                    'grid' => ['color' => 'rgba(125, 125, 125, 0.1)'],
                ],
                'x' => [
                    'grid' => ['display' => false],
                    'ticks' => ['maxTicksLimit' => 10],
                ],
            ],
            'interaction' => ['intersect' => false, 'mode' => 'index'],
        ];
    }
}
