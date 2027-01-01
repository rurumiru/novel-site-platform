@extends('layouts.app')
@section('title',$thread->title.' — Форум Rurumi')
@section('content')
@php
    $path = [$section, $thread->slug];
    $sectionUrl = route('forum.sections.show',$section);
    $login = route('login',['forumTopic'=>$thread->id]);
@endphp
<div class="journal journal-detail board" x-data="forumTopic(@js($isSubscribed), @js(route('forum.threads.subscribe',$path)), @js(route('forum.posts.store',$path)), @js(route('forum.reply-preview')))">
    <nav class="journal-trail" aria-label="Форум">
        <a href="{{ route('forum.index') }}"><i class="fa-solid fa-arrow-left"></i>Форум</a>
        <i class="fa-solid fa-angle-right"></i><a href="{{ $sectionUrl }}">{{ $section->name }}</a>
    </nav>
    <div class="journal-grid">
        <div>
            <article class="journal-article">
                <header>
                    @if($thread->is_pinned || $thread->visibility!=='public' || $thread->is_locked)
                        <div class="journal-kind">
                            @if($thread->is_pinned)<b>Закреплено</b>@endif
                            @if($thread->is_locked)<span><i class="fa-solid fa-lock"></i> Закрыто</span>@endif
                            @if($thread->visibility!=='public')<span><i class="fa-solid fa-user-lock"></i> Ограниченный доступ</span>@endif
                        </div>
                    @endif
                    <h1>{{ $thread->title }}</h1>
                    <div class="journal-by">
                        @if($thread->author)
                            <a class="journal-identity" wire:navigate href="{{ route('users.show',$thread->author) }}">
                                @include('partials.author-avatar',['user'=>$thread->author])<b>{{ $thread->author->name }}</b>
                            </a>
                        @endif
                        <time>{{ $thread->created_at->format('d.m.Y · H:i') }}</time>
                        <span title="Просмотры"><i class="fa-regular fa-eye"></i> {{ $thread->views_count }}</span>
                        <a href="#discussion"><i class="fa-regular fa-comment"></i> {{ $thread->reply_count }}</a>
                    </div>
                    @auth
                        <div class="journal-manage">
                            @can('update',$thread)
                                <a href="{{ route('forum.threads.edit',$path) }}"><i class="fa-regular fa-pen-to-square"></i> Изменить</a>
                            @endcan
                            @can('pin',\App\Forum\Models\Thread::class)
                                <form action="{{ route('forum.threads.pin',$path) }}" method="post">@csrf
                                    <button><i class="fa-solid fa-thumbtack"></i>{{ $thread->is_pinned?'Открепить':'Закрепить' }}</button>
                                </form>
                                <form action="{{ route('forum.threads.lock',$path) }}" method="post">@csrf
                                    <button><i class="fa-solid fa-lock{{ $thread->is_locked?'-open':'' }}"></i>{{ $thread->is_locked?'Открыть':'Закрыть' }}</button>
                                </form>
                            @endcan
                            @can('delete',$thread)
                                <button @click="removeItem(@js(route('forum.threads.destroy',$path)),true)"><i class="fa-regular fa-trash-can"></i> Удалить</button>
                            @endcan
                        </div>
                    @endauth
                </header>
                @if($thread->novel)
                    <a class="board-inline-book" href="{{ $thread->chapter ? route('novel.read',[$thread->novel_id,$thread->chapter_id]) : route('novel.show',$thread->novel_id) }}">
                        <x-eriiba.cover :novel="$thread->novel" />
                        <span>{{ $thread->novel->title }}@if($thread->chapter)<small>{{ $thread->chapter->title }}</small>@endif</span>
                        <i class="fa-solid fa-angle-right"></i>
                    </a>
                @endif
                <div class="essay" @click="if($event.target.tagName==='IMG'){$event.preventDefault();$refs.photo.src=$event.target.src;$refs.zoom.showModal()}">{!! $body !!}</div>
                <dialog class="journal-zoom" x-ref="zoom" aria-label="Иллюстрация" @click="$refs.zoom.close()">
                    <img x-ref="photo" alt="Иллюстрация темы">
                    <button aria-label="Закрыть"><i class="fa-solid fa-xmark"></i></button>
                </dialog>
                @if($thread->tags->count())
                    <div class="board-tags">@foreach($thread->tags as $tag)
                        <a href="{{ route('forum.index',['tag'=>$tag->name]) }}">#{{ $tag->name }}</a>
                    @endforeach</div>
                @endif
                <div class="journal-actions">
                    @include('forum.partials.reaction',['item'=>$thread,'main'=>true])
                    @auth
                        <button class="ink-btn outline" @click="subscribe()" :disabled="submitting" :aria-pressed="subscribed">
                            <i class="fa-regular" :class="subscribed?'fa-bell-slash':'fa-bell'"></i>
                            <span x-text="subscribed?'Отписаться':'Подписаться'"></span>
                        </button>
                    @else
                        <a class="ink-btn outline" href="{{ $login }}"><i class="fa-regular fa-bell"></i> Подписаться</a>
                    @endauth
                    <button class="ink-btn outline" aria-label="Поделиться" title="Поделиться" @click="$refs.share.showModal()"><i class="fa-solid fa-arrow-up-from-bracket"></i></button>
                    @auth
                        @if(auth()->id() !== $thread->user_id)
                            <button class="journal-report" @click="report(@js(route('forum.threads.report',$thread->slug)))"><i class="fa-regular fa-flag"></i> Жалоба</button>
                        @endif
                    @endauth
                </div>
            </article>
            <section id="discussion" class="talk talk-book">
                <div class="talk-head">
                    <h2>Ответы <span>{{ $thread->reply_count }}</span></h2>
                    @if($canReply)
                        <button class="talk-write" @click="write()"><i class="fa-regular fa-pen-to-square"></i> Ответить</button>
                    @elseif($thread->is_locked)
                        <span><i class="fa-solid fa-lock"></i> Тема закрыта</span>
                    @elseif(!auth()->check())
                        <a class="talk-write" href="{{ $login }}">Войти и ответить</a>
                    @else
                        <span>Только чтение</span>
                    @endif
                </div>
                @if($posts->count())
                    <div class="talk-controls">
                        @if($posts->getCollection()->contains(fn ($post) => $post->replies->isNotEmpty()))
                            <button class="talk-expand" @click="expandAll()" :aria-expanded="expanded">
                                <i class="fa-solid" :class="expanded?'fa-chevron-up':'fa-chevron-down'"></i><span x-text="expanded?'Свернуть':'Развернуть'"></span>
                            </button>
                        @else <span></span> @endif
                        <div>
                            @foreach(['old'=>'Сначала старые','new'=>'Новые','best'=>'Лучшие'] as $value=>$label)
                                <a href="{{ $thread->url() }}?sort={{ $value }}#discussion" @if($value===$sort) aria-current="true" @endif>
                                    @if($value===$sort)<i class="fa-solid fa-check"></i>@endif{{ $label }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                    @foreach($posts as $post)
                        @include('forum.partials.post',['depth'=>0])
                    @endforeach
                @else
                    <p class="board-empty">{{ $thread->is_locked?'В этой теме нет ответов.':'Пока никто не ответил.' }}</p>
                @endif
            </section>
            @include('forum.partials.pages',['pager'=>$posts])
            <div class="board-end"><a href="{{ $sectionUrl }}"><i class="fa-solid fa-list"></i> К темам раздела</a>
                <a href="#content">Наверх <i class="fa-solid fa-arrow-up"></i></a>
            </div>
        </div>
        <aside class="journal-rail">
            @if($thread->novel)
                <section class="journal-book board-book">
                    <h2>Обсуждаем книгу</h2>
                    <div>
                        <a href="{{ route('novel.show',$thread->novel_id) }}">
                            <x-eriiba.cover :novel="$thread->novel" />
                            <span><b>{{ $thread->novel->title }}</b><small>{{ $thread->novel->publisher?->name }}</small></span>
                        </a>
                        @if($thread->chapter)
                            <a class="ink-btn" href="{{ route('novel.read',[$thread->novel_id,$thread->chapter_id]) }}"><i class="fa-solid fa-book-open"></i> {{ $thread->chapter->title }}</a>
                        @else
                            <a class="ink-btn" href="{{ route('novel.show',$thread->novel_id) }}">К новелле <i class="fa-solid fa-arrow-right"></i></a>
                        @endif
                    </div>
                </section>
            @endif
            @include('forum.partials.related',['items'=>$related,'caption'=>'Другие обсуждения'])
        </aside>
    </div>
    <dialog x-ref="share" aria-label="Поделиться" class="journal-dialog" @click.self="$refs.share.close()">
        <div><button class="journal-close" @click="$refs.share.close()" aria-label="Закрыть"><i class="fa-solid fa-xmark"></i></button>
            <h2>Поделиться темой</h2><p>{{ $thread->title }}</p>
            <x-share-buttons :url="$thread->url()" :title="$thread->title"/>
        </div>
    </dialog>
    @auth
        @if($canReply) @include('forum.partials.reply-form') @endif
        @include('forum.partials.dialogs')
    @endauth
    <div class="board-toast" x-show="notice" x-cloak x-text="notice" role="status"></div>
</div>
@endsection
