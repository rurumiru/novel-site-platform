@extends('layouts.app')
@section('title', $user->name)
@section('content')
@php
    $roles = ['owner'=>'Руководство','super_admin'=>'Администратор','deputy_admin'=>'Зам. администратора',
        'moderator'=>'Модератор','editor'=>'Редактор','author'=>'Автор'];
    $labels = array_intersect_key($roles, $user->roles->keyBy('name')->all());
    if ($isAuthor) $labels['author'] = 'Автор';
    $link = fn($params = []) => route('users.show', [$user->id, ...$params]);
    $banner = $user->banner_image ? $user->banner_url : asset($isAuthor ? 'rurumi/scribe-wide.webp' : 'rurumi/garden-wide.webp');
    $counts = ['Книги'=>$stats->count(),'Главы'=>$stats->sum('published_chapters_count'),
        'Просмотры'=>$stats->sum('views'),'В избранном'=>$stats->sum('favorites_count')];
@endphp
<div class="writer-page">
    <header class="writer-hero">
        @if($banner)<img class="writer-art" src="{{ $banner }}" alt="" fetchpriority="high">@endif
        <div class="writer-face">
            @if($user->avatar)<img src="{{ $user->avatar_url }}" alt="">
            @else{{ $user->initials }}@endif
        </div>
        <div class="writer-name">
            <div>{{ implode(' · ', $labels) ?: 'Читатель' }}</div>
            <h1>{{ $user->name }}</h1>
            <p>@if($user->username)<span>{{ '@'.$user->username }}</span>@endif
            @if($user->created_at)<span>На сайте с {{ $user->created_at->format('d.m.Y') }}</span>@endif</p>
        </div>
        <div class="writer-actions">
            @if(auth()->id() === $user->id)
                <a href="{{ route('profile.settings') }}" wire:navigate><i class="fa-solid fa-gear"></i>Настройки</a>
            @else
                <a href="{{ route('messages.user', $user->id) }}"><i class="fa-regular fa-envelope"></i>Написать</a>
            @endif
            @if($user->social_link && preg_match('~^https?://~i',$user->social_link))
                <a href="{{ $user->social_link }}" target="_blank" rel="nofollow noopener">Контакты <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
            @endif
            @if($user->is_donation_link_approved && preg_match('~^https?://~i',$user->donation_link ?? ''))
                <a href="{{ $user->donation_link }}" target="_blank" rel="nofollow noopener"><i class="fa-regular fa-heart"></i>Поддержать</a>
            @endif
        </div>
    </header>
    @if($user->bio)<div class="writer-bio">{{ $user->bio }}</div>@endif
    @if($isAuthor)
        <dl class="writer-counts">
            @foreach($counts as $label=>$value)
                <div><dt>{{ $label }}</dt><dd>{{ number_format($value, 0, ',', ' ') }}</dd></div>
            @endforeach
        </dl>
        <div class="writer-tools" id="works">
            <nav aria-label="Публикации автора">
                <a href="{{ $link() }}" wire:navigate @if($tab==='books') aria-current="page" @endif>Книги</a>
                <a href="{{ $link(['tab'=>'updates']) }}" wire:navigate @if($tab==='updates') aria-current="page" @endif>Новые главы</a>
            </nav>
            @if($tab==='books' && $stats->count()>1)
                <form method="get" action="{{ $link() }}">
                    <select name="status" aria-label="Статус книги" onchange="this.form.requestSubmit()">
                        <option value="">Все статусы</option>
                        @foreach($statuses as $key=>$label)<option value="{{ $key }}" @selected($key===$status)>{{ $label }}</option>@endforeach
                    </select>
                    <select name="sort" aria-label="Сортировка книг" onchange="this.form.requestSubmit()">
                        <option value="new">Сначала новые</option><option value="popular" @selected($sort==='popular')>По просмотрам</option>
                    </select>
                    <noscript><button>Применить</button></noscript>
                </form>
            @endif
        </div>
        @if($items->isEmpty())
            <div class="writer-empty">
                @if($status)Книг с таким статусом пока нет. <a href="{{ $link() }}">Показать все</a>
                @else{{ $tab==='books' ? 'Автор пока не опубликовал книг.' : 'Опубликованных глав пока нет.' }}@endif
            </div>
        @elseif($tab==='books')
            <div class="library-grid">
                @foreach($items as $novel) @include('partials.catalog-book',['prefix'=>'author']) @endforeach
            </div>
        @else
            <section class="writer-updates" aria-label="Новые главы">
                @foreach($items as $chapter)
                    <a href="{{ route('novel.read',[$chapter->novel_id,$chapter->id]) }}" wire:navigate>
                        <x-eriiba.cover :novel="$chapter->novel" :author="$user->name"/>
                        <div><small>{{ $chapter->novel->title }}</small><strong>{{ $chapter->title }}</strong></div>
                        @if($chapter->is_locked)<i class="fa-solid fa-lock" aria-label="Закрытая глава"></i>@endif
                        <time>{{ ($chapter->published_at ?? $chapter->created_at)?->format('d.m.Y') }}</time>
                        <i class="fa-solid fa-chevron-right"></i>
                    </a>
                @endforeach
            </section>
        @endif
        @if($items->hasPages()){{ $items->links('partials.book-pages') }}@endif
    @else
        <section class="reader-public">
            <div class="ra-heading">
                <h2>Обзоры читателя <small>{{ $reviews->total() }}</small></h2>
                @if(auth()->id()===$user->id)
                    <a href="{{ route('reviews.create') }}" wire:navigate><i class="fa-solid fa-pen"></i> Написать обзор</a>
                @endif
            </div>
            @forelse($reviews as $review)
                <a class="reader-review" href="{{ route('reviews.show',$review) }}" wire:navigate>
                    @if($review->novel)<x-eriiba.cover :novel="$review->novel"/>@else<span class="ra-quote"><i class="fa-solid fa-quote-left"></i></span>@endif
                    <div>
                        <small>{{ $review->novel?->title ?: 'Обзор' }} · {{ $review->created_at?->format('d.m.Y') }}</small>
                        <h3>{{ $review->title }}</h3>
                        <p>{{ \App\Services\ReviewContent::excerpt($review->body,220) }}</p>
                    </div>
                    <i class="fa-solid fa-chevron-right"></i>
                </a>
            @empty
                <div class="writer-empty">Опубликованных обзоров пока нет. <a wire:navigate href="{{ route('reviews.index') }}">Читать обзоры сообщества</a></div>
            @endforelse
            {{ $reviews->links('partials.book-pages') }}
        </section>
    @endif
</div>
@endsection
