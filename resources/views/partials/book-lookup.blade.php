<div class="lookup-results" x-show="active" x-cloak x-transition.opacity.duration.120ms>
    <div class="lookup-status" role="status" x-show="busy || failed || !items.length"
        x-text="busy ? 'Ищем книги…' : failed ? 'Ошибка поиска. Попробуйте ещё раз.' : 'Книги не найдены'"></div>
    <div class="lookup-hits" x-ref="matches">
        <template x-for="(item,i) in items" :key="item.id">
            @if($picker)
                <button type="button" class="lookup-hit" @click="choose(item)" :class="{'chosen':cursor===i}">
            @else
                <a class="lookup-hit" :href="item.url" :class="{'chosen':cursor===i}">
            @endif
                <span class="lookup-cover"><template x-if="item.cover"><img :src="item.cover" alt=""></template><i x-show="!item.cover" class="fa-solid fa-book-open"></i></span>
                <span><b x-text="item.title"></b><small x-text="item.author"></small></span>
                <i class="fa-solid {{ $picker ? 'fa-plus' : 'fa-angle-right' }}"></i>
            @if($picker)
                </button>
            @else
                </a>
            @endif
        </template>
    </div>
    @unless($picker)
        <button type="submit" class="lookup-more">Перейти к поиску в каталоге <i class="fa-solid fa-arrow-right"></i></button>
    @endunless
</div>
