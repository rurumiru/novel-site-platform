<?php

namespace Tests\Feature;

use App\Livewire\Author\AuthorDashboard;
use App\Models\User;
use Database\Seeders\DemoArtworkSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin(): void
    {
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::whereUsername('demo_admin')->firstOrFail());
        $bad = [];
        foreach (['/admin', '/admin/novels', '/admin/users', '/admin/roles', '/admin/manage-site', '/admin/comments', '/admin/genres', '/profile', '/author/novel/create', '/author/novel/1/chapter/1/edit'] as $uri) {
            $r = $this->get($uri);
            if (! $r->isSuccessful()) {
                $bad[] = $uri.' '.$r->status().' '.$r->exception?->getMessage();
            }
        }
        $this->assertEmpty($bad);
    }

    public function test_moderator(): void
    {
        $this->seed(DemoSeeder::class);
        $bad = [];
        $this->actingAs(User::whereUsername('demo_mod')->firstOrFail());
        foreach (['/admin/novels/1/edit', '/author/novel/1/edit'] as $uri) {
            $r = $this->get($uri);
            if (! $r->isSuccessful()) {
                $bad[] = $uri.' '.$r->status().' '.$r->exception?->getMessage();
            }
        }
        $this->assertEmpty($bad);
    }

    public function test_author_dashboard_search_and_filters(): void
    {
        $this->seed([DemoSeeder::class, DemoArtworkSeeder::class]);
        $this->actingAs(User::whereUsername('demo_author')->firstOrFail());
        $this->get('/my-novels')->assertOk()->assertSee('Кабинет автора');
        Livewire::test(AuthorDashboard::class)
            ->assertViewHas('novels', fn ($p) => $p->total() === 13 && $p->lastPage() === 2)
            ->call('gotoPage', 2)->assertViewHas('novels', fn ($p) => $p->count() === 3)
            ->set('search', 'Башни')->assertViewHas('novels', fn ($p) => $p->count() === 1 && $p->currentPage() === 1)
            ->set('filter', 'shared')->assertViewHas('novels', fn ($p) => $p->total() === 0);
    }
}
