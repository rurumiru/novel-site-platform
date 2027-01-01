@extends('layouts.app')
@section('title','Мой профиль')
@section('content')
@php
    $legacy = [
        'settings'=>route('profile.settings'),'age-info'=>route('profile.settings').'#age-info',
        'favorites'=>route('library',['shelf'=>'favorites']),'history'=>route('history'),
    ];
    foreach (['purchases','requests','transactions'] as $name) $legacy[$name]=route('profile',['section'=>$name]);
@endphp
<div class="ra" x-data="{ oldLinks: @js($legacy), go(){const url=this.oldLinks[location.hash.slice(1)]; if(typeof url==='string') location.replace(url)} }"
     x-init="go()" @hashchange.window="go()">
    @include('partials.reader-nav')
    <header class="writer-hero ra-hero">
        <img class="writer-art" src="{{ $user->banner_url ?: asset('rurumi/garden-wide.webp') }}" alt="">
        <a class="writer-face" href="{{ route('profile.settings') }}" wire:navigate aria-label="Изменить аватар">
            @if($user->avatar)<img src="{{ $user->avatar_url }}" alt="">@else{{ $user->initials }}@endif
        </a>
        <div class="writer-name">
            <div>{{ $isAuthor ? 'Автор' : 'Читатель' }} @if($user->hasVerifiedEmail())<i class="fa-solid fa-circle-check" title="Почта подтверждена"></i>@endif</div>
            <h1>{{ $user->name }}</h1>
            <p>@if($user->username)<span>{{ '@'.$user->username }}</span>@endif
            @if($user->created_at)<span>На сайте с {{ $user->created_at->format('d.m.Y') }}</span>@endif</p>
        </div>
        <div class="writer-actions">
            <a href="{{ route('profile.settings') }}" wire:navigate><i class="fa-solid fa-pen"></i>Изменить профиль</a>
        </div>
    </header>
    @unless($user->hasVerifiedEmail())
        <a class="ra-notice" href="{{ route('verification.notice') }}">Подтвердите адрес почты <i class="fa-solid fa-arrow-right"></i></a>
    @endunless
    <div class="ra-metrics">
        @foreach(['reading'=>'Читаю','finished'=>'Прочитано','favorites'=>'В избранном','bookmarks'=>'Закладки'] as $key=>$label)
            <a wire:navigate href="{{ route('library',['shelf'=>$key]) }}"><b>{{ number_format($counts[$key],0,',',' ') }}</b>{{ $label }}</a>
        @endforeach
    </div>
    <div class="ra-columns">
        <div class="ra-primary">
            @if($section==='overview')
                <div class="ra-heading">
                    <h2>Продолжить чтение</h2>
                    <a href="{{ route('history') }}" wire:navigate>История <i class="fa-solid fa-chevron-right"></i></a>
                </div>
                @if($recent->isNotEmpty())
                    @foreach($recent as $book)
                        <article class="ra-recent">
                            <a href="{{ route('novel.show',$book) }}" wire:navigate><x-eriiba.cover :novel="$book"/></a>
                            <div>
                                <h3><a href="{{ route('novel.show',$book) }}" wire:navigate>{{ $book->title }}</a></h3>
                                <p>{{ $book->chapter_title }}</p>
                                <div class="ra-progress"><progress aria-label="Прогресс главы" value="{{ $book->percent }}" max="100"></progress><span>{{ (int)$book->percent }}%</span></div>
                            </div>
                            <a class="ra-resume" href="{{ route('novel.read',[$book->id,$book->next_chapter_id ?? $book->chapter_id]) }}" wire:navigate aria-label="Продолжить чтение книги {{ $book->title }}">
                                <i class="fa-solid fa-play"></i><span>{{ $book->next_chapter_id ? 'Дальше' : 'Читать' }}</span>
                            </a>
                        </article>
                    @endforeach
                @else
                    @include('partials.reader-empty',['headline'=>'Пока нет текущих книг','hint'=>'Здесь появятся книги, в которых остались непрочитанные главы.'])
                @endif
                <div class="ra-heading ra-gap">
                    <h2>Избранное</h2>
                    <a href="{{ route('library',['shelf'=>'favorites']) }}" wire:navigate>Все книги <i class="fa-solid fa-chevron-right"></i></a>
                </div>
                @if($saved->count())
                    <div class="ra-strip">
                        @foreach($saved as $book)
                            <a href="{{ route('novel.show',$book) }}" wire:navigate><x-eriiba.cover :novel="$book"/><strong>{{ $book->title }}</strong></a>
                        @endforeach
                    </div>
                @else
                    @include('partials.reader-empty',['headline'=>'Здесь будут любимые книги','hint'=>'Нажмите на сердце рядом с названием книги, чтобы сохранить её.'])
                @endif
            @else
                <a class="ra-back" wire:navigate href="{{ route('profile') }}"><i class="fa-solid fa-arrow-left"></i> Мой профиль</a>
                @switch($section)
                    @case('purchases') @include('partials.profile-purchases') @break
                    @case('transactions') @include('partials.profile-transactions') @break
                    @case('requests') @livewire('profile-requests') @break
                @endswitch
            @endif
        </div>
        <aside class="ra-account">
            <h2>Мой аккаунт</h2>
            <a href="{{ route('profile',['section'=>'transactions']) }}" wire:navigate @if($section==='transactions') aria-current="page" @endif>
                <i class="fa-solid fa-wallet"></i>Баланс <strong>{{ number_format((float)$user->balance,0,',',' ') }} ₽</strong>
            </a>
            <a href="{{ route('profile',['section'=>'purchases']) }}" wire:navigate @if($section==='purchases') aria-current="page" @endif>
                <i class="fa-regular fa-credit-card"></i>Подписки <strong>{{ $subscriptions }}</strong>
            </a>
            <a href="{{ route('users.show',$user) }}" wire:navigate><i class="fa-regular fa-user"></i>Публичный профиль<i class="fa-solid fa-arrow-up-right-from-square"></i></a>
            @if($isAuthor)
                <a href="{{ route('my-novels') }}" wire:navigate><i class="fa-solid fa-pen-nib"></i>Кабинет автора</a>
                <a href="{{ route('profile',['section'=>'requests']) }}" wire:navigate><i class="fa-solid fa-inbox"></i>Заявки</a>
            @endif
            <a href="{{ route('notifications') }}" wire:navigate><i class="fa-regular fa-bell"></i>Уведомления</a>
            <a href="{{ route('support.index') }}" wire:navigate><i class="fa-regular fa-circle-question"></i>Поддержка</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button><i class="fa-solid fa-arrow-right-from-bracket"></i>Выйти</button></form>
        </aside>
    </div>
</div>
@endsection
