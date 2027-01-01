@extends('layouts.app')
@section('title','Рейтинги')
@section('content')
@php
    $sorts = ['views'=>'Просмотры','rating'=>'Оценки','subs'=>'Подписчики'];
    $periods = ['all'=>'Всё время','month'=>'30 дней','week'=>'7 дней'];
    $icon = ['views'=>'fa-regular fa-eye','rating'=>'fa-solid fa-star','subs'=>'fa-regular fa-user'][$sort];
@endphp
<div class="eri-page charts">
    <header class="section-bar">
        <h1>Рейтинги</h1>
        <nav class="chart-types" aria-label="Сортировка рейтинга">
            @foreach($sorts as $key=>$name)
                <a href="{{ route('rankings',['sort'=>$key]) }}" wire:navigate @if($key===$sort) aria-current="page" @endif>{{ $name }}</a>
            @endforeach
        </nav>
    </header>
    @if($sort==='views')
        <nav class="chart-period" aria-label="Период">
            @foreach($periods as $key=>$name)
                <a href="{{ route('rankings',['sort'=>$sort,'period'=>$key]) }}" wire:navigate @if($key===$period) aria-current="page" @endif>{{ $name }}</a>
            @endforeach
        </nav>
    @endif
    <ol class="chart-list {{ $novels->onFirstPage() && $novels->count()>=3 ? 'has-leaders' : '' }}" start="{{ $novels->firstItem() ?? 1 }}">
        @forelse($novels as $novel)
            @php
                $rank=$novels->firstItem()+$loop->index;
                $metric=match($sort) {
                    'views'=>number_format($novel->views_period ?? $novel->views ?? 0,0,',',' '),
                    'subs'=>number_format($novel->subs_count,0,',',' '),
                    default=>$novel->ratings_avg_score===null ? 'Нет оценок' : number_format($novel->ratings_avg_score,2,',',' ')
                };
            @endphp
            <li>
                <a href="{{ route('novel.show',$novel) }}" wire:navigate>
                    <em>{{ $rank }}</em>
                    <x-eriiba.cover :novel="$novel"/>
                    <div class="chart-info">
                        <small>{{ $novel->genres->first()?->name ?? 'Новелла' }} · {{ $novel->published_chapters_count }} гл.</small>
                        <h2>{{ $novel->title }}</h2>
                        <span>{{ $novel->author_name ?: $novel->publisher?->name }}</span>
                    </div>
                    <strong><i class="{{ $icon }}" aria-hidden="true"></i> {{ $metric }}</strong>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </li>
        @empty
            <li>Книг пока нет.</li>
        @endforelse
    </ol>
    {{ $novels->links('partials.book-pages') }}
</div>
@endsection
