<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\PublicationImage;
use App\Services\ReviewContent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BlogController extends Controller
{
    public function create()
    {
        return $this->form(new Post());
    }

    public function edit(Post $post)
    {
        return $this->form($post);
    }

    private function form(Post $post)
    {
        $body = session()->hasOldInput('body')
            ? app(ReviewContent::class)->clean((string) old('body'))
            : ($post->exists ? $post->html() : '');

        return view('blog.form', compact('post', 'body'));
    }

    public function store(Request $request)
    {
        $post = new Post(['user_id'=>$request->user()->id]);

        return $this->save($request, $post);
    }

    public function update(Request $request, Post $post)
    {
        return $this->save($request, $post);
    }

    private function save(Request $request, Post $post)
    {
        $data = $request->validate([
            'title'=>'required|string|max:200', 'body'=>'required|string|max:200000',
            'category'=>['required', Rule::in(array_keys(Post::CATEGORIES))],
            'intent'=>'required|in:draft,publish', 'is_pinned'=>'nullable|boolean',
            'cover'=>'nullable|'.PublicationImage::RULE, 'remove_cover'=>'nullable|boolean',
            'body_unchanged'=>'nullable|boolean',
        ], PublicationImage::messages('cover') + [
            'title.required'=>'Введите заголовок записи.', 'title.max'=>'В заголовке может быть до 200 знаков.',
            'body.required'=>'Добавьте текст записи.', 'body.max'=>'Сократите текст до 200 000 символов с учётом оформления.',
            'category.*'=>'Выберите рубрику.', 'intent.*'=>'Выберите сохранение черновика или публикацию.',
        ]);

        $html = app(ReviewContent::class)->validated($data['body']);
        // Keep the original Markdown when only metadata or publication status changed.
        if (!$post->exists || !$request->boolean('body_unchanged')) {
            $post->content = $html;
            $post->content_format = 'html';
        }
        $wasPublished = $post->is_published;
        $post->title = $data['title'];
        $post->is_recruitment = $data['category'] === 'recruitment';
        $post->category = $post->is_recruitment ? 'news' : $data['category'];
        $post->is_published = $data['intent'] === 'publish';
        $post->is_pinned = $request->boolean('is_pinned');
        if ($request->hasFile('cover')) {
            $post->image = PublicationImage::save($request->file('cover'), 'blog');
        } elseif ($request->boolean('remove_cover')) {
            $post->image = null;
        }
        $post->save();

        $message = $post->is_published
            ? ($wasPublished ? 'Изменения сохранены.' : 'Запись опубликована.')
            : ($wasPublished ? 'Запись снята с публикации.' : 'Черновик сохранён.');

        return redirect($post->url)->with('success', $message);
    }

    public function destroy(Post $post)
    {
        if ($post->recruitmentApplications()->exists()) {
            return redirect($post->url)->with('error','У записи есть отклики. Снимите её с публикации, чтобы сохранить анкеты.');
        }
        $post->delete();

        return redirect()->route('blog.index')->with('success','Запись удалена.');
    }
}
