<div class="journal dispatch">
    <header class="journal-top">
        <h1>Блог Rurumi</h1>
        @if($manage)
            <a class="ink-btn" wire:navigate href="{{ route('blog.create') }}"><i class="fa-solid fa-pen"></i> Новая запись</a>
        @else
            <a class="dispatch-tomore" wire:navigate href="{{ route('reviews.index') }}">Обзоры читателей <i class="fa-solid fa-angle-right"></i></a>
        @endif
    </header>
    <nav class="journal-tabs" aria-label="Рубрики блога">
        @foreach($tabs as $key=>$name)
            <button type="button" wire:click="$set('tab','{{ $key }}')" @class(['journal-mine'=>$key==='drafts']) aria-pressed="{{ $tab===$key?'true':'false' }}">
                @if($key==='drafts')<i class="fa-regular fa-file-lines"></i> @endif{{ $name }}
            </button>
        @endforeach
    </nav>

    <div class="journal-grid">
        <section>
            @if($featured)
                <article class="dispatch-lead" wire:key="lead-{{ $featured->id }}">
                    <a href="{{ $featured->url }}" wire:navigate class="dispatch-art">
                        @include('blog.art', ['post'=>$featured, 'eager'=>true])
                    </a>
                    <div>
                        <div class="journal-kind">
                            @if($featured->is_pinned)<b><i class="fa-solid fa-thumbtack"></i> Закреплено</b>@endif
                            <time>{{ ($featured->published_at ?? $featured->created_at)->format('d.m.Y') }}</time>
                            <button wire:click="$set('tab','{{ $featured->section }}')">{{ $featured->section_label }}</button>
                        </div>
                        <a class="journal-title" href="{{ $featured->url }}" wire:navigate>
                            <h2>{{ $featured->title }}</h2>
                            <p>{{ $featured->excerpt(195) }}</p>
                        </a>
                        @include('blog.meta',['post'=>$featured])
                    </div>
                </article>
            @endif
            <div class="journal-filters">
                <label class="journal-filter">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" maxlength="120" wire:model.live.debounce.300ms="q" placeholder="Заголовок или автор" aria-label="Поиск по блогу">
                </label>
                @if($drafts)
                    <span class="dispatch-private"><i class="fa-solid fa-lock"></i> Видно только редакции</span>
                @else
                    <div role="group" aria-label="Сортировка записей">
                        @foreach(['latest'=>'Новые','best'=>'Лучшие','popular'=>'Популярные','discussed'=>'Обсуждаемые'] as $key=>$label)
                            <button type="button" wire:click="$set('sort','{{ $key }}')" aria-pressed="{{ $sort===$key?'true':'false' }}">
                                @if($sort===$key)<i class="fa-solid fa-check"></i>@endif{{ $label }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="journal-feed" wire:loading.class.delay="waiting">
                @forelse($posts as $post)
                    @continue($featured?->id===$post->id)
                    <article class="journal-row" wire:key="post-{{ $post->id }}">
                        <a class="dispatch-art" href="{{ $post->url }}" wire:navigate>@include('blog.art')</a>
                        <div>
                            <div class="journal-kind">
                                @if($post->is_pinned)<i class="fa-solid fa-thumbtack" title="Закреплено"></i>@endif
                                <b>{{ $post->section_label }}</b>
                                <time>{{ ($post->published_at ?? $post->created_at)->format('d.m.Y') }}</time>
                                @if($manage)
                                    <a class="journal-edit" href="{{ route('blog.edit',$post->slug) }}" wire:navigate><i class="fa-solid fa-pen"></i> Изменить</a>
                                @endif
                            </div>
                            <a class="journal-title" href="{{ $post->url }}" wire:navigate>
                                <h2>{{ $post->title }}</h2>
                                <p>{{ $post->excerpt() }}</p>
                            </a>
                            @include('blog.meta')
                        </div>
                    </article>
                @empty
                    <div class="journal-empty">
                        <i class="fa-regular fa-newspaper"></i>
                        <h2>{{ $q ? 'Ничего не найдено' : ($drafts ? 'Черновиков пока нет' : 'Здесь пока нет записей') }}</h2>
                        @if($tab!=='all' || $q)
                            <button class="ink-btn outline" wire:click="clearFilters">Все записи</button>
                        @elseif($manage)
                            <a class="ink-btn" href="{{ route('blog.create') }}" wire:navigate>Написать первую запись</a>
                        @else
                            <a class="ink-btn outline" href="{{ route('reviews.index') }}" wire:navigate>Читать обзоры</a>
                        @endif
                    </div>
                @endforelse
            </div>
            @if($posts->total())<div class="journal-results">Всего записей <b>{{ $posts->total() }}</b></div>@endif
            {{ $posts->links('partials.book-pages', ['scrollTo'=>'.dispatch']) }}
        </section>

        <aside class="journal-rail">
            @if($popular->count())
                <section>
                    <h2>Читают чаще всего</h2>
                    <div class="dispatch-top">
                        @foreach($popular as $item)
                            <a wire:navigate href="{{ $item->url }}">
                                <em>{{ $loop->iteration }}</em>
                                <span><b>{{ $item->title }}</b><small>{{ $item->section_label }} <i class="fa-regular fa-eye"></i> {{ $item->views }}</small></span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
            @if($jobs->count())
                <section class="journal-others">
                    <h2>В команду Rurumi</h2>
                    <div>
                        @foreach($jobs as $job)
                            <a href="{{ $job->url }}" wire:navigate><b>{{ $job->title }}</b></a>
                        @endforeach
                        <a href="{{ route('recruitment.index') }}" wire:navigate class="ink-btn outline">Все вакансии <i class="fa-solid fa-angle-right"></i></a>
                    </div>
                </section>
            @endif
            <a class="journal-shortcut" wire:navigate href="{{ route('updates') }}"><i class="fa-solid fa-clock-rotate-left"></i> Новые главы <i class="fa-solid fa-angle-right"></i></a>
        </aside>
    </div>
</div>
