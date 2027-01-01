<?php

namespace App\Services;

use App\Models\Novel;
use Illuminate\Support\Str;

final class BookDiscovery
{
    public function forHome(BookVisibility $visibility): array
    {
        $base = $visibility->books(Novel::query())->whereHas('publishedChapters');
        $popular = (clone $base)->orderByDesc('views')->orderBy('id')->limit(18)->pluck('id');
        $recent = (clone $base)->latest()->orderByDesc('id')->limit(18)->pluck('id');
        $ongoing = (clone $base)->where('status', 'ongoing')->orderByDesc('views')->orderBy('id')->limit(5)->pluck('id');
        $complete = (clone $base)->where('status', 'completed')->latest('updated_at')->orderByDesc('id')->limit(18)->pluck('id');

        $books = (clone $base)->whereKey($popular->merge($recent)->merge($complete)->merge($ongoing)->unique()->all())
            ->with(['publisher:id,name', 'genres' => $visibility->genres(...), 'publishedChapters' => fn ($query) => $query->select('id', 'novel_id', 'sort_order')->limit(1)])
            ->withCount('publishedChapters')->get()->mapWithKeys(function (Novel $book) {
                $cover = Novel::storageUrl($book->cover_image);
                $art = match ($book->cover_image) {
                    'rurumi/tower.webp', 'rurumi/garden.webp', 'rurumi/scribe.webp' => asset(str_replace('.webp', '-wide.webp', $book->cover_image)),
                    default => null,
                };
                $first = $book->publishedChapters->first();

                $description = Str::squish(strip_tags((string) $book->description));
                $sentences = preg_split('/(?<=[.!?…])\s+/u', $description);
                $intro = $sentences[0] ?? '';
                if (isset($sentences[1]) && mb_strlen($intro.' '.$sentences[1]) <= 124) {
                    $intro .= ' '.$sentences[1];
                }
                return [$book->id => [
                    'id' => $book->id,
                    'title' => $book->title,
                    'author' => $book->author_name ?: $book->publisher?->name,
                    'url' => route('novel.show', $book->id),
                    'read' => $first ? route('novel.read', [$book->id, $first->id]) : null,
                    'genre' => $book->genres->first()?->name ?? 'Новелла',
                    'genreUrl' => route('catalog', ['genre' => $book->genres->first()?->id]),
                    'description' => Str::limit($intro, 124),
                    'finished' => $book->status === 'completed',
                    'chapters' => $book->published_chapters_count,
                    'cover' => $cover ?: asset('rurumi/guide.webp'),
                    'art' => Novel::storageUrl($book->background_image) ?: $art,
                ]];
            });

        // Keep the selection stable through the week, including when a book has no banner.
        $pool = $popular->sort()->values();
        $week = intdiv(now()->startOfWeek()->getTimestamp(), 604800);
        $offset = $week % max(1, $pool->count());
        $ordered = $pool->slice($offset)->concat($pool->take($offset))->values();
        $panoramas = $ordered->filter(fn ($id) => !empty($books[$id]['art']))->take(3);
        $slides = $panoramas->concat($ordered->diff($panoramas))->take(5)->values();
        $recommended = $recent->diff($slides)->concat($recent->intersect($slides))->values();

        return [
            'books' => $books->all(),
            'slides' => $slides->all(),
            'shelves' => [
                ['name' => 'Все', 'ids' => $recommended->all()],
                ['name' => 'Новинки', 'ids' => $recent->all()],
                ['name' => 'Популярные', 'ids' => $popular->all()],
                ['name' => 'Завершённые', 'ids' => $complete->all()],
            ],
            'top' => $popular->take(5)->values()->all(),
            'newcomers' => $recent->take(5)->values()->all(),
            'ongoing' => $ongoing->all(),
            'catalog' => route('catalog'),
        ];
    }
}
