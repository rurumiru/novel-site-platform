@extends('layouts.app')
@php
    $editing = $post->exists;
    $live = $editing && $post->is_published;
    $back = $editing ? $post->url : route('blog.index');
    $heading = $editing ? 'Редактирование записи' : 'Новая запись';
    $category = old('category', $post->section);
@endphp
@section('title',$heading.' — Блог Rurumi')
@section('content')
<div class="journal review-studio dispatch-studio">
    <nav class="journal-trail" aria-label="Блог">
        <a href="{{ $back }}" wire:navigate><i class="fa-solid fa-arrow-left"></i>{{ $editing?'К записи':'Блог Rurumi' }}</a>
        <i class="fa-solid fa-angle-right"></i><a wire:navigate href="{{ route('blog.index',['tab'=>'drafts']) }}">Черновики</a>
    </nav>
    <form method="POST" action="{{ $editing ? route('blog.update',$post->slug) : route('blog.store') }}"
          data-blog-editor data-preview="{{ route('blog.preview') }}" data-image="{{ route('blog.image') }}" enctype="multipart/form-data">
        @csrf
        @if($editing)
            @method('PATCH')
            <input type="hidden" name="body_unchanged" value="{{ old('body_unchanged','1') }}">
        @endif
        <header class="journal-top">
            <h1>{{ $heading }}</h1>
            <button type="button" class="ink-btn outline" data-open-preview disabled><i class="fa-regular fa-eye"></i> Предпросмотр</button>
        </header>
        @if($errors->any())
            <div class="journal-flash" role="alert">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                <p>Если вы выбирали файл обложки, прикрепите его заново.</p>
            </div>
        @endif
        <div class="journal-grid">
            @include('partials.publication-editor',['publicationTitle'=>$post->title,'subject'=>'записи','placeholder'=>'Начните с главного. О чём вы хотите рассказать читателям?'])
            <aside class="journal-rail studio-settings">
                <section>
                    <h2>Публикация</h2>
                    <div class="studio-panel">
                        <div x-data="{section:@js($category)}">
                            <label for="blog-section">Рубрика</label>
                            <select name="category" id="blog-section" x-model="section">
                                @foreach(\App\Models\Post::CATEGORIES as $value=>$label)
                                    <option value="{{ $value }}" @selected($category===$value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p x-cloak x-show="section==='recruitment'">После публикации запись появится в вакансиях с кнопкой отклика.</p>
                        </div>
                        <div class="dispatch-upload">
                            <b>Обложка</b>
                            <img data-cover-thumb @if($post->image_url) src="{{ $post->image_url }}" @else hidden @endif alt="Обложка записи">
                            <input type="hidden" name="remove_cover" value="{{ old('remove_cover','0') }}">
                            <div>
                                <label class="ink-btn outline">
                                    <i class="fa-regular fa-image"></i> <span data-cover-label>Выбрать обложку</span>
                                    <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="sr-only">
                                </label>
                                <button type="button" class="ink-btn outline" data-remove-cover aria-label="Убрать обложку" title="Убрать обложку" hidden><i class="fa-regular fa-trash-can"></i></button>
                            </div>
                            <small>JPG, PNG или WebP до 5 МБ</small>
                        </div>
                        <label><input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned',$post->is_pinned))> Закрепить в ленте</label>
                        <div class="studio-commit">
                            <button type="submit" name="intent" value="publish" class="ink-btn">
                                <i class="fa-solid fa-{{ $live?'check':'arrow-up-from-bracket' }}"></i> {{ $live?'Сохранить изменения':'Опубликовать' }}
                            </button>
                            <button type="submit" name="intent" value="draft" class="ink-btn outline" @if($live) data-confirm="Снять запись с публикации? Комментарии и отклики сохранятся." @endif>
                                <i class="fa-regular fa-{{ $live?'eye-slash':'floppy-disk' }}"></i> {{ $live?'Снять с публикации':'Сохранить черновик' }}
                            </button>
                        </div>
                        <p>{{ $live?'Читатели увидят изменения сразу после сохранения.':'Черновики видны только редакции.' }}</p>
                    </div>
                </section>
                <div data-problem role="alert" hidden></div>
            </aside>
        </div>
    </form>
    @include('partials.publication-dialogs')
</div>
@endsection
