<?php

namespace Tests\Feature;

use App\Filament\Widgets\StatsOverview;
use App\Livewire\ReviewsIndex;
use App\Models\Novel;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DemoArtworkSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    private function seedBooks(): Novel
    {
        $this->seed([DemoSeeder::class, DemoArtworkSeeder::class]);

        return Novel::where('cover_image', 'rurumi/tower.webp')->firstOrFail();
    }

    public function test_top_matches_ranking_and_hides_books_with_no_released_chapters(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\MinifyHtml::class);
        $tower = $this->seedBooks();
        $tower->update(['views' => 999999]);
        $this->get('/')->assertOk()->assertViewHas('discovery', fn ($d) => $d['top'][0] === $tower->id);
        $this->get('/rankings')->assertOk()->assertViewHas('novels', fn ($rows) => $rows->first()->id === $tower->id);
        $tower->chapters()->update(['published_at' => now()->addDay()]);
        foreach (['/rankings', '/rankings?sort=rating', '/rankings?sort=views&period=week', '/rankings?sort=subs'] as $url) {
            $this->get($url)->assertOk()->assertDontSee($tower->title);
        }
        $this->get('/')->assertViewHas('discovery', fn ($d) => ! isset($d['books'][$tower->id]));
    }

    public function test_chapter_filters_and_catalog_ignore_cyrillic_case(): void
    {
        $tower = $this->seedBooks();
        $tower->chapters()->first()->update(['is_locked' => true, 'title' => 'Зимняя ночь']);
        $this->get('/updates?q='.urlencode('зИмНЯЯ'))->assertOk()->assertSee('Зимняя ночь');
        $this->get('/updates?free=1&q='.urlencode('баШнИ'))->assertOk()->assertDontSee('Зимняя ночь')->assertSee($tower->title);
        $this->get('/novels?search='.urlencode('хроники башни'))->assertOk()->assertSee($tower->title)->assertDontSee('Последний Переписчик');
        $this->get('/users?q='.urlencode('деМО чИтАТЕлЬ'))->assertOk()->assertSee('Демо Читатель');
    }

    public function test_review_shelf_filters_by_book_search_and_publication(): void
    {
        $this->seedBooks();
        $review = Review::where('title', 'За что я полюбил этот странный порт')->firstOrFail();
        $other = 'Всё начинается с одного пропавшего слова';
        Livewire::test(ReviewsIndex::class)->assertSee($other)->set('novel', $review->novel_id)
            ->assertSee($review->title)->assertDontSee($other)->call('clearBook')->assertSee($other)
            ->set('q', 'кИт у крАя')->assertSee($review->title)->assertDontSee($other);
        $review->novel->update(['hide_from_guests' => true]);
        foreach (['/reviews', '/blog', '/'] as $url) {
            $this->get($url)->assertOk()->assertDontSee($review->title);
        }
    }

    public function test_dashboard_period_switch_changes_the_window(): void
    {
        $this->seedBooks();
        $this->actingAs(User::whereUsername('demo_admin')->firstOrFail());
        Livewire::test(StatsOverview::class)
            ->assertViewHas('daily', fn ($d) => count($d) === 7)
            ->set('period', 30)->assertViewHas('daily', fn ($d) => count($d) === 30)
            ->set('period', 90)->assertViewHas('daily', fn ($d) => count($d) === 90);
    }

    public function test_chapter_groups_match_download_options_and_hide_unreleased_content(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\MinifyHtml::class);
        $book = $this->seedBooks();
        $book->chapters()->first()->update(['volume_id' => null, 'title' => 'Пролог без тома']);
        $book->chapters()->reorder('sort_order', 'desc')->first()->update(['published_at' => now()->addDay(), 'title' => 'До завтра скрыто']);
        $this->get(route('novel.show', $book))->assertOk()
            ->assertViewHas('chapterGroups', fn ($groups) => $groups->count() === 2 && $groups->first()['items']->count() === 2)
            ->assertSeeInOrder(['Лучшие обзоры', 'Список глав', 'Пролог без тома', 'Выбрать тома', 'Главы без тома'])
            ->assertDontSee('До завтра скрыто');
        $book->chapters()->update(['volume_id' => null]);
        $this->get(route('novel.show', $book))->assertOk()->assertSee('Пролог без тома')->assertDontSee('Выбрать тома');
        $book->chapters()->update(['is_published' => false]);
        $this->get(route('novel.show', $book))->assertOk()->assertSee('Ещё нет опубликованных глав')->assertDontSee('Скачать книгу');
    }

    public function test_featured_books_links_and_reader_actions(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\MinifyHtml::class);
        $book = $this->seedBooks();
        $this->get('/')->assertOk()->assertSee('Книги недели')->assertSee('Сейчас выходят')
            ->assertViewHas('discovery', fn ($d) => count(array_unique($d['slides'])) === 5 && ! array_intersect(array_slice($d['shelves'][0]['ids'], 0, 7), $d['slides']));
        $this->actingAs(User::whereUsername('demo_reader')->firstOrFail());
        $this->get(route('reviews.create', ['novel_id' => $book->id]))->assertOk()
            ->assertViewHas('review', fn ($r) => $r->novel_id === $book->id);
        $initial = $book->favorites()->count();
        Livewire::test(\App\Livewire\FavoriteButton::class, ['novel' => $book])
            ->call('toggle')->assertDispatched('favorite-count')
            ->call('toggle')->assertDispatched('favorite-count', number: $initial, novel: $book->id);
    }
}
