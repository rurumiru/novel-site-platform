<?php

namespace App\Filament\Pages;

use App\Filament\Resources\NovelResource;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Обзор платформы';

    protected static ?string $navigationLabel = 'Обзор';

    public function getSubheading(): string
    {
        return now()->locale('ru')->isoFormat('D MMMM YYYY, dddd');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('website')->label('На сайт')->icon('heroicon-o-arrow-up-right')
                ->url(route('home'))->openUrlInNewTab()->outlined(),
            Action::make('catalog')->label('Управление книгами')->icon('heroicon-o-book-open')
                ->url(NovelResource::getUrl())->visible(NovelResource::canViewAny()),
        ];
    }
}
