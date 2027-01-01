<div class="writer-page workroom">
    <div class="work-head">
        <h1>Кабинет автора</h1>
        <a wire:navigate href="{{ route('author.novel.create') }}" class="work-new"><i class="fa-solid fa-plus"></i>Новая книга</a>
    </div>
    <nav class="work-nav" aria-label="Инструменты автора">
        <a wire:navigate href="{{ route('users.show',$user) }}"><i class="fa-regular fa-user"></i>Мой профиль</a>
        <a wire:navigate href="{{ route('author.stats') }}"><i class="fa-solid fa-chart-line"></i>Статистика</a>
        <a wire:navigate href="{{ route('author.requests') }}"><i class="fa-solid fa-inbox"></i>Заявки</a>
        <a wire:navigate href="{{ route('author.errors') }}"><i class="fa-regular fa-flag"></i>Ошибки @if($errorCount)({{ $errorCount }})@endif</a>
    </nav>
    <dl class="writer-counts">
        @foreach($stats as $label=>$value)
            <div><dt>{{ $label }}</dt><dd>{{ number_format($value, 0, ',', ' ') }}</dd></div>
        @endforeach
    </dl>
    @if(session('success') || session('error'))
        <p role="status">{{ session('success') ?: session('error') }}</p>
    @endif
    <div class="work-head" id="my-books">
        <h2>Мои работы</h2>
        <div class="work-tools">
            <label><i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Поиск по названию" maxlength="100" aria-label="Поиск по моим работам">
            </label>
            <select wire:model.live="filter" aria-label="Отбор моих работ">
                <option value="">Все книги</option>
                <option value="published">Опубликованы</option>
                <option value="unpublished">Не опубликованы</option>
                <option value="shared">Я редактор</option>
            </select>
        </div>
    </div>
    <div class="work-list" wire:loading.class.delay="is-busy">
        @forelse($novels as $novel)
            @php
                $isOwner = $novel->user_id === $user->id;
                $state = $novel->is_published ? 'Опубликовано' : match($novel->moderation_status) {
                    'pending' => 'На модерации', 'rejected'=>'Отклонено', default=>'Черновик',
                };
            @endphp
            <article wire:key="work-{{ $novel->id }}" class="work-row">
                <a href="{{ route('novel.show', $novel) }}" wire:navigate><x-eriiba.cover :novel="$novel"/></a>
                <div>
                    <div class="work-state">{{ $state }} @unless($isOwner) · Редактор @endunless</div>
                    <h3><a wire:navigate href="{{ route('novel.show', $novel) }}">{{ $novel->title }}</a></h3>
                    <div class="work-numbers">
                        <span>{{ $novel->chapters_count }} гл.</span>
                        <span><i class="fa-regular fa-eye"></i> {{ number_format($novel->views,0,',',' ') }}</span>
                        @if($novel->ratings_count)<span><i class="fa-solid fa-star"></i> {{ number_format($novel->average_rating,1) }}</span>@endif
                    </div>
                </div>
                <div class="work-actions">
                    <a href="{{ route('author.chapter.create',$novel) }}" wire:navigate><i class="fa-solid fa-plus"></i> Глава</a>
                    <a href="{{ route('author.novel.edit',$novel->id) }}" wire:navigate>Редактировать</a>
                    <a href="{{ route('author.novel.stats',$novel->id) }}" wire:navigate title="Статистика" aria-label="Статистика книги"><i class="fa-solid fa-chart-line"></i></a>
                    @if($isOwner || $user->hasRole('super_admin'))
                        <button wire:click="delete({{ $novel->id }})" wire:confirm="Удалить книгу «{{ $novel->title }}» вместе с главами? Это действие нельзя отменить." aria-label="Удалить книгу" title="Удалить книгу"><i class="fa-regular fa-trash-can"></i></button>
                    @endif
                </div>
            </article>
        @empty
            <div class="writer-empty">
                @if($search !== '' || $filter !== '')По вашему запросу ничего не найдено.
                @elseЗдесь появятся ваши книги. <a wire:navigate href="{{ route('author.novel.create') }}">Создать первую книгу</a>@endif
            </div>
        @endforelse
    </div>
    @if($novels->hasPages()){{ $novels->links('partials.book-pages',['scrollTo'=>'#my-books']) }}@endif
</div>
