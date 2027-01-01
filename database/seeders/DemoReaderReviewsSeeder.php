<?php

namespace Database\Seeders;

use App\Models\Novel;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoReaderReviewsSeeder extends Seeder
{
    public function run(): void
    {
        $reader = User::where('username', 'demo_reader')->where('is_demo', true)->first();
        if (! $reader) {
            return;
        }
        $reviews = [
            ['story-0', 'За что я полюбил этот странный порт',
                'Уже на первой странице хочется знать, как на буксире у кита оказалась шхуна с семейным флагом Инги. А к финалу я переживал больше за самого кита.'],
            ['scribe', 'Всё начинается с одного пропавшего слова',
                'Больше всего запомнились дети во дворе. Они видят снег, хотят в него играть и не могут объяснить друг другу, как называется их игра. Ради таких деталей я и читаю короткие истории.'],
        ];
        foreach ($reviews as $n => [$art,$title,$text]) {
            $book = Novel::where('is_demo', true)->where('cover_image', "rurumi/$art.webp")->first();
            if (! $book) {
                continue;
            }
            $when = now()->subDays($n + 1);
            Review::firstOrCreate(['user_id' => $reader->id, 'novel_id' => $book->id], [
                'title' => $title, 'body' => '<p>'.e($text).'</p>', 'category' => 'review', 'is_demo' => true,
                'is_published' => true, 'last_activity_at' => $when, 'created_at' => $when,
            ]);
        }
    }
}
