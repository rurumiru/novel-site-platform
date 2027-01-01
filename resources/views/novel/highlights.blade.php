<section class="series-reviews" id="reviews"
    x-data="{before:false,after:false,measure(){const el=this.$refs.track;this.before=el.scrollLeft>1;this.after=el.scrollLeft+el.clientWidth<el.scrollWidth-1},
        move(dir){const el=this.$refs.track;el.scrollBy({left:dir*(el.firstElementChild.offsetWidth+16),behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'instant':'smooth'})}}"
    x-init="$nextTick(()=>measure())" @resize.window.debounce="measure()">
    <header class="series-line">
        <h2>Лучшие обзоры</h2>
        @if($novelReviews->count()>=2)
            <a href="{{ auth()->check() ? route('reviews.create',['novel_id'=>$novel->id]) : route('login',['writeReview'=>1,'novel_id'=>$novel->id]) }}" wire:navigate><i class="fa-solid fa-pen"></i> Написать обзор</a>
        @endif
        <a href="{{ route('reviews.index',['novel'=>$novel->id]) }}" wire:navigate>Все обзоры <i class="fa-solid fa-angle-right"></i></a>
    </header>
    <div class="series-slider">
        <button type="button" class="prev" x-cloak x-show="before" @click="move(-1)" aria-label="Предыдущий обзор"><i class="fa-solid fa-angle-left"></i></button>
        <div class="series-track" x-ref="track" @scroll.passive="measure()">
            @foreach($novelReviews as $review)
                <a class="series-review" href="{{ route('reviews.show',$review) }}" wire:navigate>
                    <strong>{{ $review->title }}</strong>
                    <p>{{ \App\Services\ReviewContent::excerpt($review->body,180) }}</p>
                    <div><span>{{ $review->user?->name ?? 'Читатель' }}</span><i class="fa-regular fa-thumbs-up"></i> {{ (int)$review->recommends_count }} <i class="fa-regular fa-eye"></i> {{ (int)$review->views_count }}</div>
                </a>
            @endforeach
            @if($novelReviews->count()<2)
                <div class="series-review-empty">
                    <p>{{ $novelReviews->isEmpty() ? 'У этой книги ещё нет обзоров. Поделитесь впечатлениями.' : 'Как вам эта книга?' }}</p>
                    <a href="{{ auth()->check() ? route('reviews.create',['novel_id'=>$novel->id]) : route('login',['writeReview'=>1,'novel_id'=>$novel->id]) }}" wire:navigate>Написать обзор</a>
                </div>
            @endif
        </div>
        <button type="button" class="next" x-cloak x-show="after" @click="move(1)" aria-label="Следующий обзор"><i class="fa-solid fa-angle-right"></i></button>
    </div>
</section>
