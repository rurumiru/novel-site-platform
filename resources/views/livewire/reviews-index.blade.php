<div class="journal">
    <header class="journal-top">
        <h1>Обзоры читателей</h1>
        <a class="ink-btn" wire:navigate href="{{ auth()->check() ? route('reviews.create',['novel_id'=>$book?->id]) : route('login',['writeReview'=>1,'novel_id'=>$book?->id]) }}">
            <i class="fa-solid fa-pen"></i> Написать обзор
        </a>
    </header>
    <div class="journal-grid">
        <section>
            <nav class="journal-tabs" aria-label="Разделы обзоров">
                @foreach(['all'=>'Все','review'=>'Рецензии','promotion'=>'Продвижение','notice'=>'Объявления'] as $key=>$name)
                    <button type="button" wire:click="$set('tab','{{ $key }}')" aria-pressed="{{ $tab===$key?'true':'false' }}">@if($key==='promotion')<span class="journal-long">Продвижение</span><span class="journal-short">Промо</span>@else{{ $name }}@endif</button>
                @endforeach
                @auth
                    <button type="button" class="journal-mine" wire:click="$set('tab','mine')" aria-pressed="{{ $mine?'true':'false' }}"><span class="journal-long">Мои обзоры</span><span class="journal-short">Мои</span></button>
                @endauth
            </nav>
            @if($novel)
                <div class="journal-limit">
                    @if($book)<a href="{{ route('novel.show',$book) }}" wire:navigate><i class="fa-solid fa-book-open"></i> {{ $book->title }}</a>
                    @else Книга недоступна @endif
                    <button type="button" wire:click="clearBook" aria-label="Убрать фильтр по книге"><i class="fa-solid fa-xmark"></i></button>
                </div>
            @endif
            <div class="journal-filters">
                <label class="journal-filter"><i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" maxlength="120" aria-label="Поиск обзоров" wire:model.live.debounce.300ms="q" placeholder="Обзор, книга или автор">
                </label>
                <div role="group" aria-label="Сортировка обзоров">
                    @foreach(['latest'=>'Новые','recommends'=>'Лучшие','popular'=>'Популярные','discussed'=>'Обсуждаемые'] as $key=>$label)
                        <button type="button" wire:click="$set('sort','{{ $key }}')" aria-pressed="{{ $sort===$key?'true':'false' }}">
                            @if($sort===$key)<i class="fa-solid fa-check"></i>@endif{{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="journal-feed" wire:loading.class.delay="waiting">
                @forelse($reviews as $post)
                    <article @class(['journal-row','pinned'=>$post->is_pinned]) wire:key="review-{{ $post->id }}">
                        @if($post->novel)
                            <a class="journal-cover" href="{{ route('novel.show',$post->novel) }}" wire:navigate title="К книге «{{ $post->novel->title }}»">
                                <x-eriiba.cover :novel="$post->novel"/>
                            </a>
                        @else
                            <span class="journal-mark"><i class="fa-solid fa-{{ $post->category==='notice'?'bullhorn':'quote-left' }}"></i></span>
                        @endif
                        <div>
                            <div class="journal-kind">
                                @if($post->is_pinned)<i class="fa-solid fa-thumbtack" title="Закреплено"></i>@endif
                                <b>{{ $post->is_published ? $post->category_label : 'Черновик' }}</b>
                                @if($post->novel)<a href="{{ route('novel.show',$post->novel) }}" wire:navigate>{{ $post->novel->title }}</a>@endif
                            </div>
                            <a class="journal-title" href="{{ route('reviews.show',$post) }}" wire:navigate>
                                <h2>{{ $post->title }}</h2>
                                <p>{{ \App\Services\ReviewContent::excerpt($post->body) }}</p>
                            </a>
                            <footer class="journal-meta">
                                @if($post->user)<a href="{{ route('users.show',$post->user) }}" wire:navigate>{{ $post->user->name }}</a>@endif
                                <time datetime="{{ $post->created_at?->toAtomString() }}">{{ $post->created_at?->format('d.m.y') }}</time>
                                <span title="Просмотры"><i class="fa-regular fa-eye"></i> {{ $post->views_count }}</span>
                                <span title="Рекомендации"><i class="fa-regular fa-thumbs-up"></i> {{ $post->recommends_count }}</span>
                                @if($post->is_published)<a title="Комментарии" href="{{ route('reviews.show',$post) }}#discussion"><i class="fa-regular fa-comment"></i> {{ $post->reply_total }}</a>@endif
                                @if($mine)<a class="journal-edit" href="{{ route('reviews.edit',$post) }}" wire:navigate><i class="fa-solid fa-pen"></i> Изменить</a>@endif
                            </footer>
                        </div>
                    </article>
                @empty
                    <div class="journal-empty">
                        <i class="fa-regular fa-file-lines"></i>
                        <h2>{{ $mine && !$q ? 'У вас пока нет обзоров' : 'Обзоров не найдено' }}</h2>
                        <button type="button" class="ink-btn outline" wire:click="clearFilters">Показать все обзоры</button>
                    </div>
                @endforelse
            </div>
            <div class="journal-results">Найдено <b>{{ $reviews->total() }}</b></div>
            {{ $reviews->links('partials.book-pages', ['scrollTo'=>'.journal']) }}
        </section>

        <aside class="journal-rail">
            @if($popular->count())
                <section>
                    <h2>Чаще всего пишут</h2>
                    <div class="journal-ranked">
                        @foreach($popular as $work)
                            <a wire:navigate href="{{ route('reviews.index',['novel'=>$work->id]) }}" @if($work->id===$novel) aria-current="true" @endif>
                                <em>{{ $loop->iteration }}</em>
                                <x-eriiba.cover :novel="$work"/>
                                <div><b>{{ $work->title }}</b><small>Обзоров {{ $work->review_total }}</small></div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
            <a class="journal-shortcut" href="{{ route('catalog') }}" wire:navigate><i class="fa-solid fa-book-open"></i> Выбрать книгу <i class="fa-solid fa-angle-right"></i></a>
        </aside>
    </div>
</div>
