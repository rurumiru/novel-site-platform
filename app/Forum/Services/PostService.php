<?php

namespace App\Forum\Services;

use App\Forum\Models\Post;
use App\Forum\Models\Thread;
use App\Forum\Support\ReplyContent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PostService
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly LogService $logs,
    ) {}

    public function create(User $author, Thread $thread, string $body, ?int $parentId = null): Post
    {
        return DB::transaction(function () use ($author, $thread, $body, $parentId) {
            $thread = Thread::lockForUpdate()->findOrFail($thread->id);
            abort_unless(app(AccessService::class)->canPostInThread($author, $thread), 403);
            if ($parentId) {
                $parent = Post::whereKey($parentId)->where('thread_id', $thread->id)->lockForUpdate()->first();
                if (!$parent) throw \Illuminate\Validation\ValidationException::withMessages(['parent_id'=>'Сообщение недоступно. Обновите тему.']);
                if ($parent->is_first) $parentId = null;
            }

            $post = Post::create([
                'thread_id' => $thread->id,
                'user_id'   => $author->id,
                'parent_id' => $parentId,
                'body'      => $body,
                'body_html' => ReplyContent::render($body),
                'is_first'  => false,
            ]);

            $thread->increment('posts_count');
            $thread->update([
                'last_post_at'      => $post->created_at,
                'last_post_user_id' => $author->id,
            ]);

            $thread->subscribers()->syncWithoutDetaching([$author->id => ['notify' => true]]);

            $this->notifications->notifyNewReply($thread, $post);
            $this->logs->record($author, 'post.created', $post);

            return $post->fresh(['author', 'parent']);
        });
    }

    public function update(User $editor, Post $post, string $body): Post
    {
        $post->update([
            'body'      => $body,
            'body_html' => ReplyContent::render($body),
            'edited_at' => now(),
            'edited_by' => $editor->id,
        ]);
        $this->logs->record($editor, 'post.updated', $post);
        return $post->fresh();
    }

    public function delete(User $actor, Post $post): void
    {
        abort_if($post->is_first, 403);
        DB::transaction(function () use ($actor, $post) {
            $thread = Thread::lockForUpdate()->findOrFail($post->thread_id);
            $post->delete();
            $post->replies()->update(['parent_id'=>$post->parent_id]);
            $latest = $thread->posts()->reorder('id', 'desc')->first();
            $thread->update([
                'posts_count'=>$thread->posts()->reorder()->count(),
                'last_post_at'=>$latest?->created_at ?? $thread->created_at,
                'last_post_user_id'=>$latest?->user_id ?? $thread->user_id,
            ]);
            $this->logs->record($actor, 'post.deleted', $post);
        });
    }
}
