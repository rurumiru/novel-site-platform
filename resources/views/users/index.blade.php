@extends('layouts.app')
@section('title','Сообщество')
@section('content')
<div class="writer-page">
    <div class="people-head">
        <h1>Сообщество</h1>
        <form action="{{ route('users.index') }}">
            @if($authors)<input type="hidden" name="authors" value="1">@endif
            <input type="search" name="q" value="{{ $search }}" maxlength="80" placeholder="Имя или псевдоним" aria-label="Поиск пользователей">
            <button type="submit" aria-label="Искать"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
    </div>
    <div class="writer-tools">
        <nav aria-label="Участники">
            <a wire:navigate href="{{ route('users.index',['q'=>$search]) }}" @if(!$authors) aria-current="page" @endif>Все</a>
            <a wire:navigate href="{{ route('users.index',['authors'=>1,'q'=>$search]) }}" @if($authors) aria-current="page" @endif>Авторы</a>
        </nav>
        <span>{{ number_format($users->total(), 0, ',', ' ') }}</span>
    </div>
    @if($users->count())
        <div class="people-grid">
            @foreach($users as $user)
                <a href="{{ route('users.show',$user->id) }}" wire:navigate class="author-line">
                    @include('partials.author-avatar')
                    <div><strong>{{ $user->name }}</strong><small>@if($user->username){{ '@'.$user->username }} · @endif{{ $user->novels_count ? 'Книг · '.$user->novels_count : 'Читатель' }}</small></div>
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
            @endforeach
        </div>
        @if($users->hasPages()){{ $users->links('partials.book-pages') }}@endif
    @else
        <div class="writer-empty">Никого не нашли. <a href="{{ route('users.index') }}" wire:navigate>Сбросить поиск</a></div>
    @endif
</div>
@endsection
