<a href="{{ route('reviews.show',$review) }}" wire:navigate class="journal-entry" wire:key="review-{{ $review->id }}">
    @if($review->novel)
        <x-eriiba.cover :novel="$review->novel" />
    @else
        <span class="journal-mark"><i class="fa-solid fa-{{ $review->is_pinned ? 'thumbtack' : 'quote-left' }}"></i></span>
    @endif
    <div>
        <small>
            @if($review->is_pinned)<i class="fa-solid fa-thumbtack"></i> @endif
            {{ $review->novel?->title ?: $review->category_label }} · {{ $review->created_at?->format('d.m.Y') }}
        </small>
        <h2>{{ $review->title }}</h2>
        <p>{{ \App\Services\ReviewContent::excerpt($review->body,200) }}</p>
        <footer>
            <b>{{ $review->user?->name ?? 'Читатель' }}</b>
            <span><i class="fa-regular fa-eye" aria-label="Просмотры"></i> {{ (int)$review->views_count }}</span>
            <span><i class="fa-regular fa-thumbs-up" aria-label="Рекомендации"></i> {{ (int)$review->recommends_count }}</span>
            <span><i class="fa-regular fa-comments" aria-label="Комментарии"></i> {{ (int)$review->comments_count }}</span>
        </footer>
    </div>
</a>
