<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_author_statistics_and_portable_forum_artwork(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(\Database\Seeders\DemoDiscussionSeeder::class);
        $this->seed(\Database\Seeders\DemoForumSeeder::class);
        $author = User::where('username', 'demo_author')->firstOrFail();
        $this->actingAs($author)->get('/author/stats')->assertOk();
        $this->get('/author/novel/1/stats')->assertOk();
        $this->get('/forum/s/novel-talk/t/tower-map')->assertOk()
            ->assertSee('src="/rurumi/guide.webp"', false);
    }

    public function test_catalog_and_reader_render_real_content(): void
    {
        $this->seed(DemoSeeder::class);
        $this->get('/novels')->assertOk()->assertSee('Хроники Безмолвной Башни');
        $this->get('/novel/1')->assertOk()->assertSee('Хроники Безмолвной Башни');
        $this->get('/novel/1/chapter/1')->assertOk()->assertSee('Глава 1');
    }

    public function test_paid_placement_respects_guest_visibility(): void
    {
        $this->seed(DemoSeeder::class);
        $package = \Illuminate\Support\Facades\DB::table('novel_promotion_packages')->insertGetId([
            'name' => 'Test', 'type' => 'catalog_top', 'duration_days' => 1, 'price_coins' => 1,
        ]);
        \App\Models\NovelPromotion::create([
            'novel_id' => 1, 'user_id' => 1, 'package_id' => $package, 'type' => 'catalog_top',
            'starts_at' => now()->subMinute(), 'ends_at' => now()->addDay(), 'amount_paid' => 1,
        ]);
        \Livewire\Livewire::test(\App\Livewire\Catalog::class)
            ->assertViewHas('promotedNovels', fn ($books) => $books->contains('id', 1));
        \App\Models\Novel::whereKey(1)->update(['hide_from_guests' => true]);
        \Livewire\Livewire::test(\App\Livewire\Catalog::class)
            ->assertViewHas('promotedNovels', fn ($books) => $books->isEmpty());
    }

    public function test_demo_art_and_genre_filters(): void
    {
        $this->seed(\Database\Seeders\GenreSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->seed(\Database\Seeders\DemoArtworkSeeder::class);
        $books = \App\Models\Novel::where('is_demo', true)->get();
        $this->assertCount(13, $books);
        $this->assertSame(24, \App\Models\Chapter::whereHas('novel', fn($q) => $q->where('slug','like','rurumi-short-%'))->count());
        $this->get('/')->assertOk()->assertSee('finished-books')->assertSee('Белый кит у края карты');
        foreach ($books as $book) {
            $this->assertFileExists(public_path($book->cover_image));
        }
        $genre = \App\Models\Genre::where('name', 'Мистика')->firstOrFail();
        $this->get('/novels?genre='.$genre->id)->assertOk()
            ->assertSee('Последний Переписчик')->assertDontSee('Клятва багряного клёна');
        $this->get('/')->assertOk()->assertSee('github.com/rurumiru/novel-site-platform');
        $this->get('/novel/1')->assertOk()->assertSee('Другие книги автора')->assertSee('Список глав');
        $this->get('/novel/1/chapter/1')->assertOk()->assertSee('Настройки чтения')
            ->assertSee('ru-reader-foot')->assertSee('/novel/1/chapter/2');
    }

    public function test_panel_requires_a_role_even_for_local_admin_email(): void
    {
        $this->seed(DemoSeeder::class);
        $panel = Filament::getPanel('admin');
        $reader = User::where('username', 'demo_reader')->firstOrFail();
        $reader->email = 'admin@localhost';
        $this->assertFalse($reader->canAccessPanel($panel));
        $this->post('/login', ['login' => 'demo_admin', 'password' => config('demo.admin_password')])
            ->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->canAccessPanel($panel));
    }

    public function test_chapter_feed_keeps_multiple_chapters_and_hides_private_books(): void
    {
        $this->seed(DemoSeeder::class);
        $this->get('/')->assertOk()->assertSee('/novel/1/chapter/1')->assertSee('/novel/1/chapter/2');
        \App\Models\Novel::whereKey(1)->update(['hide_from_guests'=>true]);
        $this->get('/updates')->assertOk()->assertDontSee('/novel/1/chapter/1')->assertSee('feed-read');
    }

    public function test_novel_form_validation_and_creation(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::whereUsername('demo_reader')->firstOrFail();
        $this->actingAs($user);
        \Livewire\Livewire::test(\App\Livewire\Author\NovelEditor::class)
            ->set('title','  ')->set('price',-1)->set('release_year',100)->set('genres',[999999])
            ->set('original_source','ftp://example.com')->call('save')
            ->assertHasErrors(['title','price','release_year','genres.0','original_source','description']);
        \Livewire\Livewire::test(\App\Livewire\Author\NovelEditor::class)
            ->set('title','Тестовая книга')->set('description','Тестовое описание книги')
            ->call('save')->assertHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('novels',['title'=>'Тестовая книга','user_id'=>$user->id,'is_published'=>false]);
    }

    public function test_moderator_preserves_owner(): void
    {
        $this->seed(DemoSeeder::class);
        $book = \App\Models\Novel::findOrFail(1);
        $this->actingAs(User::whereUsername('demo_mod')->firstOrFail());
        \Livewire\Livewire::test(\App\Livewire\Author\NovelEditor::class,['id'=>1])
            ->set('title','Другое название')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('novels',['id'=>1,'user_id'=>$book->user_id,'title'=>'Другое название']);
    }

    public function test_novel_upload_and_genres_survive_edit(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(\Database\Seeders\GenreSeeder::class);
        config(['filesystems.media' => 'public']);
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actingAs(User::whereUsername('demo_author')->firstOrFail());
        $genre = \App\Models\Genre::firstOrFail();
        $cover = \Illuminate\Http\UploadedFile::fake()->createWithContent('art.webp', file_get_contents(public_path('rurumi/tower.webp')));
        \Livewire\Livewire::test(\App\Livewire\Author\NovelEditor::class)
            ->set('title','Тест с обложкой')->set('description','Аннотация с обложкой')
            ->set('genres',[$genre->id])->set('cover_image',$cover)->call('save')->assertHasNoErrors();
        $book = \App\Models\Novel::whereTitle('Тест с обложкой')->firstOrFail();
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($book->cover_image);
        \Livewire\Livewire::test(\App\Livewire\Author\NovelEditor::class,['id'=>$book->id])
            ->assertSet('genres',[$genre->id])->set('price','12.50')->call('save')->assertHasNoErrors();
        $this->assertSame($book->cover_image,$book->fresh()->cover_image);
        $this->assertTrue($book->genres()->whereKey($genre->id)->exists());
    }
}
