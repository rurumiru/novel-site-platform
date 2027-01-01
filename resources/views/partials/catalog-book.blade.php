<a class="library-book" wire:key="{{ $prefix }}-{{ $novel->id }}" href="{{ route('novel.show', $novel->id) }}" wire:navigate>
    <div class="library-cover">
        <x-eriiba.cover :novel="$novel"/>
        @if($novel->ratings_count)
            <span class="book-score"><i class="fa-solid fa-star"></i> {{ number_format($novel->average_rating,1) }}</span>
        @endif
    </div>
    <div class="library-info">
        <div class="book-line">
            <span>{{ $novel->genres->first()?->name ?? 'Новелла' }}</span>
            <span>{{ $novel->published_chapters_count }} гл. @if($novel->status==='completed')<i class="fa-regular fa-circle-check" title="Завершено" aria-label="Завершено"></i>@endif</span>
        </div>
        <h3>{{ $novel->title }}</h3>
        <div class="byline">{{ $novel->author_name ?: ($novel->publisher?->name ?? 'Автор') }}</div>
        <p>{{ \Illuminate\Support\Str::limit(strip_tags($novel->description ?? ''), 330) }}</p>
        <div class="edition">
            <span>{{ $statuses[$novel->status] ?? 'Новелла' }}</span>
            @if($novel->release_year)<span>{{ $novel->release_year }}</span>@endif
            <span><i class="fa-regular fa-eye"></i> {{ number_format($novel->views ?? 0,0,',',' ') }}</span>
        </div>
    </div>
</a>
