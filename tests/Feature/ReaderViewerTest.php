<?php

namespace Tests\Feature;

use App\Http\Middleware\MinifyHtml;
use App\Livewire\ChapterLike;
use App\Livewire\FavoriteButton;
use App\Models\BetaReader;
use App\Models\ChapterBookmark;
use App\Models\Novel;
use App\Models\User;
use App\Notifications\ChapterErrorReported;
use Database\Seeders\DemoArtworkSeeder;
use Database\Seeders\DemoReaderChapterSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class ReaderViewerTest extends TestCase
{
    use RefreshDatabase;

    private Novel $book;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(MinifyHtml::class);
        $this->seed([DemoSeeder::class, DemoArtworkSeeder::class]);
        $this->book = Novel::where('cover_image', 'rurumi/tower.webp')->firstOrFail();
    }

    private function reader(): User
    {
        $user = User::whereUsername('demo_reader2')->firstOrFail();
        $this->actingAs($user);

        return $user;
    }

    public function test_navigation_uses_the_same_chapters_for_index_and_arrows(): void
    {
        [$first, $future, $third, $fourth] = $this->book->publishedChapters;
        $future->update(['title' => 'Следующая неделя', 'published_at' => now()->addWeek()]);
        $third->update(['sort_order' => $first->sort_order]);
        $fourth->update(['volume_id' => null]);
        $this->get(route('novel.read', [$this->book, $first]))->assertOk()
            ->assertDontSee('Следующая неделя')->assertSee(route('novel.read', [$this->book, $third]))
            ->assertViewHas('contents', fn ($list) => $list->modelKeys() === [$first->id, $third->id, $fourth->id])
            ->assertSee('Оглавление')->assertSee('Настройки чтения')->assertSee('На карте не было башни');
        $this->get(route('novel.read', [$this->book, $future]))->assertRedirect('/');
        $this->getJson(route('novel.read', [$this->book, $future]))->assertNotFound();
        $this->get(route('novel.read', [$this->book, $third]))->assertOk()->assertViewHas('index', 1);
        $reader = $this->reader();
        BetaReader::create(['novel_id' => $this->book->id, 'user_id' => $reader->id, 'invited_by' => $this->book->user_id]);
        $this->get(route('novel.read', [$this->book, $future]))->assertOk()->assertSee('Предпросмотр')
            ->assertSee('title="Заметка автору"', false)->assertDontSee('Комментарии к главе');
        $this->postJson(route('api.chapter.beta-note', $future), ['content' => 'Уточнить имя'])->assertOk();
    }

    public function test_reader_sign_in_returns_to_the_same_chapter_and_position(): void
    {
        $chapter = $this->book->publishedChapters->first();
        $this->get(route('login', ['reader' => $chapter->id, 'at' => 46.5]))->assertOk()
            ->assertSessionHas('url.intended', route('novel.read', [$this->book, $chapter]).'#read=46.5');
    }

    public function test_history_and_explicit_bookmark_are_independent(): void
    {
        $reader = $this->reader();
        [$first, $second] = $this->book->publishedChapters;
        $url = route('novel.read', [$this->book, $first]);
        $api = route('api.chapter.bookmark.toggle', $first);
        $this->get($url)->assertOk()->assertViewHas('initialPercent', 0);
        $this->postJson($api, ['percent' => 135])->assertUnprocessable();
        $this->postJson($api, ['percent' => 32])->assertOk()->assertJson(['bookmarked' => true]);
        $this->postJson('/progress/save', ['novel_id' => $this->book->id, 'chapter_id' => $first->id, 'percent' => 65])->assertOk();
        $this->get($url)->assertOk()->assertViewHas('initialPercent', 65);
        $this->get($url.'?bookmark=1')->assertOk()->assertViewHas('initialPercent', 32);
        $this->get(route('novel.read', [$this->book, $second]))->assertOk()
            ->assertViewHas('recent', fn ($recent) => $recent->pluck('chapter_id')->contains($first->id))
            ->assertViewHas('progress', fn ($progress) => (int) $progress->get($first->id) === 65);
        $this->postJson($api)->assertOk()->assertJson(['bookmarked' => false]);
        $this->assertFalse(ChapterBookmark::whereUserId($reader->id)->whereChapterId($first->id)->exists());
    }

    public function test_replies_and_likes_are_visible_on_reopening_the_same_chapter(): void
    {
        [$first, $second] = $this->book->publishedChapters;
        $url = route('api.chapter.comments', $first);
        $this->postJson($url, ['content' => 'Привет'])->assertUnauthorized();
        $this->reader();
        $id = $this->postJson($url, ['content' => 'Текст'])->assertCreated()->json('comment.id');
        $this->postJson(route('api.chapter.comments', $second), ['content' => 'Ещё', 'parent_id' => $id])->assertUnprocessable();
        $answer = $this->postJson($url, ['content' => 'Ответ', 'parent_id' => $id])->assertCreated()->json('comment.id');
        $this->postJson(route('api.comments.like', $answer))->assertOk()->assertJson(['is_liked' => true]);
        $this->getJson($url)->assertOk()->assertJsonPath('count', 2)
            ->assertJsonPath('comments.0.replies.0.content', 'Ответ')
            ->assertJsonPath('comments.0.replies.0.likes_count', 1)
            ->assertJsonPath('comments.0.replies.0.is_liked', true);
    }

    public function test_favorite_and_chapter_vote_are_separate_actions(): void
    {
        $reader = $this->reader();
        $chapter = $this->book->publishedChapters->first();
        Livewire::test(FavoriteButton::class, ['novel' => $this->book, 'inReader' => true])
            ->assertSee('Добавить книгу в избранное')->call('toggle')->assertSet('isFavorited', true);
        $this->assertFalse($chapter->likes()->whereKey($reader->id)->exists());
        Livewire::test(ChapterLike::class, ['chapter' => $chapter])
            ->call('toggle')->assertSet('isLiked', true)
            ->call('toggle')->assertSet('isLiked', false);
        $this->assertTrue($reader->favorites()->whereKey($this->book->id)->exists());
    }

    public function test_reader_feedback_uses_the_chapter_and_demo_update_preserves_edits(): void
    {
        Notification::fake();
        $this->reader();
        $chapter = $this->book->publishedChapters->first();
        $this->postJson(route('api.chapter.error', $chapter), ['selected_text' => 'Текст', 'suggestion' => 'Вариант'])->assertOk();
        $this->postJson(route('api.chapter.complaint', $chapter), ['reason' => 'Спам'])->assertOk();
        Notification::assertSentTo($this->book->publisher, ChapterErrorReported::class,
            fn ($notice) => $notice->error->selected_text === '[жалоба] Спам');
        $this->postJson(route('api.chapter.beta-note', $chapter), ['content' => 'Заметка'])->assertForbidden();
        $chapter->update(['content' => '<p>Моя правка</p>']);
        $this->seed(DemoReaderChapterSeeder::class);
        $this->assertSame('<p>Моя правка</p>', $chapter->refresh()->content);
    }
}
