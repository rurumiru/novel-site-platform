@extends('layouts.app')
@php
    $editing = $thread->exists;
    $back = $editing ? $thread->url() : route('forum.sections.show',$section);
    $heading = $editing ? 'Редактирование темы' : 'Новая тема';
@endphp
@section('title',$heading.' — Форум Rurumi')
@section('content')
<div class="journal review-studio board board-studio">
    <nav class="journal-trail" aria-label="Форум">
        <a href="{{ $back }}" wire:navigate><i class="fa-solid fa-arrow-left"></i>{{ $editing?'К обсуждению':$section->name }}</a>
        <i class="fa-solid fa-angle-right"></i><a href="{{ route('forum.index') }}" wire:navigate>Форум</a>
    </nav>
    <form method="post" action="{{ $editing ? route('forum.threads.update',[$section,$thread->slug]) : route('forum.threads.store',$section) }}"
        data-forum-editor data-preview="{{ route('forum.preview') }}" data-image="{{ route('forum.image') }}">
        @csrf
        <input type="hidden" name="format" value="html">
        @if($editing)
            @method('PUT')
            <input type="hidden" name="body_unchanged" value="{{ old('body_unchanged','1') }}">
        @endif
        <header class="journal-top">
            <h1>{{ $heading }}</h1>
            <button type="button" class="ink-btn outline" data-open-preview disabled><i class="fa-regular fa-eye"></i> Предпросмотр</button>
        </header>
        @if($errors->any())
            <div class="journal-flash" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif
        <div class="journal-grid">
            @include('partials.publication-editor',['publicationTitle'=>$thread->title,'subject'=>'темы','placeholder'=>'Расскажите, что хотите обсудить. Сюжетные подробности можно скрыть под спойлером.'])
            <aside class="journal-rail studio-settings">
                <section>
                    <h2>Публикация</h2>
                    <div class="studio-panel">
                        <div>
                            <label for="board-section">Раздел</label>
                            <select id="board-section" @disabled($editing) onchange="this.form.action=this.value">
                                @if($editing)<option>{{ $section->name }}</option>
                                @else
                                    @foreach($sections->groupBy('category.name') as $group=>$rows)
                                        <optgroup label="{{ $group }}">@foreach($rows as $item)
                                            <option value="{{ route('forum.threads.store',$item) }}" @selected($item->is($section))>{{ $item->name }}</option>
                                        @endforeach</optgroup>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div class="studio-picker" x-data="forumBook(@js(route('forum.chapters')), @js((int) old('chapter_id',$thread->chapter_id)), @js(route('books.lookup')), @js($book))"
                             @click.outside="closeResults()" @keydown.escape="closeResults()">
                            <label for="pick-review-book">Книга <small>необязательно</small></label>
                            <input type="hidden" name="novel_id" :value="selected?.id || ''" value="{{ $book['id'] ?? '' }}">
                            <template x-if="selected">
                                <div class="studio-picked">
                                    <span class="lookup-cover"><template x-if="selected.cover"><img :src="selected.cover" alt=""></template><i x-show="!selected.cover" class="fa-solid fa-book-open"></i></span>
                                    <span><b x-text="selected.title"></b><small x-text="selected.author"></small></span>
                                    <button type="button" title="Убрать книгу" aria-label="Убрать книгу" @click="selected=null;$nextTick(()=>$refs.field.focus())"><i class="fa-solid fa-xmark"></i></button>
                                </div>
                            </template>
                            <div x-show="!selected" class="studio-lookup">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <input id="pick-review-book" x-ref="field" placeholder="Название или автор" type="search" x-model="term" autocomplete="off"
                                    maxlength="120" @input="search()" @focus="search()" @keydown.down.prevent="step(1)" @keydown.up.prevent="step(-1)"
                                    @keydown.enter.prevent="choose(items[Math.max(0,cursor)])">
                                @include('partials.book-lookup',['picker'=>true])
                            </div>
                            <div x-cloak x-show="selected">
                                <input type="hidden" name="chapter_id" :value="chapter" value="{{ old('chapter_id',$thread->chapter_id) }}">
                                <label for="board-chapter">Глава <small>необязательно</small></label>
                                <select id="board-chapter" x-model="chapter" :disabled="loadingChapters">
                                    <option value="" x-text="loadingChapters ? 'Загрузка…' : 'Вся книга'"></option>
                                    <template x-for="entry in chapters" :key="entry.id"><option :value="entry.id" x-text="entry.title"></option></template>
                                </select>
                                <p x-text="chapterProblem" x-show="chapterProblem" role="alert"></p>
                            </div>
                        </div>
                        <div>
                            <label for="board-tags">Теги <small>до 8 через запятую</small></label>
                            <input type="text" id="board-tags" name="_tags" value="{{ old('_tags',$thread->tags->pluck('name')->join(', ')) }}" placeholder="Теории, фэнтези">
                        </div>
                        @if($canRestrict)
                            <div x-data="{mode:@js(old('visibility',$thread->visibility))}">
                                <label for="board-mode">Кто видит тему</label>
                                <select id="board-mode" name="visibility" x-model="mode">
                                    <option value="public">Все в разделе</option>
                                    <option value="private_users">По приглашению</option>
                                    <option value="private_roles">По ролям</option>
                                </select>
                                <div x-cloak x-show="mode==='private_users'">
                                    <label for="board-members">Логины через запятую</label>
                                    <input id="board-members" name="members" type="text" :disabled="mode!=='private_users'" :required="mode==='private_users'"
                                        value="{{ old('members',$thread->participants->pluck('username')->join(', ')) }}" placeholder="@reader, @author">
                                </div>
                                <div x-cloak x-show="mode==='private_roles'" class="board-roles">
                                    @foreach(\App\Forum\Http\TopicRequest::ROLES as $key=>$name)
                                        <label><input type="checkbox" name="allowed_roles[]" value="{{ $key }}" :disabled="mode!=='private_roles'" @checked(in_array($key,old('allowed_roles',$thread->allowed_roles ?? [])))>{{ $name }}</label>
                                    @endforeach
                                </div>
                                <p x-cloak x-show="mode!=='public'">Автор и модераторы также видят тему.</p>
                            </div>
                        @endif
                        <div class="studio-commit">
                            <button type="submit" class="ink-btn"><i class="fa-solid fa-check"></i> {{ $editing?'Сохранить изменения':'Создать тему' }}</button>
                            <a href="{{ $back }}" wire:navigate>Отмена</a>
                        </div>
                        @unless(auth()->user()->can('pin',\App\Forum\Models\Thread::class))
                            <p>Тему можно редактировать в течение часа после публикации.</p>
                        @endunless
                    </div>
                </section>
                <div data-problem role="alert" hidden></div>
            </aside>
        </div>
    </form>
    @include('partials.publication-dialogs')
</div>
@endsection
