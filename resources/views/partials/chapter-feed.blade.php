<section class="{{ $home ? 'home-feed' : 'chapter-feed feed-page' }}" x-data="{ limit: {{ $home ? 12 : 50 }} }">
    @if($home)
    <header>
        <h2>Последние обновления</h2>
        @if($home)<a href="{{ route('updates') }}" wire:navigate>Все обновления <i class="fa-solid fa-chevron-right"></i></a>@endif
    </header>
    @endif
    <div class="{{ $home ? 'recent-chapters' : 'feed-list' }}">
        @foreach($chapters as $chapter)
            @php($date = $chapter->published_at ?? $chapter->created_at)
            @if(!$home && ($loop->first || $lastDay!==$date->toDateString()))
                <h2>{{ $date->isToday() ? 'Сегодня' : ($date->isYesterday() ? 'Вчера' : $date->locale('ru')->isoFormat('D MMMM YYYY')) }}</h2>
            @endif
            @php($lastDay=$date->toDateString())
            <article x-show="limit > {{ $loop->index }}" @if($home && $loop->index >= 12) x-cloak @endif>
                <a class="feed-book" href="{{ route('novel.show', $chapter->novel_id) }}" wire:navigate>
                    <img loading="lazy" src="{{ \App\Models\Novel::storageUrl($chapter->novel->cover_image) ?: asset('rurumi/guide.webp') }}" alt="">
                    <strong>{{ $chapter->novel->title }}</strong>
                </a>
                <a class="feed-read" href="{{ route('novel.read', [$chapter->novel_id,$chapter->id]) }}">
                    @if($chapter->is_locked)<i class="fa-solid fa-lock" aria-label="Закрытая глава"></i>@endif
                    {{ $chapter->title }}
                </a>
                <time datetime="{{ $date->toAtomString() }}">@if($home){{ $date->isToday() ? 'Сегодня' : ($date->isYesterday() ? 'Вчера' : $date->format('d.m.y')) }}<br>@endif{{ $date->format('H:i') }}</time>
            </article>
        @endforeach
    </div>
    @if($home && $chapters->count() > 12)
        <button type="button" x-show="limit < {{ $chapters->count() }}" @click="limit += 12">Показать ещё <i class="fa-solid fa-chevron-down"></i></button>
    @endif
</section>
