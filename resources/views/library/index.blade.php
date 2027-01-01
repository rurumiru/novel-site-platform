@extends('layouts.app')
@section('title','Моя библиотека')
@section('content')
@php $marks = $shelf === 'bookmarks'; @endphp
<div class="ra" x-data="{grid:localStorage.getItem('reader-library') !== 'list',
        view(value){this.grid=value; localStorage.setItem('reader-library', value?'grid':'list')}}">
    @include('partials.reader-nav')
    <header class="ra-tools">
        <h1>Моя библиотека</h1>
        <form method="get" action="{{ route('library') }}" class="ra-query">
            <input type="hidden" name="shelf" value="{{ $shelf }}">
            <label>
                <input type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="{{ $marks ? 'Книга или глава' : 'Название или автор' }}" aria-label="Поиск в библиотеке">
                <button aria-label="Искать"><i class="fa-solid fa-magnifying-glass"></i></button>
            </label>
            <select name="sort" aria-label="Сортировка книг" onchange="this.form.requestSubmit()">
                <option value="recent">Сначала новые</option><option value="title" @selected($sort==='title')>По названию</option>
            </select>
        </form>
    </header>
    <div class="ra-switches">
        <nav class="ra-shelves" aria-label="Полки библиотеки"
             x-init="$nextTick(() => {
                const tab = $el.querySelector('[aria-current]')
                if (tab) $el.scrollLeft = tab.offsetLeft - ($el.clientWidth - tab.offsetWidth) / 2
             })">
            @foreach($shelves as $key=>$name)
                <a href="{{ route('library',array_filter(['shelf'=>$key,'sort'=>$sort==='title'?$sort:null,'q'=>$search])) }}" wire:navigate @if($key===$shelf) aria-current="page" @endif>
                    {{ $name }} <span>{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>
        <div class="mode-switch">
            <button type="button" aria-label="Сетка" :aria-pressed="grid" @click="view(true)"><i class="fa-solid fa-grip"></i></button>
            <button type="button" aria-label="Список" :aria-pressed="!grid" @click="view(false)"><i class="fa-solid fa-list"></i></button>
        </div>
    </div>
    @if($shelf==='paused')<p class="ra-hint">Здесь собраны книги, которые вы не открывали больше 30 дней.</p>@endif
    @if($items->count())
        <section class="ra-library" :class="{'ra-list':!grid}" aria-label="{{ $shelves[$shelf] }}">
            @foreach($items as $item)
                @php
                    $book=$marks ? $item->novel : $item;
                    $chapter=$item->next_chapter_id ?? $item->chapter_id;
                    $bookUrl=route('novel.show',$book);
                    $readUrl=$chapter ? route('novel.read',[$book->id,$chapter,...($marks ? ['bookmark'=>1] : [])]) : $bookUrl;
                    $percent = $marks ? (int)$item->percent : (int)($book->book_percent ?? 0);
                @endphp
                <article class="ra-book">
                    <a class="ra-cover" href="{{ $bookUrl }}" wire:navigate><x-eriiba.cover :novel="$book"/></a>
                    <div class="ra-caption">
                        <small>{{ $marks ? 'Закладка · '.$item->created_at?->format('d.m.Y') : ($book->genres->first()?->name ?? 'Новелла').' · '.$book->published_chapters_count.' гл.' }}</small>
                        <h3><a href="{{ $bookUrl }}" wire:navigate>{{ $book->title }}</a></h3>
                        <p>{{ $marks ? $item->chapter->title : ($book->chapter_title ? ($book->next_chapter_id ? 'Прочитано · ' : '').$book->chapter_title : ($book->author_name ?: $book->publisher?->name)) }}</p>
                        @if($marks && $item->note)<p>{{ $item->note }}</p>@endif
                        @if($chapter)
                            <div class="ra-progress"><progress value="{{ $percent }}" max="100" aria-label="{{ $marks ? 'Позиция в главе' : 'Прогресс книги' }}"></progress><span>{{ $percent }}%</span></div>
                        @endif
                    </div>
                    <div class="ra-book-actions">
                        <a href="{{ $readUrl }}" wire:navigate>
                            <i class="fa-solid fa-{{ $marks ? 'bookmark' : ($chapter ? 'play' : 'book-open') }}"></i>
                            {{ $marks ? 'К закладке' : ($chapter ? ($percent===100 ? 'Открыть' : ($book->next_chapter_id ? 'Дальше' : 'Продолжить')) : 'О книге') }}
                        </a>
                        @if($marks)
                            @include('partials.reader-remove',['kind'=>'bookmarks','id'=>$item->id,'question'=>'Удалить закладку в этой главе?','action'=>'Удалить закладку','itemName'=>$item->chapter->title,'icon'=>'xmark'])
                        @elseif($book->saved_id)
                            @include('partials.reader-remove',['kind'=>'favorites','id'=>$book->id,'question'=>'Убрать книгу из избранного? Прогресс чтения сохранится.','action'=>'Убрать из избранного','itemName'=>$book->title,'icon'=>'heart'])
                        @endif
                    </div>
                </article>
            @endforeach
        </section>
        {{ $items->links('partials.book-pages') }}
    @elseif($search!=='' || $items->currentPage()>1)
        @include('partials.reader-empty',['headline'=>'Ничего не найдено','hint'=>'Проверьте запрос или откройте полку целиком.','resetUrl'=>route('library',['shelf'=>$shelf])])
    @else
        @include('partials.reader-empty',['headline'=>$marks ? 'Закладок пока нет' : 'На этой полке пока нет книг','hint'=>match($shelf){
            'bookmarks'=>'В настройках читалки нажмите «Добавить закладку», чтобы сохранить позицию в главе.',
            'favorites'=>'Нажмите на сердце рядом с названием книги, чтобы добавить её в избранное.',
            'finished'=>'Сюда попадут завершённые книги, когда вы прочитаете все главы.',
            default=>'Выберите книгу в каталоге и откройте первую главу.',
        }])
    @endif
</div>
@endsection
