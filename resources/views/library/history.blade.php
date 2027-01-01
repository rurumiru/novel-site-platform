@extends('layouts.app')
@section('title','История чтения')
@section('content')
<div class="ra">
    @include('partials.reader-nav')
    <header class="ra-tools">
        <h1>История чтения</h1>
        <form class="ra-query" action="{{ route('history') }}">
            <label>
                <input type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Книга или глава" aria-label="Поиск по истории">
                <button aria-label="Искать"><i class="fa-solid fa-magnifying-glass"></i></button>
            </label>
            <select name="days" aria-label="Период" onchange="this.form.requestSubmit()">
                @foreach([0=>'За всё время',7=>'За неделю',30=>'За 30 дней',90=>'За 90 дней'] as $value=>$label)
                    <option value="{{ $value }}" @selected($value===$period)>{{ $label }}</option>
                @endforeach
            </select>
        </form>
    </header>
    @if($items->count())
        <p class="ra-hint">Последний визит по каждой главе · UTC{{ now()->format('P') }}</p>
        @foreach($items->getCollection()->groupBy(fn($entry)=>$entry->updated_at->toDateString()) as $day=>$entries)
            @php $date=$entries->first()->updated_at->locale('ru'); @endphp
            <section class="ra-day">
                <h2>{{ $date->isToday() ? 'Сегодня' : ($date->isYesterday() ? 'Вчера' : $date->isoFormat('D MMMM YYYY')) }}
                    @if($date->isToday() || $date->isYesterday())<small>{{ $date->isoFormat('D MMMM') }}</small>@endif
                </h2>
                @foreach($entries as $entry)
                    @php $url=route('novel.read',[$entry->novel_id,$entry->chapter_id]); @endphp
                    <article class="ra-visit">
                        <time datetime="{{ $entry->updated_at->toAtomString() }}">{{ $entry->updated_at->format('H:i') }}</time>
                        <a class="ra-cover" href="{{ route('novel.show',$entry->novel_id) }}" wire:navigate><x-eriiba.cover :novel="$entry->novel"/></a>
                        <div class="ra-caption">
                            <a class="ra-parent" href="{{ route('novel.show',$entry->novel_id) }}" wire:navigate>{{ $entry->novel->title }}</a>
                            <h3><a wire:navigate href="{{ $url }}">{{ $entry->chapter->title }}</a></h3>
                        </div>
                        <div class="ra-progress">
                            <progress max="100" value="{{ $entry->percent }}" aria-label="Прогресс главы"></progress>
                            <span>{{ (int)$entry->percent }}%</span>
                        </div>
                        <a class="ra-resume" wire:navigate href="{{ $url }}" aria-label="Открыть главу {{ $entry->chapter->title }}">
                            <i class="fa-solid fa-play"></i><span>{{ $entry->percent>90 ? 'Открыть' : 'Продолжить' }}</span>
                        </a>
                        @include('partials.reader-remove',['kind'=>'history','id'=>$entry->id,'action'=>'Удалить из истории','question'=>'Удалить эту главу из истории и сбросить позицию чтения? Закладки сохранятся.','itemName'=>$entry->chapter->title,'icon'=>'xmark'])
                    </article>
                @endforeach
            </section>
        @endforeach
        {{ $items->links('partials.book-pages') }}
    @elseif($search!=='' || $period || $items->currentPage()>1)
        @include('partials.reader-empty',['headline'=>'Записей не найдено','hint'=>'Попробуйте другой запрос или период.','resetUrl'=>route('history')])
    @else
        @include('partials.reader-empty',['headline'=>'История пока пуста','hint'=>'Откройте главу, и мы сохраним её здесь.'])
    @endif
</div>
@endsection
