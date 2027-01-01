<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PostResource\Pages;
use App\Models\Post;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Illuminate\Database\Eloquent\Model;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-newspaper';
    protected static ?string $navigationLabel = 'Блог';
    protected static string | \UnitEnum | null $navigationGroup = 'Сайт';
    protected static ?int $navigationSort = 4;
    protected static ?string $modelLabel = 'Запись';
    protected static ?string $pluralModelLabel = 'Блог';

    public static function canDelete(Model $record): bool
    {
        return parent::canDelete($record) && !$record->recruitmentApplications()->exists();
    }

    // Existing admin bookmarks still allow editing the original source.
    public static function form(\Filament\Schemas\Schema $form): \Filament\Schemas\Schema
    {
        $body = $form->getRecord()?->content_format === 'html'
            ? Forms\Components\Textarea::make('content')->label('Исходный HTML')->rows(20)
            : Forms\Components\MarkdownEditor::make('content')->label('Текст записи')
                ->fileAttachmentsDisk(config('filesystems.media'))->fileAttachmentsDirectory('blog_media');

        return $form->components([
            Forms\Components\TextInput::make('title')->required()->maxLength(200)->label('Заголовок'),
            Forms\Components\Select::make('category')->label('Рубрика')->required()->default('news')
                ->options(array_diff_key(Post::CATEGORIES, ['recruitment'=>true])),
            Forms\Components\FileUpload::make('image')->image()->label('Обложка')->maxSize(5120)
                ->disk(config('filesystems.media'))->directory('blog')->visibility('public'),
            $body->required()->maxLength(200000)->columnSpanFull(),
            Forms\Components\Toggle::make('is_recruitment')->label('Вакансия с приёмом откликов')
                ->helperText('Запись появится в разделе вакансий вместо выбранной рубрики.'),
            Forms\Components\Toggle::make('is_pinned')->label('Закрепить в ленте'),
            Forms\Components\Toggle::make('is_published')->label('Опубликовать')->default(false),
        ]);
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        $editor = fn (Post $record) => route('blog.edit', $record->slug);

        return $table->columns([
            Tables\Columns\ImageColumn::make('image_url')->label('Обложка')->imageWidth(82)->imageHeight(46),
            Tables\Columns\TextColumn::make('title')->label('Запись')->searchable()->wrap()
                ->description(fn (Post $record) => $record->section_label.' · '.$record->updated_at?->format('d.m.Y H:i')),
            Tables\Columns\TextColumn::make('author.name')->label('Автор')->searchable(),
            Tables\Columns\TextColumn::make('views')->label('Просмотры')->sortable(),
            Tables\Columns\TextColumn::make('comments_count')->counts('comments')->label('Комментарии')->sortable(),
            Tables\Columns\ToggleColumn::make('is_published')->label('В блоге'),
            Tables\Columns\TextColumn::make('updated_at')->label('Обновлено')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->defaultSort('updated_at', 'desc')
            ->recordUrl($editor)
            ->recordActions([
                EditAction::make()->label('Редактировать')->iconButton()->tooltip('Редактировать')->url($editor),
                DeleteAction::make()->label('Удалить')->iconButton()->tooltip('Удалить'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}
