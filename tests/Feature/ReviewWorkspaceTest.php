<?php

namespace Tests\Feature;

use App\Livewire\BookDiscussion;
use App\Livewire\ReviewsIndex;
use App\Models\Novel;
use App\Models\Review;
use App\Models\User;
use App\Notifications\NewCommentNotification;
use App\Services\ReviewContent;
use Database\Seeders\DemoArtworkSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private User $reader;
    private User $other;
    private Novel $book;
    private array $data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DemoSeeder::class, DemoArtworkSeeder::class]);
        $this->reader = User::whereUsername('demo_reader')->firstOrFail();
        $this->other = User::whereUsername('demo_reader2')->firstOrFail();
        $this->book = Novel::where('cover_image','rurumi/tower.webp')->firstOrFail();
        $this->data = [
            'title'=>'Письмо из архива', 'category'=>'review', 'novel_id'=>$this->book->id,
            'body'=>'<p>Атлас <strong>города</strong></p><details><summary>Развязка</summary>Герой вернулся</details>',
        ];
    }

    private function publication(): Review
    {
        return Review::create($this->data + ['user_id'=>$this->reader->id, 'is_published'=>true]);
    }

    public function test_private_draft_can_be_resumed_published_and_removed_by_owner(): void
    {
        $this->actingAs($this->reader)->get(route('reviews.create',['novel_id'=>$this->book->id]))
            ->assertOk()->assertSee('Предпросмотр')->assertSee('Сохранить черновик');
        $this->post(route('reviews.store'), $this->data + ['intent'=>'draft','is_pinned'=>1])->assertRedirect();
        $post = Review::whereTitle($this->data['title'])->firstOrFail();
        $this->assertFalse($post->is_published);
        $this->assertFalse($post->is_pinned);
        $this->get($post->url)->assertOk()->assertSee('Черновик')->assertDontSee('id="discussion"',false);
        Livewire::test(ReviewsIndex::class)->assertDontSee($post->title)->set('tab','mine')->assertSee($post->title);
        $this->actingAs($this->other)->get($post->url)->assertRedirect('/');
        $this->get(route('reviews.edit',$post))->assertForbidden();
        $this->patch($post->url,$this->data)->assertForbidden();
        $this->delete($post->url)->assertForbidden();
        $this->postJson(route('reviews.recommend',$post))->assertNotFound();
        Livewire::test(ReviewsIndex::class)->set('tab','mine')->assertDontSee($post->title);

        $this->actingAs($this->reader)->get(route('reviews.edit',$post))->assertOk()->assertSee('Развязка');
        $this->patch($post->url,['intent'=>'publish'] + $this->data)->assertRedirect($post->url);
        $this->assertTrue($post->fresh()->is_published);
        $this->actingAs($this->other)->get($post->url)->assertOk()->assertSee('id="discussion"',false)->assertSee('Герой вернулся');
        Livewire::test(ReviewsIndex::class)->set('q','demo_reader')->assertSee($post->title)->assertDontSee('Герой вернулся');
        $this->postJson(route('reviews.recommend',$post))->assertExactJson(['state'=>'on','count'=>1]);
        $this->postJson(route('reviews.recommend',$post))->assertExactJson(['state'=>'off','count'=>0]);
        $post->comments()->create(['content'=>'На полях','user_id'=>$this->other->id]);
        $this->actingAs($this->reader)->delete($post->url)->assertRedirect(route('reviews.index'));
        $this->assertModelMissing($post);
        $this->assertSame(0,$post->comments()->count());
    }

    public function test_public_book_lookup_and_login_return_paths_match_the_selected_book(): void
    {
        $post = $this->publication();
        $this->getJson(route('books.lookup',['q'=>'БАШНИ']))->assertOk()->assertJsonFragment(['title'=>$this->book->title]);
        $this->get(route('login',['reviewDiscussion'=>$post->id]))->assertSessionHas('url.intended',$post->url.'#discussion');
        $this->get(route('login',['writeReview'=>1,'novel_id'=>$this->book->id]))
            ->assertSessionHas('url.intended',route('reviews.create',['novel_id'=>$this->book->id]));
        $this->book->update(['is_published'=>false]);
        $this->getJson(route('books.lookup',['q'=>'Башни']))->assertJsonMissing(['title'=>$this->book->title]);
        $this->get($post->url)->assertRedirect('/');
        $this->actingAs($this->other)->post(route('reviews.store'),$this->data)->assertSessionHasErrors('novel_id');
        $this->actingAs($this->reader)->patch($post->url,$this->data)->assertRedirect($post->url);
        $this->assertSame($this->book->id,$post->fresh()->novel_id);
        $this->assertFalse(Review::forShelf()->whereKey($post->id)->exists());
    }

    public function test_preview_preserves_spoilers_but_snippets_hide_them_and_blank_posts_are_rejected(): void
    {
        $this->actingAs($this->reader)->postJson(route('reviews.preview'), $this->data)
            ->assertOk()->assertJsonPath('html',$this->data['body']);
        $this->assertStringNotContainsString('Герой вернулся',ReviewContent::excerpt($this->data['body']));
        $this->assertSame('Начало … Конец', ReviewContent::excerpt('Начало<details>1<details>2</details>3</details>Конец'));
        $this->post(route('reviews.store'), ['novel_id'=>0] + $this->data)->assertSessionHasErrors('novel_id');
        $this->postJson(route('reviews.preview'), ['body'=>'<p><br></p>'])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->post(route('reviews.store'), ['title'=>' ','body'=>'<p>&nbsp;</p>'] + $this->data)->assertSessionHasErrors(['title']);
        $this->post(route('reviews.store'), ['category'=>'notice','is_pinned'=>1] + $this->data)->assertRedirect();
        $post = Review::whereTitle($this->data['title'])->firstOrFail();
        $this->assertSame('review',$post->category);
        $this->assertFalse($post->is_pinned);
    }

    public function test_illustration_is_saved_to_the_media_disk(): void
    {
        config(['filesystems.media'=>'public']);
        Storage::fake('public');
        $this->actingAs($this->reader)->postJson(route('reviews.image'),['image'=>UploadedFile::fake()->image('page.png', 110, 150)])
            ->assertOk()->assertJsonStructure(['url']);
        $this->assertCount(1, Storage::disk('public')->allFiles('reviews/'.$this->reader->id));
        $this->postJson(route('reviews.image'),['image'=>UploadedFile::fake()->create('book.pdf')])
            ->assertUnprocessable()->assertJsonValidationErrors('image');
    }

    public function test_review_discussions_keep_their_own_replies_counts_and_notifications(): void
    {
        Notification::fake();
        $post = $this->publication();
        $bookNote = $this->book->comments()->create(['content'=>'Реплика о книге','user_id'=>$this->reader->id]);
        $thread = fn () => Livewire::test(BookDiscussion::class, ['reviewId'=>$post->id]);
        $this->actingAs($this->other);
        $thread()->assertViewHas('total',0)->assertDontSee($bookNote->content)
            ->set('draft','Какой атлас?')->call('preview')->assertSee('Какой атлас?')
            ->call('post')->assertHasNoErrors()->assertViewHas('total',1);
        $root = $post->comments()->firstOrFail();
        Notification::assertSentTo($this->reader,NewCommentNotification::class,
            fn ($n) => $n->toDatabase($this->reader)['target_url'] === $post->url.'#discussion');
        $this->actingAs($this->reader);
        $thread()->call('respond',$root->id)->set('draft','Старинный атлас')->call('post')
            ->assertHasNoErrors()->assertViewHas('total',2)->assertSee('Старинный атлас');
        $this->assertEquals(2,$post->fresh()->comments_count);
        $this->assertSame(1,$root->replies()->count());
        $thread()->call('respond',$bookNote->id)->assertHasErrors('entry');
        Livewire::test(BookDiscussion::class,['novel'=>$this->book])->assertDontSee('Какой атлас?');
        $open = $thread();
        $post->update(['is_published'=>false]);
        $open->call('filter','all','latest')->assertStatus(302)->assertHeader('Location',url('/'));
    }
}
