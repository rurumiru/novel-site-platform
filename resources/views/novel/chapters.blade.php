@php
    $labels = [
        'important'=>'Важное', 'arc-end'=>'Конец арки', 'arc-start'=>'Начало арки', 'breakthrough'=>'Прорыв',
        'special'=>'Спецглава', 'side-story'=>'Дополнение', 'announcement'=>'Объявление',
    ];
    $positions = $publishedChapters->pluck('id')->flip();
@endphp
@if($publishedCount)
    <div class="series-search" x-cloak x-show="search">
        <input x-ref="query" type="search" aria-label="Название или номер главы" placeholder="Название или номер главы" x-model="q" @input.debounce.120ms="refresh()" @keydown.escape="q='';search=false;refresh()">
        <button type="button" @click="unread=!unread; refresh()" :aria-pressed="unread"><i class="fa-solid fa-check" x-show="unread"></i> Непрочитанные</button>
    </div>
    <div class="series-volumes" :class="{'descending':reverse}" x-ref="volumes">
        @foreach($chapterGroups as $group)
            <div class="series-volume" x-data="{unfold:true}">
                @if($group['title'])
                    <button class="series-fold" type="button" @click="unfold=!unfold" :aria-expanded="unfold||!!q.trim()" :disabled="!!q.trim()">
                        <i class="fa-solid fa-chevron-down"></i>{{ $group['title'] }} <small>{{ $group['items']->count() }} гл.</small>
                    </button>
                @endif
                <div class="series-episodes" x-show="unfold||q.trim()">
                    @foreach($group['items'] as $chapter)
                        @php
                            $number = $positions[$chapter->id]+1;
                            $restricted = $guestLimitEnabled && $number > $guestChapterLimit;
                            $words = (int) round(mb_strlen(strip_tags($chapter->content ?? '')) / 5.5);
                            $date = $chapter->published_at ?? $chapter->created_at;
                            $chapterUrl = $restricted ? route('register') : route('novel.read',[$novel,$chapter]);
                        @endphp
                        <div class="series-episode {{ $chapter->highlight === 'announcement' ? 'announcement' : '' }}" data-id="{{ $chapter->id }}" data-title="{{ $chapter->title }}" data-number="{{ $number }}" data-progress="{{ $reading->get($chapter->id,0) }}"
                             @if($chapter->id===$lastReadCh?->id) aria-current="step" @endif>
                            <a class="series-episode-title" href="{{ $chapterUrl }}" wire:navigate>
                                <small @class(['series-access','paid'=>$chapter->is_locked || $restricted])>{{ $restricted ? 'Аккаунт' : ($chapter->is_locked ? 'PLUS' : 'Бесплатно') }}</small>
                                {{ $chapter->title }}
                                @if(isset($labels[$chapter->highlight]))<em>{{ $labels[$chapter->highlight] }}</em>@endif
                                <i class="fa-solid fa-bookmark" title="Здесь вы остановились"></i>
                            </a>
                            <div class="series-details">
                                <span>Гл. {{ $number }}</span>
                                @if($words)<span title="Примерное количество слов"><i class="fa-regular fa-file-lines"></i>{{ number_format($words,0,',',' ') }}</span>@endif
                                <a href="{{ $chapterUrl }}{{ $restricted ? '' : '#comments' }}" title="Комментарии к главе" aria-label="Комментарии к главе {{ $number }}"><i class="fa-regular fa-comment"></i><span x-text="{{ $chapter->comments_count }}+(added[{{ $chapter->id }}]||0)">{{ $chapter->comments_count }}</span></a>
                                <span title="Рекомендации"><i class="fa-regular fa-thumbs-up"></i>{{ $chapter->likes_count }}</span>
                                @if($chapter->is_locked)<span><i class="fa-solid fa-lock" aria-label="Закрытая глава"></i> @if($chapter->price>0){{ $chapter->price }} ₽@endif</span>@endif
                                <span class="series-progress"></span>
                                @if($date)<time datetime="{{ $date->toAtomString() }}">{{ $date->format('d.m.y') }}</time>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    <p class="series-hint" x-cloak x-show="!pages">Подходящих глав нет. <button type="button" @click="q='';unread=false;refresh()">Сбросить фильтры</button></p>
    <nav class="series-pages" aria-label="Страницы списка глав" x-cloak x-show="pages>1">
        <button type="button" @click="toPage(page-1)" :disabled="page<=1" aria-label="Назад"><i class="fa-solid fa-arrow-left"></i></button>
        <template x-for="n in pageNumbers" :key="n">
            <button type="button" x-text="n" @click="toPage(n)" :aria-current="page===n?'page':null"></button>
        </template>
        <button type="button" @click="toPage(page+1)" :disabled="page>=pages" aria-label="Далее"><i class="fa-solid fa-arrow-right"></i></button>
    </nav>
@else
    <p class="series-hint">Ещё нет опубликованных глав.</p>
@endif
