<?php

namespace Tests\Feature;

use App\Forum\Models\Post;
use App\Forum\Models\Report;
use App\Forum\Models\Section;
use App\Forum\Models\Thread;
use App\Models\Novel;
use App\Models\User;
use Database\Seeders\DemoForumSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ForumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ForumWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private User $reader;
    private User $author;
    private User $mod;
    private array $data = ['title'=>'Теория о карте', 'body'=>'<p>Тайна <strong>города</strong></p>', 'format'=>'html', '_tags'=>'#Карты, город, карты'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DemoSeeder::class, ForumSeeder::class]);
        $this->reader = User::whereUsername('demo_reader')->firstOrFail();
        $this->author = User::whereUsername('demo_author')->firstOrFail();
        $this->mod = User::whereUsername('demo_mod')->firstOrFail();
    }

    private function topic(array $extra = []): Thread
    {
        $this->actingAs($this->author)->post('/forum/s/general/threads', $extra + $this->data)
            ->assertSessionHasNoErrors()->assertRedirect();
        return Thread::latest('id')->firstOrFail();
    }

    public function test_editor_uses_public_books_and_keeps_mirror_and_tags_in_sync(): void
    {
        $book = Novel::whereHas('publishedChapters')->firstOrFail();
        $chapter = $book->publishedChapters()->first();
        $this->get('/forum/s/general/threads/create')->assertRedirect(route('login'));
        $this->actingAs($this->author)->get('/forum/s/general/threads/create')->assertOk()->assertSee('Новая тема');
        $this->get('/forum/chapters?novel_id='.$book->id)->assertOk()->assertJsonFragment(['id'=>$chapter->id]);
        $this->post('/forum/s/general/threads',['body'=>'<p> </p>']+$this->data)->assertSessionHasErrors('body');
        $this->post('/forum/s/general/threads',['novel_id'=>999999,'chapter_id'=>$chapter->id]+$this->data)->assertSessionHasErrors('chapter_id');
        $this->post('/forum/s/general/threads',['_tags'=>'1,2,3,4,5,6,7,8,9']+$this->data)->assertSessionHasErrors('tags');
        $topic = $this->topic(['novel_id'=>$book->id,'chapter_id'=>$chapter->id]);
        $this->assertCount(2, $topic->tags);
        $this->assertSame(0, $topic->reply_count);
        $this->get($topic->url())->assertOk()->assertSee('<strong>города</strong>',false)->assertSee(route('novel.read',[$book->id,$chapter->id]));
        $this->get($topic->url().'/edit')->assertOk();
        $this->put($topic->url(), ['title'=>'Новая теория','body'=>'Уточнённая **карта**','_tags'=>'','novel_id'=>null])->assertRedirect($topic->url());
        $topic->refresh();
        $this->assertNull($topic->chapter_id);
        $this->assertCount(0, $topic->tags);
        $this->assertStringContainsString('<strong>карта</strong>', $topic->body_html);
        $this->assertSame($topic->body_html, $topic->posts()->first()->body_html);
        $this->get('/forum?tab=mine&q=ТЕОРИЯ')->assertOk()->assertSee('Новая теория');
        $this->actingAs($this->reader)->get($topic->url().'/edit')->assertForbidden();
        $this->post('/forum/s/authors/threads',$this->data)->assertForbidden();
        $this->actingAs($this->author)->delete($topic->url())->assertRedirect();
        $this->assertSoftDeleted($topic);
    }

    public function test_visibility_search_subscriptions_and_moderation_use_same_access_rules(): void
    {
        $topic = $this->topic(['visibility'=>'private_roles','allowed_roles'=>['author']]);
        $this->actingAs($this->reader)->get('/forum')->assertOk()->assertDontSee($topic->title);
        $this->get('/')->assertDontSee($topic->title);
        $this->get($topic->url())->assertForbidden();
        $this->postJson(route('forum.threads.report',$topic->slug),['reason'=>'spam'])->assertForbidden();
        $this->actingAs($this->author)->put($topic->url(),['visibility'=>'private_users','members'=>'@demo_reader']+$this->data)->assertRedirect();
        $this->actingAs($this->reader)->get('/forum?tag='.urlencode('Карты'))->assertSee($topic->title);
        $this->postJson($topic->url().'/subscribe')->assertJson(['subscribed'=>true]);
        $this->get('/forum?tab=following')->assertSee($topic->title);
        $this->postJson($topic->url().'/subscribe')->assertJson(['subscribed'=>false]);
        $this->post($topic->url().'/pin')->assertForbidden();
        $this->actingAs($this->mod)->post($topic->url().'/pin')->assertRedirect();
        $this->post($topic->url().'/lock')->assertRedirect();
        $this->assertTrue($topic->fresh()->is_pinned);
        $this->actingAs($this->reader)->postJson($topic->url().'/posts',['body'=>'Закрыто'])->assertForbidden();
        Section::whereSlug('general')->update(['is_active'=>false]);
        $this->get('/forum')->assertDontSee($topic->title);
        $this->get($topic->url())->assertForbidden();
        $this->actingAs($this->mod)->get($topic->url())->assertOk();
    }

    public function test_replies_edit_reactions_reports_notifications_and_deletion(): void
    {
        $topic = $this->topic();
        $url = $topic->url().'/posts';
        $this->actingAs($this->reader)->postJson($url,['body'=>' '])->assertJsonValidationErrors('body');
        $this->postJson('/forum/reply-preview',['body'=>'**Привет**'])->assertOk()->assertSee('<strong>',false);
        $this->postJson($url,['body'=>'Тайная развязка','spoiler'=>true])->assertOk();
        $reply = Post::where('is_first',false)->firstOrFail();
        $this->assertStringContainsString('<details>', $reply->body_html);
        $note = $this->author->notifications()->firstOrFail()->data;
        $this->assertSame($reply->url(), $note['target_url']);
        $this->assertStringNotContainsString('Тайная развязка', $note['preview']);
        $this->putJson('/forum/posts/'.$reply->id,['body'=>'Изменённый текст'])->assertOk();
        $this->actingAs($this->author)->postJson($url,['body'=>'Ещё один ответ','parent_id'=>$reply->id])->assertOk();
        $child = Post::latest('id')->first();
        $this->get($child->url())->assertOk()->assertSee('Ещё один ответ')->assertSee('Изменённый текст');
        $this->assertSame(2,$topic->fresh()->reply_count);
        $this->delete($topic->url())->assertForbidden();
        $this->postJson('/forum/posts/'.$reply->id.'/react',['emoji'=>'like'])->assertJson(['total'=>1]);
        $this->postJson('/forum/posts/'.$reply->id.'/react',['emoji'=>'like'])->assertJson(['total'=>0]);
        $this->postJson('/forum/posts/'.$reply->id.'/report',['reason'=>'offtopic'])->assertOk();
        $this->postJson('/forum/posts/'.$reply->id.'/report',['reason'=>'other'])->assertOk();
        $this->assertSame(1,Report::count());
        $this->actingAs($this->mod)->get('/forum/moderation/reports')->assertOk()->assertSee('Не по теме');
        $this->post('/forum/moderation/reports/'.Report::first()->id,['status'=>'accepted'])->assertRedirect();
        $this->delete('/forum/posts/'.$topic->posts()->first()->id)->assertForbidden();
        $this->actingAs($this->reader)->delete('/forum/posts/'.$reply->id)->assertRedirect();
        $this->assertNull($child->fresh()->parent_id);
        $this->assertSame(1,$topic->fresh()->reply_count);
        $this->get($topic->url())->assertSee('Ещё один ответ')->assertDontSee('Изменённый текст');
    }

    public function test_reply_link_finds_parent_on_second_page_and_respects_edit_window(): void
    {
        $topic = $this->topic();
        $this->withoutMiddleware(\App\Http\Middleware\MinifyHtml::class);
        $other = $this->topic(['title'=>'Отдельная тема']);
        foreach (range(1,16) as $n) $root = $topic->posts()->create(['user_id'=>$this->reader->id,'body'=>'Ответ '.$n,'body_html'=>'Ответ '.$n]);
        $this->postJson($other->url().'/posts',['parent_id'=>$root->id,'body'=>'Ответ'])->assertJsonValidationErrors('parent_id');
        $this->postJson($topic->url().'/posts',['parent_id'=>$root->id,'body'=>'На второй странице'])->assertOk();
        $child = Post::latest('id')->first();
        $this->get($child->url())->assertOk()->assertSee('На второй странице')->assertViewHas('posts',fn ($rows) => $rows->currentPage() === 2);
        $this->travel(31)->minutes();
        $this->putJson('/forum/posts/'.$child->id,['body'=>'Поздно'])->assertForbidden();
        $this->travel(31)->minutes();
        $this->get($topic->url().'/edit')->assertForbidden();
    }

    public function test_demo_is_repeatable_and_forum_feed_is_available(): void
    {
        $this->seed(DemoForumSeeder::class);
        $this->seed(DemoForumSeeder::class);
        $this->assertSame(16, Thread::count());
        $this->get('/forum/api/feed')->assertOk()->assertJsonStructure(['new_novels','top_novels','latest_chapters']);
        $this->get('/forum')->assertOk()->assertSee('Как обсуждать книги');
        $this->get('/forum/s/novel-talk')->assertOk()->assertSee('Почему на карте');
        $this->get('/forum/s/novel-talk/t/tower-map')->assertOk()->assertSee('Автор темы');
        $this->get('/')->assertOk()->assertSee('На форуме')->assertSee('Почему на карте');
        $this->actingAs($this->reader)->get('/forum/moderation/reports')->assertForbidden();
        Storage::fake(config('filesystems.media'));
        $this->post('/forum/image',['image'=>UploadedFile::fake()->image('demo.png',32,32)])->assertOk()->assertJsonStructure(['url']);
    }
}
