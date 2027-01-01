<?php

namespace Tests\Feature;

use App\Models\ChapterBookmark;
use App\Models\Novel;
use App\Models\ReadingProgress;
use App\Models\User;
use App\Services\ReaderLibrary;
use Database\Seeders\DemoArtworkSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReaderAccountTest extends TestCase
{
    use RefreshDatabase;

    private function reader(): User
    {
        $this->seed([DemoSeeder::class, DemoArtworkSeeder::class]);
        $user = User::whereUsername('demo_reader')->firstOrFail();
        $this->actingAs($user);

        return $user;
    }

    public function test_private_pages_and_shelves(): void
    {
        foreach (['/profile', '/profile/settings', '/library', '/history'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $reader = $this->reader();
        $this->get('/profile')->assertOk()->assertSee('Продолжить чтение')->assertSee('Демо Читатель');
        foreach (['/profile/settings', '/profile?section=transactions', '/profile?section=purchases', '/history', '/library', '/library?shelf=bookmarks', '/library?shelf=paused', '/library?shelf=favorites'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/library?shelf=finished')->assertSee('Последний Переписчик')->assertDontSee('Хроники Безмолвной Башни');
        $this->get('/library?q='.urlencode('бАшНИ'))->assertSee('Хроники Безмолвной Башни')->assertDontSee('Последний Переписчик');
        $this->get('/library?shelf=bookmarks&q='.urlencode('башни'))->assertSee('Глава 2')->assertDontSee('Последний Переписчик');
        $this->get('/library?q=%25')->assertSee('Ничего не найдено');
        $this->get('/history?q='.urlencode('гЛаВА 2'))->assertSee('Хроники Безмолвной Башни')->assertDontSee('Глава 1');
        $this->get('/history?days=7')->assertOk()->assertDontSee('Последний Переписчик')->assertSee('Хроники Безмолвной Башни');
        $this->get('/history?q='.urlencode('бАшНИ'))->assertSee('Глава 2')->assertSee('Глава 1');
        $this->get('/user/'.$reader->id)->assertOk()->assertDontSee($reader->email)->assertDontSee('Хроники Безмолвной Башни');
        $this->actingAs(User::whereUsername('demo_reader2')->firstOrFail());
        $this->get('/history')->assertOk()->assertSee('История пока пуста')->assertDontSee('Хроники Безмолвной Башни');
        $this->get('/library')->assertOk()->assertSee('На этой полке пока нет книг');
    }

    public function test_book_progress_uses_all_available_chapters_and_opening_does_not_finish_a_book(): void
    {
        $this->reader();
        $reader = User::whereUsername('demo_reader2')->firstOrFail();
        $this->actingAs($reader);
        $book = Novel::where('title', 'Последний Переписчик')->firstOrFail();
        $chapters = $book->publishedChapters;
        $chapters[2]->update(['published_at' => now()->addWeek()]);
        $chapters[3]->update(['is_published' => false]);
        $chapters[1]->update(['sort_order' => 50]);
        $this->get(route('novel.read', [$book->id, $chapters[1]->id]))->assertOk()->assertDontSee('rel="prefetch"', false);
        $this->assertFalse((bool) $reader->readingProgress()->firstOrFail()->is_completed);
        $library = app(ReaderLibrary::class);
        $this->assertSame(1, $library->counts($reader)['reading']);
        foreach ([1, 0] as $idx) {
            $this->postJson('/progress/save', ['novel_id' => $book->id, 'chapter_id' => $chapters[$idx]->id, 'percent' => 100])->assertOk();
            if ($idx === 1) {
                $this->assertEquals(50, $library->books($reader)->firstOrFail()->book_percent);
            }
        }
        $this->assertSame(1, $library->counts($reader)['finished']);
        $this->get(route('novel.read', [$book->id, $chapters[1]->id]))->assertOk();
        $this->assertSame(1, $library->counts($reader)['finished']);
        $this->postJson('/progress/save', ['novel_id' => $book->id, 'chapter_id' => 1, 'percent' => 25])->assertUnprocessable();
    }

    public function test_removal_is_scoped_to_the_owner_and_keeps_other_shelves(): void
    {
        $reader = $this->reader();
        $mark = ChapterBookmark::whereUserId($reader->id)->firstOrFail();
        $entry = ReadingProgress::whereUserId($reader->id)->whereChapterId($mark->chapter_id)->firstOrFail();
        $targets = ['history' => $entry->id, 'bookmarks' => $mark->id, 'favorites' => $mark->novel_id];
        $this->actingAs(User::whereUsername('demo_reader2')->firstOrFail());
        foreach ($targets as $shelf => $key) {
            $this->delete("/library/$shelf/$key")->assertRedirect();
        }
        $this->assertNotNull($entry->fresh());
        $this->assertNotNull($mark->fresh());
        $this->assertTrue($reader->favorites()->whereKey($mark->novel_id)->exists());
        $this->actingAs($reader);
        $this->delete('/library/history/'.$entry->id)->assertRedirect();
        $this->assertNull($entry->fresh());
        $this->assertNotNull($mark->fresh());
        $this->delete('/library/bookmarks/'.$mark->id)->assertRedirect();
        $this->assertNull($mark->fresh());
        $this->delete('/library/favorites/'.$mark->novel_id)->assertRedirect();
        $this->assertFalse($reader->favorites()->whereKey($mark->novel_id)->exists());
    }

    public function test_profile_settings_validate_preserve_and_upload(): void
    {
        $user = $this->reader();
        $url = route('profile.settings');
        $this->from($url)->post('/profile/update', ['name' => '', 'social_link' => 'invalid'])->assertSessionHasErrors(['name', 'social_link']);
        $this->from($url)->post('/profile/update', ['name' => 'Имя', 'bio' => 'Мой текст', 'username' => 'changed', 'social_link' => 'https://example.com'])
            ->assertRedirect($url)->assertSessionHasNoErrors();
        $this->assertSame('demo_reader', $user->refresh()->username);
        $this->assertSame('Мой текст', $user->bio_pending);
        $this->assertSame('Имя', $user->name);
        $this->from($url)->post('/profile/update', ['name' => 'Имя', 'bio' => ''])->assertSessionHasNoErrors();
        $this->assertNull($user->refresh()->bio_pending);
        $this->assertSame('https://example.com', $user->social_link);
        config(['filesystems.media' => 'public']);
        $disk = Storage::fake('public');
        $this->from($url)->post('/profile/update', ['avatar' => UploadedFile::fake()->image('photo.png')])->assertSessionHasNoErrors();
        $path = $user->refresh()->avatar;
        $disk->assertExists($path);
        $this->from($url)->post('/profile/update', ['avatar' => UploadedFile::fake()->create('file.txt')])->assertSessionHasErrors('avatar');
        $disk->assertExists($path);
        $this->from($url)->post('/profile/update', ['banner' => UploadedFile::fake()->image('banner.png')])->assertForbidden();
    }

    public function test_continue_skips_unreleased_chapters_but_history_keeps_the_visit(): void
    {
        $this->reader();
        $reader = User::whereUsername('demo_reader2')->firstOrFail();
        $this->actingAs($reader);
        $book = Novel::where('title', 'Последний Переписчик')->firstOrFail();
        $chapters = $book->publishedChapters;
        $chapters[1]->update(['published_at' => now()->addWeek()]);
        $read = route('novel.read', [$book->id, $chapters[0]->id]);
        $next = route('novel.read', [$book->id, $chapters[2]->id]);
        $this->postJson('/progress/save', ['novel_id' => $book->id, 'chapter_id' => $chapters[0]->id, 'percent' => 100])->assertOk();
        $this->get('/library')->assertSee($next)->assertDontSee($read);
        $this->get('/profile')->assertSee($next);
        $this->get('/history')->assertSee($read)->assertDontSee($next);
    }

    public function test_change_password_checks_the_current_password_and_confirmation(): void
    {
        $url = route('profile.password');
        $this->put($url)->assertRedirect(route('login'));
        $reader = $this->reader();
        $passwords = ['current_password' => 'demo12345', 'password' => 'reading-test-123', 'password_confirmation' => 'reading-test-123'];
        $this->put($url, ['current_password' => 'wrong'] + $passwords)->assertSessionHasErrors('current_password');
        $this->put($url, ['password_confirmation' => 'wrong'] + $passwords)->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('demo12345', $reader->refresh()->password));
        $this->put($url, $passwords)->assertSessionHasNoErrors()->assertRedirect(route('profile.settings'));
        $this->assertTrue(Hash::check($passwords['password'], $reader->refresh()->password));
        $this->assertAuthenticatedAs($reader);
    }
}
