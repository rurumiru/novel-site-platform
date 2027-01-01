@extends('layouts.app')
@section('title', $chapter->title . ' — ' . $novel->title)
@section('hideNav', '1')
@section('hideFooter', '1')

@php
    $previous = $contents->get($index - 1);
    $next = $contents->get($index + 1);
    $html = \App\Services\ContentRenderer::toHtml($chapter->content);
    $images = \App\Services\ContentRenderer::extractImages($html);
    $minutes = max(1, (int) ceil(count(preg_split('/\s+/u', strip_tags(str_replace('</p>', ' ', $html)), -1, PREG_SPLIT_NO_EMPTY)) / 210));
    $isPreview = $isBetaReader && (!$novel->is_published || !$chapter->is_published || $chapter->published_at?->isFuture());
    $viewer = [
        'preview' => $isPreview,
        'id' => $chapter->id, 'novel' => $novel->id,
        'title' => $chapter->title, 'book' => $novel->title,
        'position' => $initialPercent, 'fromBookmark' => request()->boolean('bookmark'), 'completed' => $progress->get($chapter->id, 0) > 90,
        'user' => auth()->id(), 'saved' => $marks->has($chapter->id),
        'mark' => (float) $marks->get($chapter->id, 0),
        'comments' => $isPreview ? 0 : $chapter->comments()->count(),
        'api' => url('/api'), 'login' => route('login'), 'save' => route('progress.save'),
        'base' => url('/novel'), 'minutes' => $minutes,
    ];
@endphp

@section('content')
<div id="reader-scroll-area" class="rv" data-viewer="{{ json_encode($viewer, JSON_UNESCAPED_UNICODE) }}"
     x-data="rurumiReader($el.dataset.viewer)" :data-paper="paper" :data-face="face"
     :class="{ 'rv-quiet': quiet, 'rv-pinned': pinned, 'rv-moving': moving }"
     @reader-login="open('signin')" @keydown.window="keys($event)" @favorite-count.window="notice($event.detail.active ? 'Книга в избранном' : 'Книга убрана из избранного')"
     @scroll.window="track()" @resize.window.debounce.120ms="resize()">
    @include('novel.reader.icons')
    <header class="rv-top" :inert="quiet">
        <div class="rv-top-inner">
            <a class="rv-home" href="{{ route('novel.show', $novel) }}" wire:navigate title="К книге «{{ $novel->title }}»" aria-label="К книге «{{ $novel->title }}»">
                <svg aria-hidden="true"><use href="#rv-home"/></svg>
            </a>
            <h1 title="{{ $novel->title }} · {{ $chapter->title }}">{{ $chapter->title }}</h1>
            <button type="button" class="rv-icon" title="Оглавление" aria-label="Оглавление" :aria-expanded="panel === 'toc' || pinned" aria-controls="rv-toc" @click="toggleToc()">
                <svg aria-hidden="true"><use href="#rv-list"/></svg>
            </button>
            @livewire('favorite-button', ['novel' => $novel, 'inReader' => true], key('viewer-fav-'.$novel->id))
            <button type="button" class="rv-icon" aria-label="Настройки чтения" title="Настройки чтения" :aria-expanded="panel === 'settings'" @click="open('settings')">
                <svg aria-hidden="true"><use href="#rv-gear"/></svg>
            </button>
        </div>
    </header>
    <div class="rv-track" :class="{ 'is-quiet': quiet }">
        <div id="reader-progress-bar" :style="{ transform: 'scaleX(' + percent / 100 + ')' }"></div>
        <input type="range" min="0" max="100" step="0.1" aria-label="Позиция в главе" :value="percent"
               :aria-valuetext="Math.round(percent)+'%'" :title="'Прочитано '+Math.round(percent)+'%'" @input="go(+$event.target.value)" :disabled="quiet || !scrollable">
    </div>

    <div class="rv-stage" x-ref="stage">
        <article class="rv-text" id="chapters-container" data-chapter-id="{{ $chapter->id }}" x-ref="text"
                 @click="interact($event)" aria-label="{{ $chapter->title }}">
            {!! $html !!}
        </article>
        <div class="rv-end" x-ref="end">
            <span class="rv-finish-line">Конец главы</span>
            <div class="rv-tools">
                @auth
                    <button type="button" @click="finish()" :disabled="(finished && !saveError) || saving">
                        <i class="fa-solid fa-check"></i>
                        <span x-text="saving ? 'Сохранение…' : saveError ? 'Повторить сохранение' : finished ? 'Прочитано' : 'Отметить прочитанной'"></span>
                    </button>
                    <button type="button" @click="bookmark()" :disabled="bookmarkBusy" :aria-pressed="saved">
                        <svg aria-hidden="true"><use href="#rv-mark"/></svg><span x-text="saved ? 'Убрать закладку' : 'Добавить закладку'"></span>
                    </button>
                    @if($isBetaReader)
                        <button type="button" @click="open('beta')"><i class="fa-regular fa-pen-to-square"></i> Заметка автору</button>
                    @endif
                @endauth
                <button type="button" @click="open('share')"><i class="fa-solid fa-arrow-up-from-bracket"></i> Поделиться</button>
                @unless($isPreview)
                    <button type="button" @click="open('comments')"><i class="fa-regular fa-comment"></i> Комментарии <span x-text="commentCount"></span></button>
                @endunless
            </div>
            @if($images)
                <div class="rv-gallery" aria-label="Иллюстрации главы">
                    @foreach($images as $i => $src)
                        <button type="button" @click="preview($el.firstElementChild.src)">
                            <img src="{{ $src }}" loading="lazy" alt="Иллюстрация {{ $i+1 }}">
                        </button>
                    @endforeach
                </div>
            @endif
            @if($next)
                <a class="rv-continue" href="{{ route('novel.read', [$novel, $next]) }}" wire:navigate @click="finish()">
                    <span>Следующая глава</span> <b>{{ $next->title }}</b> <i class="fa-solid fa-arrow-right"></i>
                </a>
            @else
                <a class="rv-continue" href="{{ route('novel.show', $novel) }}" wire:navigate @click="finish()">
                    <span>{{ $novel->status === 'completed' ? 'Книга прочитана' : 'Вы дочитали до последней главы' }}</span>
                    <b>Вернуться к книге</b> <i class="fa-solid fa-arrow-right"></i>
                </a>
            @endif
        </div>
    </div>

    <button type="button" class="rv-jump rv-up" x-ref="up" x-cloak x-show="!quiet && scrollable && percent > 0.5" @click="go(0,true)" title="В начало главы" aria-label="В начало главы">
        <svg aria-hidden="true"><use href="#rv-up"/></svg>
    </button>
    <button type="button" class="rv-jump rv-down" x-ref="down" x-cloak x-show="!quiet && scrollable && percent < 99.5" @click="go(100,true)" title="В конец главы" aria-label="В конец главы">
        <svg aria-hidden="true"><use href="#rv-up"/></svg>
    </button>
    <aside class="rv-guide" x-ref="guide" x-show="guide && !quiet && !pinned" x-cloak aria-label="Помощница">
        <button type="button" title="Скрыть помощницу" aria-label="Скрыть помощницу" @click="toggleGuide()"><svg aria-hidden="true"><use href="#rv-x"/></svg></button>
        <button type="button" class="rv-companion" @click="open('help')" title="Как пользоваться читалкой">
            <span>Глава {{ $index + 1 }} из {{ $contents->count() }}<br><b x-text="hint"></b></span>
            <img src="{{ asset('rurumi/guide.webp') }}" width="312" height="380" alt="Подсказки по чтению">
        </button>
    </aside>
    <footer class="ru-reader-foot rv-bottom" :inert="quiet">
        <nav aria-label="Действия с главой">
            @if($previous)
                <a href="{{ route('novel.read', [$novel,$previous]) }}" wire:navigate rel="prev" title="{{ $previous->title }}">
                    <svg aria-hidden="true"><use href="#rv-prev"/></svg><span>Назад</span>
                </a>
            @else
                <span aria-disabled="true"><svg aria-hidden="true"><use href="#rv-prev"/></svg><span>Назад</span></span>
            @endif
            <button type="button" @click="open('history')" title="Недавно прочитанные главы"><svg aria-hidden="true"><use href="#rv-history"/></svg><span>История</span></button>
            @livewire('chapter-like', ['chapter' => $chapter], key('viewer-like-'.$chapter->id))
            @if($isPreview)
                <button type="button" @click="open('beta')" title="Заметка автору">
                    <svg aria-hidden="true"><use href="#rv-chat"/></svg><span>Заметка</span>
                </button>
            @else
                <button type="button" @click="open('comments')" title="Комментарии к главе">
                    <svg aria-hidden="true"><use href="#rv-chat"/></svg><span><span class="rv-desktop-label">Комментарии</span><span class="rv-mobile-label">Обсудить</span><small x-show="commentCount" x-text="' ('+commentCount+')'"></small></span>
                </button>
            @endif
            @if($next)
                <a class="rv-next" href="{{ route('novel.read', [$novel,$next]) }}" wire:navigate rel="next" title="{{ $next->title }}" @click="if (!scrollable || percent > 90) finish()">
                    <span>Далее</span><svg aria-hidden="true"><use href="#rv-prev"/></svg>
                </a>
            @else
                <span class="rv-next" aria-disabled="true"><span>Далее</span><svg aria-hidden="true"><use href="#rv-prev"/></svg></span>
            @endif
        </nav>
    </footer>
    <button class="rv-restore" type="button" x-cloak x-show="quiet" @click="focusMode(false)" aria-label="Вернуть панели" title="Вернуть панели">
        <svg aria-hidden="true"><use href="#rv-gear"/></svg>
    </button>
    <button type="button" class="rv-selection" x-show="selection" x-cloak :style="{ top: bubbleY+'px', left: bubbleX+'px' }" @pointerdown.prevent @click="correct()">Сообщить об опечатке</button>
    <div role="status" x-ref="toast" class="rv-toast" x-show="message" x-cloak x-text="message"></div>
    @include('novel.reader.contents')
    @include('novel.reader.panels')
</div>
@endsection
