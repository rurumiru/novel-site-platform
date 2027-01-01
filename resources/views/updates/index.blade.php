@extends('layouts.app')
@section('title', 'Обновления')
@section('content')
<div class="eri-page new-chapters">
    <header class="section-bar">
        <h1>Обновления</h1>
        <form action="{{ route('updates') }}" class="feed-search">
            <label><input type="search" name="q" value="{{ $term }}" maxlength="120" placeholder="Книга или глава" aria-label="Поиск глав">
                <button aria-label="Искать"><i class="fa-solid fa-magnifying-glass"></i></button></label>
            <label><input type="checkbox" name="free" value="1" @checked($free) onchange="this.form.requestSubmit()"> Бесплатные</label>
        </form>
    </header>
    @if($chapters->count())
        @include('partials.chapter-feed', ['home' => false])
        {{ $chapters->links('partials.book-pages') }}
    @else
        @include('partials.reader-empty',['headline'=>'Нет обновлений','hint'=>'Попробуйте изменить запрос или загляните в каталог.','resetUrl'=>route('updates')])
    @endif
</div>
@endsection
