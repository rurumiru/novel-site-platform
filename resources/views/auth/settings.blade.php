@extends('layouts.app')
@section('title','Настройки')
@section('content')
<div class="ra">
    @include('partials.reader-nav')
    <header class="ra-tools">
        <h1>Настройки</h1>
        <a class="ra-external" href="{{ route('users.show',$user) }}" wire:navigate>Публичный профиль <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
    </header>
    <div class="ra-settings">
        <nav class="ra-account" aria-label="Разделы настроек">
            @foreach(['appearance'=>['Изображения','image'],'personal'=>['Личные данные','user'],'age-info'=>['Возраст и пол','calendar'],'links'=>['Ссылки','link'],'theme-choice'=>['Оформление','circle-half-stroke'],'mail'=>['Электронная почта','envelope'],'security'=>['Пароль','lock']] as $id=>[$label,$icon])
                <a href="#{{ $id }}"><i class="fa-solid fa-{{ $icon }}"></i>{{ $label }}</a>
            @endforeach
        </nav>
        @include('partials.profile-settings')
    </div>
</div>
@endsection
