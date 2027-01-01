<div class="explore" x-data="{
        open:false,
        list:localStorage.getItem('rurumi-catalog') === 'list',
        changeView(value) { this.list=value; localStorage.setItem('rurumi-catalog', value ? 'list' : 'grid') },
        close() { this.open=false; this.$nextTick(() => this.$refs.button.focus()) }
    }" @keydown.escape.window="if (open) close()" :class="{ 'as-list':list }">
    <div class="explore-heading">
        <h1>Каталог <span aria-live="polite">{{ number_format($novels->total(), 0, ',', ' ') }}</span></h1>
        <div class="explore-tools">
            <label class="find-book">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" wire:model.live.debounce.320ms="search" maxlength="120"
                       placeholder="Название, жанр, автор или тег" aria-label="Поиск по каталогу">
            </label>
            <button type="button" class="filters-trigger" x-ref="button" @click="open=!open"
                    :aria-expanded="open" aria-controls="catalog-filters">
                <i class="fa-solid fa-sliders"></i><span>Фильтры</span>
                @if($active)<b>{{ count($active) }}</b>@endif
            </button>
        </div>
    </div>

    <nav class="genre-strip" aria-label="Быстрый выбор жанра">
        <button type="button" wire:click="$set('genre','')" aria-pressed="{{ !$genre ? 'true':'false' }}">Все жанры</button>
        @foreach($genres->where('novels_count','>',0)->take(6) as $item)
            <button type="button" wire:key="quick-{{ $item->id }}" wire:click="$set('genre','{{ $item->id }}')"
                aria-pressed="{{ (int)$genre === $item->id ? 'true':'false' }}">{{ $item->name }}</button>
        @endforeach
        <button type="button" @click="open=true; $nextTick(() => $refs.genres.focus())">Ещё <i class="fa-solid fa-chevron-down"></i></button>
    </nav>

    <div class="filter-shade" x-show="open" x-cloak x-transition:enter="filter-arrive" x-transition:enter-start="filter-rest" x-transition:leave="filter-depart" x-transition:leave-end="filter-rest" @click.self="close()">
        <section id="catalog-filters" x-trap="open && window.innerWidth <= 720" aria-label="Фильтры каталога">
            <header><h2>Фильтры</h2><button type="button" aria-label="Закрыть фильтры" @click="close()"><i class="fa-solid fa-xmark"></i></button></header>
            <div class="filter-fields">
                <label>Жанр
                    <select x-ref="genres" id="catalog-genre" wire:model.live="genre">
                        <option value="">Все жанры</option>
                        @foreach($genres as $g)<option value="{{ $g->id }}">{{ $g->name }} ({{ $g->novels_count }})</option>@endforeach
                    </select>
                </label>
                <label>Статус
                    <select wire:model.live="status">
                        <option value="">Любой</option>
                        @foreach($statuses as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                    </select>
                </label>
                <label>Доступ
                    <select wire:model.live="access">
                        <option value="">Любой</option>
                        <option value="open">Все главы открыты</option>
                        <option value="paid">Есть закрытые главы</option>
                    </select>
                </label>
                <label>Глав от
                    <input type="number" wire:model.live.debounce.350ms="minimum" min="1" max="100000" placeholder="Например, 50">
                </label>
                <label>Автор или издатель
                    <input type="text" wire:model.live.debounce.350ms="author" maxlength="120" placeholder="Имя или псевдоним">
                </label>
                <label>Страна
                    <input type="text" wire:model.live.debounce.350ms="country" maxlength="120" placeholder="Любая">
                </label>
                <label>Год выпуска
                    <input type="number" wire:model.live.debounce.350ms="year" min="1" max="9999" placeholder="Любой">
                </label>
            </div>
            @if($tags->isNotEmpty())
                <details class="filter-tags" x-data="{q: ''}">
                    <summary>Теги · {{ count($selectedTags) }}</summary>
                    <input type="search" x-model="q" placeholder="Найти тег" aria-label="Поиск тегов">
                    <div>
                        @foreach($tags as $tag)
                            <label wire:key="tag-{{ $tag->id }}" x-show="$el.textContent.toLowerCase().includes(q.trim().toLowerCase())">
                                <input type="checkbox" wire:model.live="selectedTags" value="{{ $tag->id }}"> {{ $tag->name }}
                            </label>
                        @endforeach
                    </div>
                </details>
            @endif
            <footer>
                <button type="button" wire:click="resetFilters">Сбросить всё</button>
                <button type="button" class="results-btn" @click="close()">Показать · {{ $novels->total() }}</button>
            </footer>
        </section>
    </div>

    <div class="explore-order">
        <label><i class="fa-solid fa-arrow-down-wide-short"></i>
            <select wire:model.live="sort" aria-label="Сортировка">
                <option value="latest">Сначала новые</option>
                <option value="updated">Свежие главы</option>
                <option value="popular">По просмотрам</option>
                <option value="rating">По оценкам</option>
                <option value="longest">По числу глав</option>
            </select>
        </label>
        <div class="explore-presets">
            @foreach(['completed'=>'Завершённые','ongoing'=>'Выходят'] as $key=>$name)
                <button type="button" aria-pressed="{{ $status===$key ? 'true':'false' }}" wire:click="$set('status','{{ $status===$key ? '' : $key }}')">{{ $name }}</button>
            @endforeach
        </div>
        <div class="mode-switch">
            <button type="button" aria-label="Сетка" :aria-pressed="!list" @click="changeView(false)"><i class="fa-solid fa-grip"></i></button>
            <button type="button" aria-label="Список" :aria-pressed="list" @click="changeView(true)"><i class="fa-solid fa-list"></i></button>
        </div>
    </div>
    @if($active)
        <div class="active-terms">
            @foreach($active as $key=>$label)
                <button type="button" wire:click="clearFilter('{{ $key }}')">{{ $label }} <i class="fa-solid fa-xmark"></i></button>
            @endforeach
            <button type="button" wire:click="resetFilters">Сбросить всё</button>
        </div>
    @endif
    <div class="explore-results" wire:loading.class.delay="is-busy">
        @if($promotedNovels->count())
            <h2>Продвижение</h2>
            <div class="library-grid promoted">
                @foreach($promotedNovels as $novel)
                    @include('partials.catalog-book',['prefix'=>'promo'])
                @endforeach
            </div>
        @endif
        @if($novels->count())
            <div class="library-grid">
                @foreach($novels as $novel)
                    @include('partials.catalog-book',['prefix'=>'standard'])
                @endforeach
            </div>
            @if($novels->hasPages())
                <div class="catalog-pages">{{ $novels->links(data: ['scrollTo' => '.explore']) }}</div>
            @endif
        @else
            <div class="no-books">
                <i class="fa-regular fa-folder-open"></i>
                <h2>Книг не найдено</h2>
                @if($active)
                    <p>Попробуйте убрать часть фильтров или изменить запрос.</p>
                    <button class="results-btn" type="button" wire:click="resetFilters">Показать все книги</button>
                @endif
            </div>
        @endif
    </div>
</div>
