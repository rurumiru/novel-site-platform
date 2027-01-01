<?php

namespace App\Livewire;

use App\Models\Chapter;
use App\Models\Comment;
use App\Models\CommentReport;
use App\Models\Novel;
use App\Models\Review;
use App\Models\Post;
use App\Models\Sticker;
use App\Services\CommentSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

class BookDiscussion extends Component
{
    use NotifiesCommentParticipants;

    #[Locked] public ?int $novelId = null;
    #[Locked] public ?int $postId = null;
    #[Locked] public ?int $reviewId = null;
    #[Locked] public ?int $chapterId = null;
    #[Locked] public bool $ready = false;
    #[Locked] public string $scope = 'all';
    #[Locked] public string $sort = 'recommended';
    #[Locked] public int $page = 1;
    #[Locked] public ?int $replyId = null;
    #[Locked] public ?int $reportId = null;
    public string $draft = '';
    public bool $spoiler = false;
    public ?int $stickerId = null;
    #[Locked] public array $savedDraft = [];
    #[Locked] public string $previewHtml = '';
    public string $reason = '';
    public string $details = '';
    private const PER_PAGE = 10;

    public function mount(?Novel $novel = null, ?int $chapterId = null, ?int $reviewId = null, ?int $postId = null): void
    {
        $this->postId = $postId;
        $this->reviewId = $reviewId;
        $this->novelId = $novel?->id;
        abort_unless(count(array_filter([$postId, $reviewId, $this->novelId])) === 1, 404);
        abort_if($chapterId && !$this->novelId, 404);
        $this->chapterId = $chapterId;
        $this->ready = !$chapterId;
    }

    public function loadDiscussion(): void
    {
        $this->ready = true;
        if ($this->chapterId) $this->dispatch('feed-loaded', count: $this->feed()->count());
    }

    public function hydrate(): void
    {
        if ($this->postId) abort_unless(Post::published()->whereKey($this->postId)->exists(), 404);
        if ($this->reviewId) abort_unless(Review::forShelf()->whereKey($this->reviewId)->exists(), 404);
    }

    private function chapters(): Builder
    {
        return Chapter::published()->where('novel_id', $this->novelId)
            ->when($this->chapterId, fn ($q, $id) => $q->whereKey($id));
    }

    private function feed(string $scope = 'all'): Builder
    {
        if ($this->postId) {
            return Comment::where('commentable_type', Post::class)->where('commentable_id', $this->postId);
        }
        if ($this->reviewId) {
            return Comment::where('commentable_type', Review::class)->where('commentable_id', $this->reviewId);
        }

        return Comment::query()->where(function ($feed) use ($scope) {
            if (!$this->chapterId && $scope !== 'chapters') {
                $feed->where('commentable_type', Novel::class)->where('commentable_id', $this->novelId);
            }
            if ($scope !== 'book' || $this->chapterId) {
                $feed->orWhere(fn ($q) => $q->where('commentable_type', Chapter::class)
                    ->whereIn('commentable_id', $this->chapters()->select('id')));
            }
        });
    }

    private function inDiscussion(int $id): Comment
    {
        abort_unless(auth()->check(), 403);

        $entry = $this->feed($this->scope)->find($id);
        if (!$entry) {
            $this->cancelAction();
            throw \Illuminate\Validation\ValidationException::withMessages([
                'entry' => 'Комментарий больше недоступен. Обновите обсуждение.',
            ]);
        }

        return $entry;
    }

    public function filter(string $scope, string $sort): void
    {
        if (!in_array($scope, ['all', 'book', 'chapters'], true)
            || !in_array($sort, ['latest', 'oldest', 'recommended'], true)) {
            return;
        }
        $this->scope = ($this->postId || $this->reviewId || $this->chapterId) ? 'all' : $scope;
        $this->sort = $sort;
        $this->goToPage(1);
    }

    public function goToPage(int $number): void
    {
        $this->page = max(1, $number);
        $this->cancelAction();
        $this->dispatch('feed-top');
    }

    public function cancelAction(): void
    {
        if ($this->replyId) {
            [$this->draft, $this->spoiler, $this->stickerId] = $this->savedDraft;
            $this->savedDraft = [];
        }
        $this->previewHtml = '';
        $this->replyId = $this->reportId = null;
        $this->reason = $this->details = '';
        $this->resetValidation();
    }

    public function respond(int $id): void
    {
        $this->cancelAction();
        $this->replyId = $this->inDiscussion($id)->id;
        $this->savedDraft = [$this->draft, $this->spoiler, $this->stickerId];
        $this->reset('draft', 'spoiler', 'stickerId');
        $this->dispatch('focus-composer');
    }

    private function stickers(): Builder
    {
        return Sticker::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('pack_id')->orWhereHas('pack', fn ($pack) => $pack->where('is_active', true)));
    }

    private function messageText(int $limit): string
    {
        $this->validate(['draft' => "nullable|string|max:$limit"], ['draft.max' => "В комментарии может быть до $limit знаков."]);
        $content = CommentSanitizer::sanitize(trim($this->draft), auth()->user()->hasRole(['super_admin','moderator']));
        $sticker = $this->stickerId ? $this->stickers()->find($this->stickerId) : null;
        if ($this->stickerId && !$sticker) {
            throw \Illuminate\Validation\ValidationException::withMessages(['draft'=>'Стикер больше недоступен. Выберите другой.']);
        }
        if (!$sticker && mb_strlen(trim(html_entity_decode(strip_tags($content)))) < 2) {
            throw \Illuminate\Validation\ValidationException::withMessages(['draft'=>'Напишите хотя бы два символа.']);
        }
        if ($sticker) $content = trim('[sticker:'.$sticker->slug."]\n".$content);
        if ($this->spoiler) $content = '<details><summary>Спойлер</summary>'.$content.'</details>';
        if (mb_strlen($content) > $limit) {
            throw \Illuminate\Validation\ValidationException::withMessages(['draft'=>'Сократите комментарий с учётом оформления.']);
        }

        return $content;
    }

    public function preview(): void
    {
        abort_unless(auth()->check(), 403);
        if (!$this->previewHtml) {
            $chapter = $this->chapterId || ($this->replyId && $this->inDiscussion($this->replyId)->commentable_type === Chapter::class);
            $this->previewHtml = \App\Services\CommentContentRenderer::toSafeHtml($this->messageText($chapter ? 5000 : 2000));
        } else {
            $this->previewHtml = '';
        }
    }

    public function post(): void
    {
        abort_unless(auth()->check(), 403);
        $this->resetValidation();
        $parent = $this->replyId ? $this->inDiscussion($this->replyId) : null;
        $target = $parent?->commentable ?? match (true) {
            (bool) $this->postId => Post::published()->findOrFail($this->postId),
            (bool) $this->reviewId => Review::forShelf()->findOrFail($this->reviewId),
            (bool) $this->chapterId => $this->chapters()->firstOrFail(),
            default => Novel::findOrFail($this->novelId),
        };
        $limit = $target instanceof Chapter ? 5000 : 2000;
        $content = $this->messageText($limit);

        // Keep new replies in a single thread, even when replying to another reply.
        $root = $parent;
        for ($depth = 0; $root?->parent_id; $depth++) {
            abort_if($depth >= 3, 422);
            $root = $target->comments()->findOrFail($root->parent_id);
        }
        if ($root && $root->id !== $parent->id) {
            $mention = e($parent->user?->name ?? 'Читатель').', ';
            if (mb_strlen($mention.$content) > $limit) {
                $this->addError('draft', 'Сократите текст, чтобы осталось место для имени собеседника.');
                return;
            }
            $content = $mention.$content;
        }
        $comment = $target->comments()->create([
            'user_id' => auth()->id(), 'content' => $content, 'parent_id' => $root?->id,
        ]);
        if ($target instanceof Review) {
            Review::withoutTimestamps(fn () => $target->update([
                'comments_count'=>$target->comments()->count(), 'last_activity_at'=>now(),
            ]));
        }
        $this->afterCommentPosted($comment);
        $this->reset('draft', 'spoiler', 'stickerId');
        $this->cancelAction();
        if (!$root) {
            if ($this->scope === 'chapters') $this->scope = 'all';
            $this->sort = 'latest';
            $this->page = 1;
        }
        $this->dispatch('comment-posted', id: $comment->id, root: $root?->id, chapter: $this->chapterId,
            count: $this->feed()->count(), target: $target instanceof Chapter ? $target->id : null);
    }

    public function react(int $id, string $kind): void
    {
        $comment = $this->inDiscussion($id);
        $relation = match ($kind) {
            'like' => $comment->likes(),
            'recommend' => $comment->recommendations(),
            default => abort(422),
        };
        $existing = $relation->where('user_id', auth()->id())->first();
        if ($existing) {
            $existing->delete();
        } else {
            $relation->create(['user_id' => auth()->id()]);
        }
    }

    public function flag(int $id): void
    {
        $this->cancelAction();
        $this->reportId = $this->inDiscussion($id)->id;
    }

    public function submitReport(): void
    {
        if (!$this->reportId) return;
        $comment = $this->inDiscussion($this->reportId);
        $this->validate(['reason' => 'required|string|min:2|max:255', 'details' => 'nullable|string|max:1000'], [
            'reason.required' => 'Выберите причину жалобы.', 'details.max' => 'Максимум 1 000 знаков.',
        ]);
        CommentReport::updateOrCreate(['comment_id' => $comment->id, 'user_id' => auth()->id()],
            ['reason' => trim($this->reason), 'details' => trim($this->details) ?: null, 'status' => 'new']);
        $this->cancelAction();
        $this->dispatch('report-sent');
    }

    private function decorate($query, int $depth = 0): void
    {
        $mine = fn ($q) => $q->where('user_id', auth()->id());
        $query->with('user')->withCount(['likes','recommendations'])
            ->withExists(['likes as liked_by_me' => $mine, 'recommendations as recommended_by_me' => $mine, 'reports as reported_by_me' => $mine]);
        if ($depth < 3) {
            $query->with(['replies' => function ($q) use ($depth) {
                $q->whereIn('id', $this->feed()->select('id'))->reorder('created_at')->orderBy('id');
                $this->decorate($q, $depth + 1);
            }]);
        }
    }

    public function render()
    {
        if (!$this->ready) return view('livewire.book-discussion');
        $counts = $this->feed()->selectRaw('commentable_type, count(*) as amount')
            ->groupBy('commentable_type')->pluck('amount','commentable_type');
        $total = $counts->sum();
        $query = $this->feed($this->scope)->whereNull('parent_id');
        $pages = max(1, (int) ceil($query->count() / self::PER_PAGE));
        $this->page = min($this->page, $pages);
        $this->decorate($query);
        if ($this->sort === 'recommended') $query->orderByDesc('recommendations_count')->orderByDesc('likes_count');
        $direction = $this->sort === 'oldest' ? 'asc' : 'desc';
        $threads = $query->orderBy('created_at', $direction)->orderBy('id', $direction)->forPage($this->page, self::PER_PAGE)->get();
        $titles = !$this->novelId ? collect() : $this->chapters()->when(!$this->chapterId, fn ($q) => $q->whereIn('id', $threads->where('commentable_type', Chapter::class)->pluck('commentable_id')))
            ->pluck('title', 'id');
        $author = match (true) {
            (bool) $this->postId => Post::published()->findOrFail($this->postId)->user_id,
            (bool) $this->reviewId => Review::forShelf()->findOrFail($this->reviewId)->user_id,
            default => Novel::whereKey($this->novelId)->value('user_id'),
        };
        $login = route('login', match (true) {
            (bool) $this->postId => ['postDiscussion'=>$this->postId],
            (bool) $this->reviewId => ['reviewDiscussion'=>$this->reviewId],
            default => ['bookDiscussion'=>$this->novelId],
        });
        $stickers = auth()->check() ? $this->stickers()->orderBy('pack_id')->orderBy('sort_order')->get() : collect();

        return view('livewire.book-discussion', compact('login','threads','titles','author','pages','total','counts','stickers'));
    }
}
