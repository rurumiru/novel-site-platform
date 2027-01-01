<?php

namespace Tests\Feature;

use App\Livewire\BlogIndex;
use App\Livewire\BlogShow;
use App\Livewire\BookDiscussion;
use App\Models\Post;
use App\Models\User;
use App\Notifications\NewCommentNotification;
use Database\Seeders\DemoBlogSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BlogWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;
    private User $reader;
    private array $data = [
        'title'=>'Первая беседа', 'category'=>'interview','intent'=>'publish',
        'body'=>'<p>О <strong>картах</strong></p><details><summary>Концовка</summary>Закрытый финал</details>',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        $this->editor = User::whereUsername('demo_mod')->firstOrFail();
        $this->reader = User::whereUsername('demo_reader')->firstOrFail();
    }

    private function article(string $title = 'Как нарисовать карту'): Post
    {
        return Post::create(['title'=>$title, 'user_id'=>$this->editor->id, 'content'=>"## Первая глава\n\nСтарая **башня**", 'is_published'=>true]);
    }

    public function test_editorial_drafts_are_private_and_can_be_published_updated_and_withdrawn(): void
    {
        $this->get(route('blog.create'))->assertRedirect(route('login'));
        $this->actingAs($this->editor)->get(route('blog.create'))->assertOk()->assertSee('Выбрать обложку');
        $this->post(route('blog.store'),['intent'=>'draft']+$this->data)->assertRedirect();
        $post = Post::whereTitle('Первая беседа')->firstOrFail();
        $this->get($post->url)->assertOk()->assertSee('Черновик')->assertDontSee('id="discussion"',false);
        Livewire::test(BlogIndex::class)->set('tab','drafts')->assertSee($post->title);

        $this->actingAs($this->reader)->get($post->url)->assertRedirect('/');
        $this->get(route('blog.edit',$post->slug))->assertForbidden();
        $this->patch($post->url,$this->data)->assertForbidden();
        $this->delete($post->url)->assertForbidden();
        $this->post(route('blog.store'),$this->data)->assertForbidden();
        $this->postJson(route('blog.image'))->assertForbidden();
        Livewire::test(BlogIndex::class)->set('tab','drafts')->assertDontSee($post->title);

        $this->actingAs($this->editor)->get(route('blog.edit',$post->slug))->assertOk()->assertSee('Первая беседа');
        $this->patch($post->url,['title'=>'Вторая беседа','is_pinned'=>'1']+$this->data)->assertRedirect($post->url);
        $post->refresh();
        $this->assertTrue($post->is_pinned);
        $this->assertNotNull($post->published_at);
        $this->actingAs($this->reader)->get($post->url)->assertOk()->assertSee('Вторая беседа')->assertSee('Закрытый финал');
        $this->get($post->url)->assertOk();
        $this->assertSame(1,$post->fresh()->views);
        Livewire::test(BlogIndex::class)->set('tab','interview')->set('q','ВТоРАЯ')->assertViewHas('posts',fn ($rows) => $rows->total() === 1)
            ->assertDontSee('Закрытый финал')->set('q','demo_mod')->assertViewHas('posts',fn ($rows) => $rows->total() === 1)
            ->set('tab','guide')->assertViewHas('posts',fn ($rows) => $rows->total() === 0)->assertSee('Ничего не найдено');
        $this->actingAs($this->editor)->patch($post->url,['intent'=>'draft']+$this->data)->assertRedirect($post->url);
        $this->assertFalse($post->fresh()->is_pinned);
        $this->assertFalse($post->fresh()->is_published);
    }

    public function test_cover_images_preview_validation_and_legacy_markdown(): void
    {
        config(['filesystems.media'=>'public']);
        Storage::fake('public');
        $post = $this->article();
        $this->get($post->url)->assertSee('<strong>башня</strong>',false);
        $this->actingAs($this->editor)->postJson(route('blog.preview'),$this->data)->assertOk()->assertJsonPath('html',$this->data['body']);
        $this->post(route('blog.store'),['body'=>'<p><br></p>']+$this->data)->assertSessionHasErrors('body');
        $this->post(route('blog.store'),['category'=>'none','title'=>' '] + $this->data)->assertSessionHasErrors(['category','title']);
        $this->post(route('blog.store'),['cover'=>UploadedFile::fake()->create('file.pdf')] + $this->data)->assertSessionHasErrors('cover');
        $this->postJson(route('blog.image'),['image'=>UploadedFile::fake()->image('photo.png')])->assertOk()->assertJsonStructure(['url']);
        $this->patch($post->url,['cover'=>UploadedFile::fake()->image('page.png',520,270),'body_unchanged'=>1]+$this->data)
            ->assertRedirect($post->url);
        $this->assertSame($post->content,$post->fresh()->content);
        Storage::disk('public')->assertExists($post->fresh()->image);
        $this->patch($post->url,['remove_cover'=>'1']+$this->data)->assertRedirect($post->url);
        $this->assertNull($post->fresh()->image);
        $this->assertSame('html',$post->fresh()->content_format);
    }

    public function test_recommendations_and_comments_are_scoped_to_a_published_post(): void
    {
        Notification::fake();
        $post = $this->article();
        $elsewhere = $this->article('Другая запись')->comments()->create(['user_id'=>$this->editor->id,'content'=>'Из другого блога']);
        $this->get(route('login',['postDiscussion'=>$post->id]))->assertSessionHas('url.intended',$post->url.'#discussion');
        $this->actingAs($this->reader);
        $view = Livewire::test(BlogShow::class,['slug'=>$post->slug]);
        $view->call('recommend')->assertSee('Вы рекомендуете');
        $this->assertSame(1,$post->recommendations()->count());
        $view->call('recommend')->assertDontSee('Вы рекомендуете');
        $this->assertSame(0,$post->recommendations()->count());
        $thread = fn () => Livewire::test(BookDiscussion::class,['postId'=>$post->id]);
        $thread()->assertViewHas('total',0)->assertDontSee($elsewhere->content)
            ->set('draft','Что с картой?')->call('preview')->assertSee('Что с картой?')
            ->call('post')->assertHasNoErrors()->assertViewHas('total',1);
        $root = $post->comments()->firstOrFail();
        Notification::assertSentTo($this->editor,NewCommentNotification::class,
            fn ($n) => $n->toDatabase($this->editor)['target_url'] === $post->url.'#discussion');
        $thread()->call('respond',$elsewhere->id)->assertHasErrors('entry');
        $this->actingAs($this->editor);
        $thread()->call('respond',$root->id)->set('draft','Карта готова')->call('post')
            ->assertViewHas('total',2)->assertSee('Автор записи')->assertSee('Карта готова');
        $open = $thread();
        $post->update(['is_published'=>false]);
        $open->call('filter','all','latest')->assertStatus(302)->assertHeader('Location',url('/'));
        $this->delete($post->url)->assertRedirect(route('blog.index'));
        $this->assertModelMissing($root);
        $this->assertModelExists($elsewhere);
    }

    public function test_recruitment_applications_survive_unpublishing_and_block_deletion(): void
    {
        $this->actingAs($this->editor)->post(route('blog.store'),['category'=>'recruitment']+$this->data)->assertRedirect();
        $job = Post::published()->inCategory('recruitment')->firstOrFail();
        $this->get($job->url)->assertSee('Откликнуться на вакансию');
        $this->get(route('recruitment.index'))->assertSee($job->title);
        $application = $job->recruitmentApplications()->create(['name'=>'Алексей','email'=>'demo@example.test']);
        $this->delete($job->url)->assertSessionHas('error');
        $this->patch($job->url,['intent'=>'draft','category'=>'recruitment']+$this->data)->assertRedirect($job->url);
        $this->get(route('recruitment.index'))->assertDontSee($job->title);
        $this->assertModelExists($application);
    }

    public function test_admin_post_list_and_existing_editor_links_still_work(): void
    {
        $post = $this->article();
        $this->actingAs($this->editor)->get('/admin/posts')->assertOk()->assertSee('Новая запись')->assertSee(route('blog.create'),false);
        $this->get('/admin/posts/create')->assertOk();
        $this->get('/admin/posts/'.$post->id.'/edit')->assertOk()->assertSee('Визуальный редактор');
        $post->update(['content_format'=>'html','content'=>$this->data['body']]);
        $this->get('/admin/posts/'.$post->id.'/edit')->assertOk()->assertSee('Исходный HTML');
    }

    public function test_demo_content_is_repeatable_and_keeps_edits(): void
    {
        $this->seed(DemoBlogSeeder::class);
        $post = Post::whereSlug('behind-the-map')->firstOrFail();
        $post->update(['title'=>'Отредактировано']);
        $this->seed(DemoBlogSeeder::class);
        $this->assertSame(7, Post::published()->count());
        $this->assertSame(5, $post->comments()->count());
        $this->assertSame('Отредактировано',$post->fresh()->title);
        $this->get(route('blog.index'))->assertOk()->assertSee('Отредактировано')->assertDontSee('В дорогу с одной книгой');
    }
}
