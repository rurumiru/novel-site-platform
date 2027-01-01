<?php

namespace Database\Seeders;

use App\Models\ChapterBookmark;
use App\Models\Novel;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoReadingSeeder extends Seeder
{
    /** Keep demo_reader2 empty and never replace a reader's existing library. */
    public function run(): void
    {
        $reader = User::where('username', 'demo_reader')->where('is_demo', true)->first();
        if (! $reader || $reader->readingProgress()->exists() || $reader->favorites()->exists()
            || ChapterBookmark::where('user_id', $reader->id)->exists()) {
            return;
        }
        $books = Novel::where('is_demo', true)->where('is_published', true)
            ->with('publishedChapters')->get()->keyBy('cover_image');
        DB::transaction(function () use ($books, $reader) {
            $samples = [
                'tower' => [0, [100, 48]], 'story-0' => [1, [100, 100, 64]], 'garden' => [2, [100, 27]],
                'sky' => [4, [72]], 'story-5' => [6, [100, 100, 100, 100]], 'scribe' => [10, [100, 100, 100, 100]],
                'maple' => [32, [37]], 'story-2' => [38, [100, 62]], 'wolf' => [0, []], 'clock' => [0, []],
                'story-4' => [0, []], 'story-1' => [0, []],
            ];
            $base = now()->subMinutes(24);
            foreach ($samples as $art => [$days,$percentages]) {
                $book = $books->get("rurumi/$art.webp");
                if (! $book) {
                    continue;
                }
                $date = $base->copy()->subDays($days);
                if (! in_array($art, ['maple', 'story-2', 'story-5', 'sky'], true)) {
                    $reader->favorites()->attach($book, ['created_at' => $date, 'updated_at' => $date]);
                    $base->subMinutes(26);
                }
                foreach ($percentages as $index => $percent) {
                    $chapter = $book->publishedChapters->get($index);
                    if (! $chapter) {
                        continue;
                    }
                    $time = $date->copy()->subMinutes((count($percentages) - $index - 1) * 21);
                    $data = ['user_id' => $reader->id, 'novel_id' => $book->id, 'chapter_id' => $chapter->id,
                        'percent' => $percent, 'created_at' => $time, 'updated_at' => $time];
                    ReadingProgress::create($data + ['is_completed' => $percent > 90]);
                    if (in_array($art, ['tower', 'garden', 'story-0'], true) && $percent < 100) {
                        ChapterBookmark::create($data);
                    }
                }
            }
        });
    }
}
