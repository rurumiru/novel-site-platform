<?php

namespace App\Forum\Http\Controllers;

use App\Forum\Models\Post;
use App\Forum\Models\Section;
use App\Forum\Models\Thread;
use App\Forum\Services\AccessService;
use App\Forum\Services\PostService;
use App\Forum\Support\ReplyContent;
use Illuminate\Http\Request;

class PostController extends BaseForumController
{
    public function __construct(
        private readonly PostService $posts,
        private readonly AccessService $access,
    ) {}

    public function store(Request $request, Section $section, Thread $thread)
    {
        if ($thread->section_id !== $section->id) abort(404);
        \abort_unless($request->user(), 401);
        \abort_unless($this->access->canPostInThread($request->user(), $thread), 403);

        $request->validate(['parent_id'=>'nullable|integer|min:1']);
        $post = $this->posts->create($request->user(), $thread, ReplyContent::fromRequest($request), $request->integer('parent_id') ?: null);
        $url = $post->setRelation('thread', $thread)->url();
        return $request->expectsJson() ? response()->json(['url'=>$url]) : redirect()->to($url);
    }

    public function preview(Request $request)
    {
        return response()->json(['html'=>ReplyContent::render(ReplyContent::fromRequest($request))]);
    }

    public function update(Request $request, Post $post)
    {
        $this->authorize('update', $post);
        $updated = $this->posts->update($request->user(), $post, ReplyContent::fromRequest($request));
        return $request->expectsJson()
            ? response()->json(['ok'=>true, 'body_html'=>$updated->body_html, 'url'=>$updated->url()])
            : redirect()->to($updated->url());
    }

    public function destroy(Request $request, Post $post)
    {
        $this->authorize('delete', $post);
        $this->posts->delete($request->user(), $post);

        if ($request->wantsJson()) return response()->json(['ok' => true]);
        return redirect()->to($post->thread->url().'#discussion');
    }
}
