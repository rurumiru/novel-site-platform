<?php

namespace Database\Seeders;

use App\Models\Novel;
use App\Models\Tag;
use Illuminate\Database\Seeder;

class DemoTopicsSeeder extends Seeder
{
    public function run(): void
    {
        $topics = [
            'tower' => ['Древние тайны', 'Магия', 'Затерянный мир', 'Артефакты', 'Путешествие', 'Другой мир', 'Загадки'],
            'garden' => ['Звёзды', 'Первая любовь', 'Магия', 'Тайны города'],
            'scribe' => ['Книги', 'Магия', 'Память', 'Загадки'],
            'wolf' => ['Север', 'Семейная тайна', 'Путешествие'],
            'maple' => ['Поединки', 'Восток', 'Мастер и ученик'],
            'sky' => ['Летающие острова', 'Путешествие', 'Затерянный мир'],
            'clock' => ['Тайны города', 'Петля времени', 'Память'],
            'story-0' => ['Море', 'Путешествие', 'Семейная тайна'],
            'story-1' => ['Музыка', 'Память', 'Загадки'],
            'story-2' => ['Тайны города', 'Магия'],
            'story-3' => ['Север', 'Загадки'],
            'story-4' => ['Путешествие', 'Пустыня'],
            'story-5' => ['Звёзды', 'Магия', 'Море'],
        ];
        $books = Novel::where('is_demo', true)->whereHas('publisher', fn ($q) => $q->where('is_demo', true)->where('username', 'demo_author'))->get();
        foreach ($books as $book) {
            $names = $topics[pathinfo((string) $book->cover_image, PATHINFO_FILENAME)] ?? [];
            $ids = collect($names)->map(fn ($name) => Tag::firstOrCreate(['name' => $name]))
                ->reject(fn (Tag $tag) => $tag->is_restricted || $tag->is_adult)->pluck('id');
            $book->tags()->syncWithoutDetaching($ids);
        }
    }
}
