@extends('layouts.app')
@section('title', $review->title.' — Обзоры читателей')
@section('content')
@php
    $writer = $review->user;
    $novel = $review->novel;
    $minutes = max(1,(int)ceil(mb_strlen(\App\Services\ReviewContent::text($body))/1100));
    $login = route('login',['review'=>$review->id]);
@endphp
<div class="journal journal-detail" x-data="{
    count:{{ $review->comments_count }}, score:{{ $review->recommends_count }}, voted:@js($review->is_recommended), busy:false, error:'',
    async vote(form) {
        if(this.busy) return
        this.busy=true; this.error=''
        try {
            const response=await fetch(form.action,{method:'POST',headers:{Accept:'application/json'},body:new FormData(form)})
            if(!response.ok) throw Error()
            const data=await response.json()
            this.score=data.count; this.voted=data.state==='on'
        } catch {this.error='Не удалось сохранить рекомендацию. Обновите страницу и повторите попытку.'}
        finally {this.busy=false}
    }
}" @comment-posted.window="count=$event.detail.count">
    <nav class="journal-trail" aria-label="Навигация по обзорам">
        <a href="{{ route('reviews.index') }}" wire:navigate><i class="fa-solid fa-arrow-left"></i> Все обзоры</a>
        <i class="fa-solid fa-angle-right"></i>
        <a href="{{ route('reviews.index',['tab'=>$review->is_published?$review->category:'mine']) }}" wire:navigate>{{ $review->is_published?$review->category_label:'Мои обзоры' }}</a>
    </nav>
    @if(session('success'))<p role="status" class="journal-flash">{{ session('success') }}</p>@endif
    <div class="journal-grid">
        <div>
            <article class="journal-article">
                <header>
                    <div class="journal-kind">
                        @if(!$public)<b>{{ $review->is_published ? 'Скрытый обзор' : 'Черновик' }}</b> Видно автору и модераторам
                        @elseif($review->is_pinned)<b><i class="fa-solid fa-thumbtack"></i> Закреплено</b>@endif
                    </div>
                    <h1>{{ $review->title }}</h1>
                    <div class="journal-by">
                        @if($writer)
                            <a class="journal-identity" wire:navigate href="{{ route('users.show',$writer) }}">
                                @include('partials.author-avatar',['user'=>$writer])
                                <b>{{ $writer->name }}</b>
                            </a>
                        @endif
                        <time datetime="{{ $review->created_at?->toAtomString() }}">{{ $review->created_at?->format('d.m.Y') }}</time>
                        <span>{{ $minutes }} мин чтения</span>
                        <span title="Просмотры"><i class="fa-regular fa-eye"></i> {{ $review->views_count }}</span>
                        @if($public)<a href="#discussion"><i class="fa-regular fa-comment"></i> <span x-text="count">{{ $review->comments_count }}</span></a>@endif
                    </div>
                    @if($canEdit)
                        <div class="journal-manage">
                            <a wire:navigate href="{{ route('reviews.edit',$review) }}"><i class="fa-solid fa-pen"></i> {{ $review->is_published?'Редактировать':'Продолжить работу' }}</a>
                            @if($canPin && $public)
                                <form action="{{ route('reviews.pin',$review) }}" method="POST">@csrf
                                    <button><i class="fa-solid fa-thumbtack"></i> {{ $review->is_pinned?'Открепить':'Закрепить' }}</button>
                                </form>
                            @endif
                            <button type="button" @click="$refs.remove.showModal()"><i class="fa-regular fa-trash-can"></i> Удалить</button>
                        </div>
                        <dialog class="journal-dialog" x-ref="remove" aria-label="Удаление обзора" @click.self="$refs.remove.close()">
                            <form action="{{ route('reviews.destroy',$review) }}" method="POST">
                                @csrf @method('DELETE')
                                <h2>Удалить обзор?</h2>
                                <p>«{{ $review->title }}» и комментарии к нему будут удалены без возможности восстановления.</p>
                                <div><button class="ink-btn outline" autofocus type="button" @click="$refs.remove.close()">Отмена</button><button class="ink-btn">Удалить</button></div>
                            </form>
                        </dialog>
                    @endif
                    @if($novel)
                        <a class="journal-mobile-book" href="{{ route('novel.show',$novel) }}" wire:navigate>
                            <x-eriiba.cover :novel="$novel"/><span><small>Обзор книги</small><b>{{ $novel->title }}</b></span><i class="fa-solid fa-angle-right"></i>
                        </a>
                    @endif
                </header>
                <div class="essay" @click="if($event.target.tagName==='IMG'){$event.preventDefault();$refs.photo.src=$event.target.src;$refs.zoom.showModal()}">{!! $body !!}</div>
                <dialog class="journal-zoom" x-ref="zoom" aria-label="Иллюстрация" @click="$refs.zoom.close()"><img x-ref="photo" alt="Иллюстрация обзора"><button aria-label="Закрыть" type="button"><i class="fa-solid fa-xmark"></i></button></dialog>
                @if($public)
                    <footer class="journal-actions">
                        @auth
                            <form method="POST" action="{{ route('reviews.recommend',$review) }}" @submit.prevent="vote($el)">
                                @csrf
                                <button class="ink-btn" :class="{outline:voted}" :aria-pressed="voted" :disabled="busy">
                                    <i class="fa-thumbs-up" :class="voted?'fa-solid':'fa-regular'"></i>
                                    <span x-text="voted?'Вы рекомендуете':'Рекомендовать'"></span><b x-text="score"></b>
                                </button>
                            </form>
                        @else
                            <a class="ink-btn" href="{{ $login }}"><i class="fa-regular fa-thumbs-up"></i> Рекомендовать {{ $review->recommends_count }}</a>
                        @endauth
                        <button class="ink-btn outline" type="button" @click="$refs.share.showModal()"><i class="fa-solid fa-arrow-up-from-bracket"></i> Поделиться</button>
                        @if(auth()->check() && !$canEdit)
                            <a class="journal-report" href="{{ route('support.index',['tab'=>'create','review'=>$review->id]) }}" wire:navigate><i class="fa-regular fa-flag"></i> Пожаловаться</a>
                        @endif
                        <dialog x-ref="share" aria-label="Поделиться" class="journal-dialog" @click.self="$refs.share.close()">
                            <div>
                                <button type="button" class="journal-close" @click="$refs.share.close()" aria-label="Закрыть"><i class="fa-solid fa-xmark"></i></button>
                                <h2>Поделиться обзором</h2><p>{{ $review->title }}</p>
                                <x-share-buttons :url="route('reviews.show',$review)" :title="$review->title"/>
                            </div>
                        </dialog>
                    </footer>
                    <p x-cloak x-show="error" x-text="error" role="alert"></p>
                @endif
            </article>
            @if($prev || $next)
                <nav aria-label="Другие обзоры" class="journal-adjacent">
                    @foreach([[$prev,'Предыдущий', 'up'],[$next,'Следующий','down']] as [$sibling,$label,$arrow])
                        @if($sibling)
                            <a href="{{ route('reviews.show',$sibling) }}" wire:navigate><span><i class="fa-solid fa-angle-{{ $arrow }}"></i> {{ $label }}</span><b>{{ $sibling->title }}</b></a>
                        @endif
                    @endforeach
                </nav>
            @endif
            @if($public)
                <div id="discussion">
                    @livewire('book-discussion',['reviewId'=>$review->id],key('post-talk-'.$review->id))
                </div>
            @endif
        </div>
        <aside class="journal-rail">
            @if($novel)
                <section class="journal-book">
                    <h2>Обзор книги</h2>
                    <div>
                        <a href="{{ route('novel.show',$novel) }}" wire:navigate>
                            <x-eriiba.cover :novel="$novel"/>
                            <div><b>{{ $novel->title }}</b><small>{{ $novel->publisher?->name ?: $novel->author_name }}</small>
                                <small>{{ $novel->publishedChapters()->count() }} гл.</small>
                            </div>
                        </a>
                        <a class="ink-btn" href="{{ route('novel.show',$novel) }}" wire:navigate>К новелле <i class="fa-solid fa-arrow-right"></i></a>
                        <a class="journal-all" href="{{ route('reviews.index',['novel'=>$novel->id]) }}" wire:navigate>Другие обзоры книги</a>
                    </div>
                </section>
            @endif
            @if($byAuthor->isNotEmpty())
                <section class="journal-others">
                    <h2>Ещё у автора</h2>
                    <div>
                        @foreach($byAuthor as $other)
                            <a href="{{ route('reviews.show',$other) }}" wire:navigate>
                                <b>{{ $other->title }}</b>
                                <small>{{ $other->created_at?->format('d.m.Y') }} <i class="fa-regular fa-thumbs-up"></i> {{ $other->recommends_count }}</small>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
            <a class="ink-btn outline" wire:navigate href="{{ auth()->check() ? route('reviews.create',['novel_id'=>$novel?->id]) : route('login',['writeReview'=>1,'novel_id'=>$novel?->id]) }}"><i class="fa-solid fa-pen"></i> Написать обзор</a>
        </aside>
    </div>
</div>
@endsection
