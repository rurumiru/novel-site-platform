<section class="chapter-feed" x-data="{ limit: {{ $home ? 12 : 50 }} }">
    <header>
        <h2>Последние обновления</h2>
        @if($home)<a href="{{ route('updates') }}" wire:navigate>Все обновления <i class="fa-solid fa-chevron-right"></i></a>@endif
    </header>
    <div class="feed-list">
        @foreach($chapters as $chapter)
            @php($date = $chapter->published_at ?? $chapter->created_at)
            <article x-show="limit > {{ $loop->index }}" @if($home && $loop->index >= 12) x-cloak @endif>
                <a class="feed-book" href="{{ route('novel.show', $chapter->novel_id) }}" wire:navigate>
                    <img loading="lazy" src="{{ \App\Models\Novel::storageUrl($chapter->novel->cover_image) ?: asset('rurumi/guide.webp') }}" alt="">
                    <strong>{{ $chapter->novel->title }}</strong>
                </a>
                <a class="feed-read" href="{{ route('novel.read', [$chapter->novel_id,$chapter->id]) }}">
                    @if($chapter->is_locked)<i class="fa-solid fa-lock" aria-label="Закрытая глава"></i>@endif
                    {{ $chapter->title }}
                </a>
                <time datetime="{{ $date->toAtomString() }}">{{ $date->isToday() ? 'Сегодня' : ($date->isYesterday() ? 'Вчера' : $date->format('d.m.y')) }}<br>{{ $date->format('H:i') }}</time>
            </article>
        @endforeach
    </div>
    @if($home && $chapters->count() > 12)
        <button type="button" x-show="limit < {{ $chapters->count() }}" @click="limit += 12">Показать ещё <i class="fa-solid fa-chevron-down"></i></button>
    @endif
</section>
