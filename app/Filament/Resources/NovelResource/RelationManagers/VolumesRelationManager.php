<?php
namespace App\Filament\Resources\NovelResource\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Actions\CreateAction;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist;

class VolumesRelationManager extends RelationManager {
    protected static string $relationship = 'volumes';
    protected static ?string $title = 'Тома';
    protected static ?string $recordTitleAttribute = 'title';

    public function form(Schema $schema): Schema {
        return $schema->components([
            Forms\Components\TextInput::make('title')
                ->label('Название тома')
                ->required()
                ->maxLength(255)
                ->placeholder('Например: Том 1. Начало'),
            
            Forms\Components\TextInput::make('sort_order')
                ->label('Порядок сортировки')
                ->numeric()
                ->default(0)
                ->required(),
        ]);
    }

    public function table(Table $table): Table {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable()
                    ->width(50),
                
                Tables\Columns\TextColumn::make('title')
                    ->label('Название')
                    ->searchable(),
                
                Tables\Columns\TextColumn::make('chapters_count')
                    ->counts('chapters')
                    ->label('Кол-во глав')
                    ->badge()
                    ->color('info'),
                    
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d.m.Y')
                    ->label('Создан')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Добавить том'),
            ])
            ->recordActions([
                Action::make('view_chapters')
                    ->label('Главы')
                    ->icon('heroicon-o-book-open')
                    ->color('info')
                    ->modalHeading(fn ($record) => 'Главы тома: ' . $record->title)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Закрыть')
                    ->modalContent(function ($record) {
                        $chapters = $record->chapters()->orderBy('sort_order')->get();
                        return view('filament.partials.volume-chapters-modal', compact('chapters'));
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order');
    }
}
