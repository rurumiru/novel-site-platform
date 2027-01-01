<?php

namespace Tests\Feature;

use App\Livewire\BookDiscussion;
use App\Livewire\DonateButton;
use App\Models\Sticker;
use App\Livewire\RatingWidget;
use App\Models\Comment;
use App\Models\Novel;
use App\Models\User;
use App\Notifications\NewCommentNotification;
use Database\Seeders\DemoArtworkSeeder;
use Database\Seeders\DemoDiscussionSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class BookDiscussionTest extends TestCase
{
    use RefreshDatabase;

    private Novel $book;
    private User $reader;
    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DemoSeeder::class, DemoArtworkSeeder::class]);
        $this->book = Novel::where('cover_image', 'rurumi/tower.webp')->firstOrFail();
        $this->reader = User::whereUsername('demo_reader')->firstOrFail();
        $this->other = User::whereUsername('demo_reader2')->firstOrFail();
    }

    private function discussion($chapter = null)
    {
        return Livewire::test(BookDiscussion::class, ['novel'=>$this->book, 'chapterId'=>$chapter?->id]);
    }

    public function test_collects_only_released_chapters_in_this_book_and_filters_by_source(): void
    {
        [$first, $draft, $future] = $this->book->publishedChapters;
        $draft->update(['is_published'=>false]);
        $future->update(['published_at'=>now()->addWeek()]);
        $elsewhere = Novel::whereKeyNot($this->book->id)->firstOrFail();
        foreach ([[$this->book,'Общее мнение'],[$first,'Первая реплика'],[$draft,'Черновик'],[$future,'Завтрашний'],[$elsewhere,'В другой книге']] as [$target,$text]) {
            $target->comments()->create(['user_id'=>$this->reader->id,'content'=>$text]);
        }

        $this->discussion()->assertViewHas('total', 2)->assertSee('Первая реплика')->assertSee('Общее мнение')
            ->assertDontSee('Черновик')->assertDontSee('Завтрашний')->assertDontSee('В другой книге')
            ->call('filter','book','latest')->assertSee('Общее мнение')->assertDontSee('Первая реплика')
            ->call('filter','chapters','latest')->assertSee('Первая реплика')->assertDontSee('Общее мнение');
        $this->discussion($first)->assertDontSee('Первая реплика')->call('loadDiscussion')
            ->assertSee('Первая реплика')->assertDontSee('Общее мнение')->assertViewHas('total', 1);
    }

    public function test_reply_from_title_stays_in_chapter_and_notifies_participants(): void
    {
        Notification::fake();
        $first = $this->book->publishedChapters->first();
        $entry = $first->comments()->create(['user_id'=>$this->reader->id, 'content'=>'Кто открыл окно?']);
        $this->actingAs($this->other);
        $this->discussion()->set('draft','Отдельный черновик')->call('respond',$entry->id)->assertSet('draft','')
            ->set('draft','Я думаю, это был Лев.')->call('post')->assertDispatched('comment-posted')
            ->assertSet('draft','Отдельный черновик')->assertViewHas('total',2);
        $reply = $entry->replies()->sole();
        $this->assertTrue($reply->commentable->is($first));
        $this->assertSame(0,$this->book->comments()->count());
        Notification::assertSentTo($this->reader,NewCommentNotification::class);
        Notification::assertSentTo($this->book->publisher,NewCommentNotification::class);
        $this->actingAs($this->reader);
        $this->discussion($first)->call('loadDiscussion')->assertSee('Я думаю, это был Лев.')
            ->call('respond',$reply->id)->set('draft','Возможно.')->call('post')->assertViewHas('total',3);
        $this->assertSame(2,$entry->replies()->count());
    }

    public function test_sorting_paging_stickers_reactions_and_reporting(): void
    {
        $this->seed(DemoDiscussionSeeder::class);
        $total = Comment::count();
        $this->seed(DemoDiscussionSeeder::class);
        $this->assertSame($total,Comment::count());
        $this->actingAs($this->reader);
        $first = $this->book->comments()->where('user_id',$this->other->id)->firstOrFail();
        $this->discussion()->assertSee('guide.webp')->assertSee('Спойлер к первой главе')
            ->call('react',$first->id,'like')->call('react',$first->id,'recommend')
            ->call('flag',$first->id)->call('submitReport')->assertHasErrors('reason')
            ->set('reason','Другое')->call('submitReport')->assertDispatched('report-sent');
        $this->assertTrue($first->is_liked);
        $this->assertFalse($first->is_recommended);
        $this->assertSame(1,$first->reports()->count());
        for ($i=1;$i<=11;$i++) {
            $this->book->comments()->create(['user_id'=>$this->other->id,'content'=>"Реплика №{$i}."]);
        }
        $this->discussion()->call('filter','book','latest')->assertViewHas('threads',fn ($rows) => $rows->take(2)->pluck('content')->all() === ['Реплика №11.','Реплика №10.'])
            ->assertDontSee('Реплика №1.')->call('goToPage',2)->assertSee('Реплика №1.')
            ->call('filter','book','oldest')->assertSet('page',1)->assertViewHas('threads',fn ($rows) => $rows->skip(2)->take(2)->pluck('content')->all() === ['Реплика №1.','Реплика №2.']);
    }

    public function test_guest_return_new_comment_and_chapter_boundaries(): void
    {
        [$first, $second] = $this->book->publishedChapters;
        $this->get(route('login',['bookDiscussion'=>$this->book->id]))
            ->assertSessionHas('url.intended',route('novel.show',$this->book).'#discussion');
        $this->get(route('login',['reader'=>$first->id,'at'=>32.5,'discussion'=>1]))
            ->assertSessionHas('url.intended',route('novel.read',[$this->book,$first]).'#read=32.5&comments=1');
        $this->discussion()->set('draft','Без входа')->call('post')->assertForbidden();
        $this->actingAs($this->reader);
        $this->discussion($first)->call('loadDiscussion')->set('draft','<b> </b>')->call('post')->assertHasErrors('draft')
            ->set('draft','<details><summary>Спойлер</summary>Стекло.</details>')->call('post')->assertViewHas('total',1);
        $entry = $first->comments()->sole();
        $this->discussion($second)->call('loadDiscussion')->call('respond',$entry->id)->assertHasErrors('entry');
        $draft = $this->discussion()->call('respond',$entry->id)->set('draft','Какой интересный вопрос!');
        $entry->delete();
        $draft->call('post')->assertHasErrors('entry')->assertSet('replyId',null);
        $this->discussion()->set('draft','Мнение о книге')->call('post')->assertSee('Мнение о книге');
        $this->assertSame(1,$this->book->comments()->count());
    }

    public function test_rating_updates_in_place_and_stays_within_five_stars(): void
    {
        $this->actingAs($this->reader);
        $stars = Livewire::test(RatingWidget::class,['novel'=>$this->book]);
        $stars->call('rate',4)->assertDispatched('book-rated')->assertSet('myRating',4)
            ->call('rate',9)->assertSet('myRating',4);
        $this->assertEquals(4,$this->book->ratings()->where('user_id',$this->reader->id)->value('score'));
    }

    public function test_sticker_and_spoiler_use_the_same_content_for_preview_and_publication(): void
    {
        $this->seed(DemoDiscussionSeeder::class);
        $this->actingAs($this->reader);
        $sticker = Sticker::where('slug','rurumi-read')->firstOrFail();
        $reader = $this->discussion($this->book->publishedChapters->first())->call('loadDiscussion')
            ->set('stickerId',$sticker->id)->set('spoiler',true)->set('draft','Замок на карте')
            ->call('preview')->assertSeeHtml('talk-preview');
        $html = $reader->get('previewHtml');
        $this->assertStringContainsString('guide.webp',$html);
        $this->assertStringContainsString('<summary>Спойлер</summary>',$html);
        $reader->call('post')->assertSet('previewHtml','')->assertSet('spoiler',false)->assertSet('stickerId',null);
        $saved = Comment::where('content','like','%Замок на карте%')->sole();
        $this->assertSame($html,\App\Services\CommentContentRenderer::toSafeHtml($saved->content));
    }

    public function test_author_support_excludes_anonymous_entries_and_checks_balance(): void
    {
        $this->reader->update(['balance'=>125]);
        $this->actingAs($this->reader);
        $author = $this->book->publisher;
        $starting = (float) $author->balance;
        $form = Livewire::test(DonateButton::class,['novel'=>$this->book]);
        $form->call('begin')->assertSet('open',true)->set('amount',150)->call('donate')->assertSet('open',true)
            ->set('amount',100)->set('isAnonymous',true)->call('donate')->assertDispatched('donation-completed')
            ->assertViewHas('leaders',fn($rows)=>$rows->isEmpty());
        $this->assertEquals(25,$this->reader->fresh()->balance);
        $this->assertEquals($starting + 100,$author->fresh()->balance);
        $form->call('begin')->set('amount',25)->set('isAnonymous',false)->call('donate')
            ->assertViewHas('leaders',fn($rows)=>$rows->count()===1 && $rows->first()->total==25);
        $this->assertEquals(0,$this->reader->fresh()->balance);
    }
}
