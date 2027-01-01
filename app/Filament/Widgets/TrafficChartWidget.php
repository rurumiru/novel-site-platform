<?php

namespace App\Filament\Widgets;

use App\Models\NovelView;
use Filament\Widgets\ChartWidget;

class TrafficChartWidget extends ChartWidget
{
    protected static bool $isLazy = false;

    protected ?string $heading = 'Просмотры';

    protected ?string $description = 'Открытия страниц новелл и глав по дням';

    protected static ?int $sort = -1;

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

        $rows = NovelView::where('viewed_at', '>=', now()->subDays($days - 1)->toDateString())
            ->selectRaw('viewed_at as d, COUNT(*) as total')
            ->groupBy('viewed_at')
            ->pluck('total', 'd');

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $labels[] = now()->subDays($i)->format('d.m');
            $values[] = (int) ($rows[$date] ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Просмотры',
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
