@extends('layouts.app')
@section('title',($section?->name ?? 'Форум').' — Rurumi')
@section('content')
@php
    $home = route('forum.index');
    $here = $section ? route('forum.sections.show', $section) : $home;
    $link = fn ($params) => $here.'?'.http_build_query(array_filter(array_replace(['tab'=>$tab,'sort'=>$sort,'tag'=>$tag,'q'=>$search], $params), fn ($v) => $v !== null && $v !== '')).'#topics';
@endphp
<div class="journal board">
    @if($section)
        <nav class="journal-trail"><a href="{{ $home }}" wire:navigate><i class="fa-solid fa-arrow-left"></i>Форум</a>
            <i class="fa-solid fa-angle-right"></i>{{ $section->category->name }}</nav>
    @endif
    <header class="journal-top">
        <h1>{{ $section?->name ?? 'Форум' }}</h1>
        @if($write)
            <a class="ink-btn" href="{{ route('forum.threads.create',$write) }}"><i class="fa-solid fa-pen-to-square"></i> Создать тему</a>
        @endif
    </header>
    @if($section && !$write && auth()->check())
        <p class="journal-results">Создание тем в этом разделе ограничено. Вы можете читать обсуждения.</p>
    @endif
    <div class="journal-grid">
        <div id="topics">
            <label class="board-switch">
                <i class="fa-solid fa-layer-group"></i>
                <select aria-label="Раздел форума" onchange="location.href=this.value">
                    <option value="{{ $home }}">Все разделы</option>
                    @foreach($sections->groupBy('category.name') as $group=>$rows)
                        <optgroup label="{{ $group }}">@foreach($rows as $item)
                            <option value="{{ route('forum.sections.show',$item) }}" @selected($item->is($section))>{{ $item->name }} ({{ $item->threads_count }})</option>
                        @endforeach</optgroup>
                    @endforeach
                </select>
            </label>
            <nav class="journal-tabs" aria-label="Темы форума">
                @foreach($filters as $key=>$label)
                    <a href="{{ $link(['tab'=>$key]) }}" @if($tab===$key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <form method="get" action="{{ $here }}#topics" class="board-find">
                <input type="hidden" name="tab" value="{{ $tab }}">
                @if($tag)<input type="hidden" name="tag" value="{{ $tag }}">@endif
                <label>
                    <input type="search" name="q" maxlength="100" placeholder="Поиск по форуму" title="Тема, автор, книга или тег" value="{{ $search }}" aria-label="Поиск по форуму">
                    <button aria-label="Найти"><i class="fa-solid fa-magnifying-glass"></i></button>
                </label>
                <select name="sort" aria-label="Сортировка" onchange="this.form.requestSubmit()">
                    <option value="active">Активные</option>
                    <option value="new" @selected($sort==='new')>Новые</option>
                    <option value="popular" @selected($sort==='popular')>Обсуждаемые</option>
                </select>
            </form>
            @if($tag || $search !== '')
                <div class="board-tags">
                    @if($tag)<a href="{{ $link(['tag'=>null]) }}">#{{ $tag }} <i class="fa-solid fa-xmark"></i></a>@endif
                    @if($search !== '')<a href="{{ $link(['q'=>null]) }}">«{{ $search }}» <i class="fa-solid fa-xmark"></i></a>@endif
                    <span>Найдено тем — {{ $threads->total() }}</span>
                </div>
            @endif
            <section class="board-list" aria-label="Список тем">
                @forelse($threads as $topic)
                    <article @class(['board-row','pinned'=>$topic->is_pinned])>
                        <a class="board-thumb" href="{{ $topic->url() }}" aria-label="{{ $topic->title }}" tabindex="-1">
                            @if($topic->novel)
                                <x-eriiba.cover :novel="$topic->novel" />
                            @else
                                <i class="{{ $topic->is_pinned?'fa-solid fa-bullhorn':$topic->section->icon }}"></i>
                            @endif
                        </a>
                        <div>
                            <div class="journal-kind">
                                @if($topic->is_pinned)<b><i class="fa-solid fa-thumbtack"></i> Закреплено</b>@endif
                                <a href="{{ route('forum.sections.show',$topic->section) }}">{{ $topic->section->name }}</a>
                                @if($topic->is_locked)<i class="fa-solid fa-lock" title="Тема закрыта"></i>@endif
                                @if($topic->visibility!=='public')<i class="fa-solid fa-user-lock" title="Ограниченный доступ"></i>@endif
                                @foreach($topic->tags->take(2) as $label)
                                    <a class="board-label" href="{{ $link(['tag'=>$label->name]) }}">#{{ $label->name }}</a>
                                @endforeach
                            </div>
                            <h2><a href="{{ $topic->url() }}">{{ $topic->title }}</a></h2>
                            <div class="journal-meta">
                                @if($topic->author)<a href="{{ route('users.show',$topic->author) }}" wire:navigate>{{ $topic->author->name }}</a>@endif
                                <time title="Последняя активность {{ $topic->last_post_at?->format('d.m.Y H:i') }}">{{ $topic->last_post_at?->diffForHumans() }}</time>
                                <span title="Просмотры"><i class="fa-regular fa-eye"></i>{{ $topic->views_count }}</span>
                                @if($topic->reactions_count)<span title="Реакции"><i class="fa-regular fa-heart"></i>{{ $topic->reactions_count }}</span>@endif
                            </div>
                        </div>
                        <a class="board-tally" href="{{ $topic->url() }}#discussion" aria-label="Ответов {{ $topic->reply_count }}">
                            <i class="fa-regular fa-comment-dots"></i>{{ $topic->reply_count }}
                        </a>
                    </article>
                @empty
                    <div class="journal-empty"><i class="fa-regular fa-comments"></i>
                        <h2>{{ $tag || $search ? 'Ничего не найдено' : match($tab){'following'=>'Вы пока не подписаны на темы','mine'=>'Здесь пока нет ваших тем','unanswered'=>'Нет тем без ответа', default=>'В этом разделе пока нет тем'} }}</h2>
                        <a href="{{ $home }}" class="ink-btn outline">Все темы</a>
                    </div>
                @endforelse
            </section>
            @include('forum.partials.pages',['pager'=>$threads])
        </div>
        <aside class="journal-rail">
            <section class="board-sections">
                <h2>Разделы</h2>
                <div>
                    <a href="{{ $home }}" @if(!$section) aria-current="page" @endif><i class="fa-solid fa-layer-group"></i>Все разделы <span>{{ $sections->sum('threads_count') }}</span></a>
                    @foreach($sections->groupBy('category.name') as $group=>$rows)
                        <h3>{{ $group }}</h3>
                        @foreach($rows as $item)
                            <a href="{{ route('forum.sections.show',$item) }}" @if($item->is($section)) aria-current="page" @endif>
                                <i class="{{ $item->icon }}"></i>{{ $item->name }}<span>{{ $item->threads_count }}</span>
                            </a>
                        @endforeach
                    @endforeach
                </div>
            </section>
            @include('forum.partials.related',['items'=>$hot,'caption'=>'Сейчас обсуждают'])
            @can('viewAny',\App\Forum\Models\Report::class)
                <a class="journal-shortcut" href="{{ route('forum.moderation.reports') }}"><i class="fa-regular fa-flag"></i> Жалобы <i class="fa-solid fa-angle-right"></i></a>
            @endcan
        </aside>
    </div>
</div>
@endsection
