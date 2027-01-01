<?php

namespace App\Http\Controllers;

use App\Models\Novel;
use App\Models\Review;
use App\Services\BookVisibility;
use App\Services\ReviewContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    private const MOD_ROLES = ['owner', 'super_admin', 'deputy_admin', 'moderator'];

    public function show(Review $review, ReviewContent $content)
    {
        $canPin = $this->canModerate();
        $canEdit = $canPin || auth()->id() === $review->user_id;
        $public = Review::forShelf()->whereKey($review->id)->exists();
        abort_unless($public || $canEdit, 404);

        if ($public && auth()->id() !== $review->user_id) $review->increment('views_count');
        $review->load(['user:id,name,username,avatar', 'novel.publisher:id,name'])->loadCount('comments');
        $body = $content->clean($review->body);
        $related = Review::forShelf()->whereKeyNot($review->id);
        $byAuthor = (clone $related)->where('user_id', $review->user_id)->latest()->limit(4)->get();
        $siblings = $related->where('category', $review->category);
        $prev = (clone $siblings)->where('id', '<', $review->id)->orderByDesc('id')->first();
        $next = (clone $siblings)->where('id', '>', $review->id)->orderBy('id')->first();

        return view('reviews.show', compact('review','body','public','canEdit','canPin','byAuthor','prev','next'));
    }

    public function create(Request $request)
    {
        return $this->form(new Review([
            'category'=>'review', 'novel_id'=>$request->integer('novel_id') ?: null,
        ]));
    }

    public function edit(Review $review)
    {
        $this->authorizeEdit($review);
        return $this->form($review);
    }

    private function form(Review $review)
    {
        $id = (int) old('novel_id', $review->novel_id);
        $selected = $id ? app(BookVisibility::class)->books(Novel::query())->with('publisher:id,name')->find($id) : null;
        $book = $selected ? BookLookupController::item($selected) : null;
        if (!$selected && $review->exists && $id && $id === $review->novel_id) {
            $book = ['id'=>$id, 'title'=>'Книга временно недоступна', 'author'=>'Обзор скрыт из общей ленты', 'cover'=>null];
        }
        $canPin = $this->canModerate();
        $body = app(ReviewContent::class)->clean((string) old('body', $review->body));

        return view($review->exists ? 'reviews.edit' : 'reviews.create', compact('review','canPin','book','body'));
    }

    public function store(Request $request)
    {
        $review = Review::create($this->validateData($request) + ['user_id'=>auth()->id(), 'last_activity_at'=>now()]);
        return $this->saved($review, true);
    }

    public function update(Request $request, Review $review)
    {
        $this->authorizeEdit($review);
        $values = $this->validateData($request, $review);
        $publishing = !$review->is_published && $values['is_published'];
        if ($publishing) $values['last_activity_at'] = now();
        $review->update($values);

        return $this->saved($review, $publishing);
    }

    private function saved(Review $review, bool $publishing)
    {
        $message = $review->is_published ? ($publishing ? 'Обзор опубликован.' : 'Обзор обновлён.') : 'Черновик сохранён.';
        return redirect()->route('reviews.show', $review)->with('success', $message);
    }

    public function destroy(Review $review)
    {
        $this->authorizeEdit($review);
        DB::transaction(function () use ($review) {
            $review->comments()->delete();
            $review->delete();
        });
        return redirect()->route('reviews.index')->with('success', 'Обзор удалён.');
    }

    public function recommend(Review $review)
    {
        [$state, $count] = DB::transaction(function () use ($review) {
            $post = Review::forShelf()->lockForUpdate()->findOrFail($review->id);
            $vote = $post->recommends()->where('user_id', auth()->id())->first();
            if ($vote) {
                $vote->delete();
            } else {
                $post->recommends()->create(['user_id'=>auth()->id()]);
            }
            $count = max(0, $post->recommends_count + ($vote ? -1 : 1));
            Review::withoutTimestamps(fn () => $post->update(['recommends_count'=>$count]));
            return [$vote ? 'off' : 'on', $count];
        });

        return request()->wantsJson() ? response()->json(compact('state','count')) : back();
    }

    public function pin(Review $review)
    {
        abort_unless($this->canModerate() && $review->is_published, 403);
        $review->update(['is_pinned'=>!$review->is_pinned]);
        return back()->with('success', $review->is_pinned ? 'Обзор закреплён.' : 'Обзор откреплён.');
    }

    private function validateData(Request $request, ?Review $review = null): array
    {
        $data = $request->validate([
            'title'=>'required|string|max:200',
            'body'=>'required|string|max:200000',
            'category'=>'required|in:review,promotion,notice',
            'novel_id'=>'nullable|integer|min:1',
            'is_pinned'=>'nullable|boolean',
            'intent'=>'sometimes|in:draft,publish',
        ], [
            'title.required'=>'Введите заголовок.', 'title.max'=>'В заголовке может быть до 200 знаков.',
            'body.required'=>'Добавьте текст обзора.', 'body.max'=>'Сократите текст до 200 000 символов с учётом оформления.',
            'category.*'=>'Выберите тип публикации.', 'novel_id.*'=>'Выберите книгу из результатов поиска.',
        ]);

        if (!empty($data['novel_id']) && (int) $data['novel_id'] !== $review?->novel_id
            && !app(BookVisibility::class)->books(Novel::query())->whereKey($data['novel_id'])->exists()) {
            throw ValidationException::withMessages(['novel_id'=>'Книга недоступна. Выберите другую или уберите привязку.']);
        }
        $data['novel_id'] = array_key_exists('novel_id', $data) ? $data['novel_id'] : $review?->novel_id;
        $data['body'] = app(ReviewContent::class)->validated($data['body']);
        $data['is_published'] = ($data['intent'] ?? ($review && !$review->is_published ? 'draft' : 'publish')) === 'publish';
        unset($data['intent']);
        if (!$this->canModerate()) {
            if ($data['category'] === 'notice') $data['category'] = $review?->category ?? 'review';
            $data['is_pinned'] = $review?->is_pinned ?? false;
        } else {
            $data['is_pinned'] = $data['is_published'] && $request->boolean('is_pinned');
        }
        return $data;
    }

    private function authorizeEdit(Review $review): void
    {
        abort_unless(auth()->id() === $review->user_id || $this->canModerate(), 403);
    }

    private function canModerate(): bool
    {
        return auth()->user()?->hasRole(self::MOD_ROLES) ?? false;
    }
}
