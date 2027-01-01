<?php
namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Str;
use App\Models\Sticker;
use Illuminate\Support\Facades\Cache;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use App\Filament\Resources\StickerPackResource\Pages\ListStickerPacks;
use App\Filament\Resources\StickerPackResource\Pages\CreateStickerPack;
use App\Filament\Resources\StickerPackResource\Pages\EditStickerPack;
use App\Models\StickerPack;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;

class StickerPackResource extends Resource
{
    protected static ?string $model = StickerPack::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationLabel = 'Наборы стикеров';
    protected static string | \UnitEnum | null $navigationGroup = 'Контент';
    protected static ?int    $navigationSort  = 30;
    protected static ?string $modelLabel = 'Набор стикеров';
    protected static ?string $pluralModelLabel = 'Наборы стикеров';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Набор')->schema([
                Forms\Components\TextInput::make('name')->label('Название')->required(),
                Forms\Components\TextInput::make('slug')->label('Slug (латиница)')->required()
                    ->helperText('Используется в URL-параметрах. a-z, 0-9, -, _')
                    ->regex('/^[a-z0-9_\-]+$/'),
                Forms\Components\FileUpload::make('cover_image')
                    ->image()->disk(config('filesystems.media'))->directory('stickers/covers')->visibility('public')
                    ->label('Обложка набора (необязательно)'),
                Forms\Components\Toggle::make('is_active')->default(true)->label('Активен'),
                Forms\Components\TextInput::make('sort_order')->numeric()->default(0)->label('Порядок'),
            ])->columns(2),

            Section::make('Стикеры')
                ->description('Загружайте по одному или сразу пачку — они будут добавлены в набор автоматически.')
                ->schema([
                    Forms\Components\FileUpload::make('bulk_uploads')
                        ->label('Загрузить стикеры')
                        ->multiple()
                        ->image()
                        ->disk(config('filesystems.media'))->directory('stickers/img')->visibility('public')
                        ->maxSize(2048)
                        ->helperText('PNG/WEBP, до 2 МБ. Quad-shape (квадратные) лучше всего.')
                        ->dehydrated(false)
                        ->afterStateUpdated(function ($state, $record) {
                            if (!$record || empty($state)) return;
                            foreach ((array) $state as $path) {
                                if (is_string($path) && $path) {
                                    $base = pathinfo($path, PATHINFO_FILENAME);
                                    $slug = Str::slug($base . '-' . substr(md5($path), 0, 6));
                                    Sticker::create([
                                        'pack_id'    => $record->id,
                                        'name'       => $base,
                                        'slug'       => $slug,
                                        'image_path' => $path,
                                        'is_active'  => true,
                                    ]);
                                }
                            }
                            Cache::forget('eri-stickers-map');
                        })
                        ->visible(fn ($record) => (bool) $record),
                ])->visible(fn ($record) => (bool) $record),
        ]);
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table->columns([
            Tables\Columns\ImageColumn::make('cover_image')->disk(config('filesystems.media'))->label('Обложка'),
            Tables\Columns\TextColumn::make('name')->label('Название')->searchable()->sortable(),
            Tables\Columns\TextColumn::make('slug')->label('Slug')->fontFamily('mono'),
            Tables\Columns\TextColumn::make('stickers_count')->counts('stickers')->label('Стикеров'),
            Tables\Columns\ToggleColumn::make('is_active')->label('Активен'),
            Tables\Columns\TextColumn::make('sort_order')->label('Порядок')->sortable(),
        ])
        ->defaultSort('sort_order')
        ->recordActions([
            EditAction::make(),
            DeleteAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListStickerPacks::route('/'),
            'create' => CreateStickerPack::route('/create'),
            'edit'   => EditStickerPack::route('/{record}/edit'),
        ];
    }
}
