<?php
namespace App\Filament\Resources\UserResource\RelationManagers;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class NovelAccessesRelationManager extends RelationManager {
    protected static string $relationship = 'novelAccesses';
    protected static ?string $title = 'Доступ к закрытым новеллам';

    public function form(Schema $schema): Schema {
        return $schema->components([
            Forms\Components\Select::make('novel_id')
                ->relationship('novel', 'title')
                ->required()
                ->label('Новелла'),
            Forms\Components\Toggle::make('is_full_access')
                ->label('Полный доступ')
                ->live(),
            Forms\Components\TextInput::make('chapters_count')
                ->numeric()
                ->label('Кол-во открытых глав')
                ->hidden(fn (Get $get) => $get('is_full_access'))
                ->default(0),
        ]);
    }

    public function table(Table $table): Table {
        return $table->columns([
            Tables\Columns\TextColumn::make('novel_id')->label('ID Новеллы'),
            Tables\Columns\IconColumn::make('is_full_access')->boolean()->label('Full'),
            Tables\Columns\TextColumn::make('chapters_count')->label('Глав открыто'),
        ])->headerActions([CreateAction::make()])->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
