@extends('layouts.app')
@section('title', $novel->title)

@php
    $status = ['ongoing'=>'Выходит', 'completed'=>'Завершён', 'hiatus'=>'Заморожен'][$novel->status] ?? $novel->status;

    $publishedChapters    = $novel->publishedChapters;
    $publishedCount       = $publishedChapters->count();
    $totalWords           = (int) $publishedChapters->sum(function($c) { return mb_strlen(strip_tags($c->content ?? '')) / 5.5; });
    $favoritesCount       = $novel->favorites()->count();
    $totalLikes           = $publishedChapters->sum('likes_count');
    $avgRating            = (float) $novel->average_rating;
    $ratingsCount         = $novel->ratings()->count();
    $lastChapter          = $publishedChapters->sortByDesc(fn($c) => $c->published_at ?? $c->created_at)->first();
    $lastPublished        = $lastChapter ? \Carbon\Carbon::parse($lastChapter->published_at ?? $lastChapter->created_at) : null;

    $firstChapter = $publishedChapters->first();
    $lastReadCh = $publishedChapters->firstWhere('id', $reading->keys()->first());
    $continueChapter = $lastReadCh ?: $firstChapter;
    $discussionCount = $novel->comments()->count() + $publishedChapters->sum('comments_count');
    $bulkHasPaid = $publishedChapters->contains(fn ($chapter) => $chapter->is_locked && $chapter->price > 0);
@endphp

@section('content')
<div class="series" x-data="seriesPage({{ $novel->id }}, {{ auth()->guest() ? 'true' : 'false' }}, {{ $favoritesCount }}, {{ $discussionCount }})"
    @favorite-count.window="if ($event.detail.novel===book) saved=$event.detail.number"
    @comment-posted.window="count=$event.detail.count; if ($event.detail.target) added[$event.detail.target]=(added[$event.detail.target]||0)+1">
    <section class="series-intro">
        <div class="series-art">
            @if($novel->cover_image)
                <button type="button" class="series-cover" @click="$refs.zoom.showModal()" aria-label="Увеличить обложку">
                    <img src="{{ \App\Models\Novel::storageUrl($novel->cover_image) }}" alt="{{ $novel->title }}" fetchpriority="high">
                    <i class="fa-solid fa-expand"></i>
                </button>
                <dialog class="series-zoom" x-ref="zoom" @click="$refs.zoom.close()" aria-label="Обложка новеллы">
                    <img src="{{ \App\Models\Novel::storageUrl($novel->cover_image) }}" alt="{{ $novel->title }}" loading="lazy">
                    <button type="button" aria-label="Закрыть обложку"><i class="fa-solid fa-xmark"></i></button>
                </dialog>
            @else
                <x-eriiba.cover :novel="$novel"/>
            @endif
        </div>
        <div class="series-info">
            <div class="series-heading">
                <h1>{{ $novel->title }}</h1>
                <div class="series-by">
                    <span>Автор</span>
                    @if($novel->publisher)
                        <a href="{{ route('users.show',$novel->publisher) }}" wire:navigate>{{ $novel->publisher->name }}</a>
                    @else
                        {{ $novel->author_name ?: 'Не указан' }}
                    @endif
                    @if($novel->price>0)<b>PLUS</b>@endif
                    <b>{{ $status }}</b>
                    @if($novel->is_adult)<b>18+</b>@endif
                </div>
                <div class="series-stats">
                    <span>Просмотры <b>{{ number_format($stats['total'],0,',',' ') }}</b></span>
                    <span>Рекомендации <b>{{ number_format($totalLikes,0,',',' ') }}</b></span>
                    <a href="#ratings">Рейтинг <b x-data="{score:'{{ $ratingsCount ? number_format($avgRating,1) : '—' }}'}" @book-rated.window="score=Number($event.detail.score).toFixed(1)" x-text="score"></b></a>
                </div>
            </div>
            <div class="series-quick">
                <div>
                    @livewire('favorite-button',['novel'=>$novel])
                    <small x-text="saved" title="В избранном">{{ $favoritesCount }}</small>
                </div>
                <div>
                    <button type="button" aria-label="Поделиться книгой" title="Поделиться книгой" @click="$refs.share.showModal()">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V2m-5 5 5-5 5 5M6 10H4a1 1 0 0 0-1 1v9a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1v-9a1 1 0 0 0-1-1h-2"/></svg>
                    </button>
                    <small>Поделиться</small>
                </div>
            </div>
            <dialog x-ref="share" class="series-share" @click.self="$refs.share.close()" aria-label="Поделиться книгой">
                <div><button type="button" @click="$refs.share.close()" aria-label="Закрыть"><i class="fa-solid fa-xmark"></i></button>
                    <h2>Поделиться книгой</h2>
                    <p>{{ $novel->title }}</p>
                    <x-share-buttons :url="route('novel.show', $novel->id)" :title="$novel->title"/>
                </div>
            </dialog>
            @if($novel->genres->isNotEmpty() || $novel->tags->isNotEmpty())
                <nav class="series-tags" aria-label="Жанры и теги" x-data="{more:false}">
                    @foreach($novel->genres as $genre)
                        <a class="genre" wire:navigate href="{{ route('catalog',['genre'=>$genre->id]) }}">#{{ $genre->name }}</a>
                    @endforeach
                    @foreach($novel->tags as $tag)
                        <a wire:navigate href="{{ route('catalog',['selectedTags'=>[$tag->id]]) }}" @if($loop->iteration>6 && $novel->tags->count()>7) x-cloak x-show="more" @endif>#{{ $tag->name }}</a>
                    @endforeach
                    @if($novel->tags->count()>7)
                        <button type="button" @click="more=!more" :aria-expanded="more" x-text="more ? 'Свернуть' : '+ ещё {{ $novel->tags->count()-6 }}'"></button>
                    @endif
                </nav>
            @endif
            <section class="series-summary" x-data="{open:false, clipped:false, check(){if(!this.open) this.clipped=this.$refs.copy.scrollHeight>this.$refs.copy.clientHeight+1}}"
                x-init="$nextTick(()=>check())" @resize.window.debounce="check()">
                <nav aria-label="Разделы книги">
                    <span><i class="fa-regular fa-heart"></i> В избранном <b x-text="saved">{{ $favoritesCount }}</b></span>
                    <a href="#chapters"><i class="fa-solid fa-list-ul"></i> Главы <b>{{ $publishedCount }}</b></a>
                    <a href="#discussion"><i class="fa-regular fa-comment"></i> Комментарии <b x-text="count">{{ $discussionCount }}</b></a>
                </nav>
                <div class="series-copy" x-ref="copy" :class="{unfold:open}">
                    {!! \App\Services\ContentRenderer::toHtml($novel->description ?? '') !!}
                    @if($novel->extra_info)<p class="series-note">{!! nl2br(e($novel->extra_info)) !!}</p>@endif
                </div>
                <button class="series-more" type="button" x-cloak x-show="clipped" @click="open=!open" :aria-expanded="open" x-text="open?'Свернуть ↑':'Читать полностью ↓'"></button>
            </section>
            <div class="series-actions novel-actions-row">
                @if($continueChapter)
                    <a class="series-start" wire:navigate href="{{ route('novel.read',[$novel,$continueChapter]) }}"
                        @guest :href="resume?.href || $el.getAttribute('href')" @endguest>
                        <i class="fa-solid fa-book-open"></i>
                        <span @guest x-text="resume?'Продолжить':'Читать с начала'" @endguest>{{ $lastReadCh ? 'Продолжить' : 'Читать с начала' }}</span>
                    </a>
                @endif
                <a href="#discussion"><i class="fa-regular fa-comments"></i> Обсудить книгу</a>
            </div>
            @if($novel->next_chapter_at?->isFuture())<x-chapter-countdown :date="$novel->next_chapter_at"/>@endif
        </div>
    </section>

    @include('novel.highlights')
    <div class="series-columns">
        <div class="series-main">
            <section id="chapters">
                <header class="series-line">
                    <h2>Список глав <span>{{ $publishedCount }}</span></h2>
                    @if($publishedCount)
                        <button type="button" aria-label="Изменить порядок глав" @click="reverse=!reverse; refresh()" :aria-pressed="reverse">
                            <span x-text="reverse?'Сначала новые':'Сначала старые'"></span><i class="fa-solid fa-arrow-down-wide-short" :class="{reversed:reverse}"></i>
                        </button>
                        <button type="button" class="series-find" aria-label="Поиск глав" @click="search=!search; q=''; refresh(); if(search) $nextTick(()=>$refs.query.focus())" :aria-expanded="search">
                            <i class="fa-solid fa-magnifying-glass"></i> Поиск
                        </button>
                    @endif
                </header>
                @include('novel.chapters')
                @if($guestLimitEnabled && $publishedCount > $guestChapterLimit)
                    <p class="series-hint"><a href="{{ route('register') }}" wire:navigate>Зарегистрируйтесь</a>, чтобы читать следующие главы.</p>
                @endif
            </section>
            @if($bulkHasPaid && !$novel->is_subscribed && auth()->id() !== $novel->user_id)
                @livewire('bulk-unlock-chapters', ['novel'=>$novel])
            @endif
            <section id="ratings" class="series-rating">
                @livewire('rating-widget',['novel'=>$novel])
            </section>
            <div id="discussion">
                @livewire('book-discussion',['novel'=>$novel])
            </div>
        </div>
        @include('novel.sidebar')
    </div>
</div>
@endsection
