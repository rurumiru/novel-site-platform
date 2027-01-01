<section class="talk {{ $chapterId ? 'talk-reader' : 'talk-book' }}" aria-label="Обсуждение"
    x-data="bookDiscussion()" @feed-top="topOfFeed()" @comment-posted="showPosted($event.detail)"
    @report-sent="flash('Жалоба отправлена модераторам')" @focus-composer="focusComposer()"
    @if($chapterId) @load-discussion.window="$wire.loadDiscussion()" @endif>
    @if(!$ready)
        <p class="talk-wait" role="status">Загружаем обсуждение…</p>
        <button type="button" class="talk-retry" wire:click="loadDiscussion" wire:loading.attr="disabled">Загрузить ещё раз</button>
    @else
        <header class="talk-head">
            @if(!$chapterId)
                <h2>Комментарии <span>{{ $total }}</span></h2>
            @else
                <strong>{{ $titles[$chapterId] ?? 'Обсуждение главы' }}</strong>
            @endif
            @auth
                <button type="button" class="talk-write" @click="compose()"><i class="fa-solid fa-pen"></i> Написать</button>
            @else
                <a class="talk-write" @if($chapterId) :href="loginUrl" @else href="{{ $login }}" @endif><i class="fa-regular fa-comment"></i> Войти и написать</a>
            @endauth
        </header>
        @unless($chapterId || $reviewId || $postId)
            <div class="talk-filters" role="group" aria-label="Источник комментариев">
                @foreach(['all'=>['Все',$total], 'book'=>['О книге',$counts[\App\Models\Novel::class] ?? 0], 'chapters'=>['Из глав',$counts[\App\Models\Chapter::class] ?? 0]] as $key=>[$label,$count])
                    <button type="button" aria-pressed="{{ $scope === $key ? 'true' : 'false' }}" wire:click="filter('{{ $key }}','{{ $sort }}')">{{ $label }} <small>{{ $count }}</small></button>
                @endforeach
            </div>
        @endunless
        @auth
            @unless($replyId)
                <div x-cloak x-show="writing" wire:key="main-form-{{ $scope }}">
                    @include('livewire.partials.discussion-editor', ['isChapter' => (bool) $chapterId, 'to' => null])
                </div>
            @endunless
        @endauth
        <div class="talk-controls">
            <button type="button" class="talk-expand" @click="expanded=!expanded; exceptions=[]" :aria-expanded="expanded">
                <i class="fa-solid" :class="expanded?'fa-angle-up':'fa-angle-down'"></i>
                <span x-text="expanded?'Скрыть ответы':'Все ответы'">Все ответы</span>
            </button>
            <div role="group" aria-label="Сортировка комментариев">
                @foreach(['latest'=>'Новые','oldest'=>'Старые','recommended'=>'Лучшие'] as $key=>$label)
                    <button type="button" wire:click="filter('{{ $scope }}','{{ $key }}')" aria-pressed="{{ $sort === $key ? 'true' : 'false' }}">
                        @if($sort === $key)<i class="fa-solid fa-check"></i>@endif{{ $label }}
                    </button>
                @endforeach
            </div>
        </div>
        @error('entry')<p role="alert" class="talk-status">{{ $message }}</p>@enderror
        <p class="talk-status" x-cloak x-show="status" x-text="status" role="status"></p>
        <div wire:loading.class="talk-pending" wire:target="filter,goToPage,loadDiscussion">
            @forelse($threads as $entry)
                @include('livewire.partials.discussion-entry', ['depth' => 0])
            @empty
                <div class="talk-empty">
                    <i class="fa-regular fa-comments"></i>
                    <strong>Здесь пока тихо</strong>
                    <p>{{ match(true) {
                        (bool)$postId=>'Что вы думаете об этой записи?',
                        (bool)$chapterId=>'Что запомнилось в этой главе?',
                        (bool)$reviewId=>'Что вы думаете об обзоре?',
                        $scope==='chapters'=>'Здесь появятся комментарии из опубликованных глав.',
                        default=>'Поделитесь первым впечатлением от книги.',
                    } }}</p>
                </div>
            @endforelse
        </div>
        @if($pages > 1)
            <nav class="talk-pages" aria-label="Страницы обсуждения">
                <button type="button" wire:click="goToPage({{ $page-1 }})" @disabled($page===1) aria-label="Предыдущая страница"><i class="fa-solid fa-arrow-left"></i></button>
                @for($n=max(1,min($page-2,$pages-4)); $n<=min($pages,max(5,$page+2)); $n++)
                    <button type="button" wire:click="goToPage({{ $n }})" @if($page===$n) aria-current="page" @endif>{{ $n }}</button>
                @endfor
                <button type="button" wire:click="goToPage({{ $page+1 }})" @disabled($page===$pages) aria-label="Следующая страница"><i class="fa-solid fa-arrow-right"></i></button>
            </nav>
        @endif
    @endif
</section>
