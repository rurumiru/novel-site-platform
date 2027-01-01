<?php

namespace Tests\Feature;

use App\Http\Middleware\MinifyHtml;
use App\Livewire\Catalog;
use App\Models\Novel;
use App\Models\Tag;
use App\Services\ImageOptimizer;
use Database\Seeders\DemoArtworkSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BookDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private function books(): Novel
    {
        $this->seed([DemoSeeder::class, DemoArtworkSeeder::class]);

        return Novel::where('cover_image', 'rurumi/tower.webp')->firstOrFail();
    }

    public function test_private_books_and_drafts_do_not_leak_through_author_profile_or_related_books(): void
    {
        $this->withoutMiddleware(MinifyHtml::class);
        $book = $this->books();
        $other = Novel::whereKeyNot($book->id)->firstOrFail();
        $other->update(['hide_from_guests' => true]);
        $book->chapters()->first()->update(['published_at' => now()->addWeek(), 'title' => 'Future chapter']);
        $book->chapters()->skip(1)->first()->update(['is_published' => false, 'title' => 'Draft chapter']);
        $this->get(route('users.show', $book->user_id))->assertOk()->assertDontSee($other->title)
            ->assertViewHas('stats', fn ($s) => $s->count() === 12 && $s->find($book->id)->published_chapters_count === 2);
        $this->get(route('users.show', [$book->user_id, 'tab' => 'updates']))->assertOk()
            ->assertViewHas('items', fn ($items) => $items->total() === 40 - 2 - $other->publishedChapters()->count())
            ->assertDontSee('Future chapter')->assertDontSee('Draft chapter')->assertDontSee($other->title);
        $this->get(route('novel.show', $book))->assertOk()->assertDontSee($other->title)
            ->assertViewHas('similar', fn ($s) => $s->count() === 4 && ! $s->contains($book));
        $this->get('/users?authors=1&q=demo_author')->assertOk()->assertViewHas('users', fn ($p) => $p->total() === 1);
    }

    public function test_public_topics_route_to_the_filtered_catalog_and_can_be_cleared(): void
    {
        $book = $this->books();
        $tag = Tag::where('name', 'Артефакты')->firstOrFail();
        $hidden = Tag::create(['name' => 'Hidden topic', 'is_visible' => false]);
        $book->tags()->attach($hidden);
        $this->get(route('novel.show', $book))->assertOk()->assertSee('#Артефакты')
            ->assertSee(route('catalog', ['selectedTags' => [$tag->id]]))->assertDontSee('Hidden topic');
        $this->get('/novels?tags='.$tag->id)->assertOk()->assertSee($book->title)->assertDontSee('Сад Стеклянных Звёзд');
        Livewire::test(Catalog::class)->set('selectedTags', [(string) $tag->id])
            ->assertViewHas('novels', fn ($p) => $p->total() === 1)
            ->call('clearFilter', 'selectedTags')->assertViewHas('novels', fn ($p) => $p->total() === 13)
            ->set('search', 'Hidden topic')->assertViewHas('novels', fn ($p) => $p->total() === 0);
    }

    public function test_search_sort_access_and_minimum_work_on_released_chapters_only(): void
    {
        $book = $this->books();
        $book->chapters()->first()->update(['is_locked' => true, 'published_at' => now()->addDay()]);
        $catalog = Livewire::test(Catalog::class)->set('search', 'Хроники demo_author')
            ->set('access', 'open')->assertViewHas('novels', fn ($p) => $p->total() === 1)
            ->set('minimum', '4')->assertViewHas('novels', fn ($p) => $p->total() === 0)
            ->set('minimum', '3')->set('access', 'paid')->assertViewHas('novels', fn ($p) => $p->total() === 0);
        $book->chapters()->first()->update(['published_at' => now()->subMinute()]);
        $catalog->set('minimum', '4')->assertViewHas('novels', fn ($p) => $p->total() === 1)->call('resetFilters');
        foreach (['updated', 'rating', 'popular', 'longest', 'latest'] as $sort) {
            $catalog->set('sort', $sort)->assertViewHas('novels', fn ($p) => $p->total() === 13);
        }
    }

    public function test_image_conversion_resizes_on_the_configured_media_disk(): void
    {
        config(['filesystems.media' => 'public']);
        $media = Storage::fake('public');
        $file = UploadedFile::fake()->image('cover.png', 200, 300);
        $media->put('covers/test.png', file_get_contents($file->getRealPath()));
        $this->assertSame('covers/test.webp', ImageOptimizer::optimize('covers/test.png', 100));
        $media->assertMissing('covers/test.png');
        $info = getimagesizefromstring($media->get('covers/test.webp'));
        $this->assertSame([100, 150, IMAGETYPE_WEBP],array_slice($info,0,3));
    }
}
