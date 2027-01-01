<?php
namespace App\Filament\Resources\NovelResource\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class EditorsRelationManager extends RelationManager {
    protected static string $relationship = 'editors';
    protected static ?string $title = 'Редакторы';

    public function table(Table $table): Table {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->label('Имя')->searchable(),
            Tables\Columns\TextColumn::make('email')->label('Email')->searchable(),
            Tables\Columns\ToggleColumn::make('can_read_paid')
                ->label('Платные главы')
                ->getStateUsing(fn ($record) => $record->pivot->can_read_paid)
                ->updateStateUsing(function ($record, $state) {
                    $record->pivot->update(['can_read_paid' => $state]);
                }),
        ])
        ->headerActions([
            AttachAction::make()
                ->preloadRecordSelect()
                ->label('Добавить редактора')
                ->form(fn (AttachAction $action): array => [
                    $action->getRecordSelect(),
                    Forms\Components\Toggle::make('can_read_paid')->label('Доступ к платным главам')->default(false),
                ]),
        ])
        ->recordActions([
            DetachAction::make()->label('Удалить'),
        ]);
    }
}
