<div class="series-vote">
    @php $number = $novel->ratings()->count(); @endphp
    <div><i class="fa-solid fa-star"></i> <b>{{ $number ? number_format($novel->average_rating,1) : '—' }}</b><span>Оценок {{ $number }}</span></div>
    @auth
        <div class="series-stars" x-data="{hover:0}" @mouseleave="hover=0">
            <span>{{ $myRating ? 'Ваша оценка' : 'Оцените книгу' }}</span>
            @for($i=1;$i<=5;$i++)
                <button type="button" wire:click="rate({{ $i }})" wire:loading.attr="disabled" @mouseenter="hover={{ $i }}"
                        aria-label="Оценка {{ $i }} из 5" aria-pressed="{{ $myRating===$i?'true':'false' }}">
                    <i class="fa-star" :class="(hover || {{ $myRating }})>={{ $i }}?'fa-solid':'fa-regular'"></i>
                </button>
            @endfor
        </div>
    @else
        <a href="{{ route('login') }}" wire:navigate>Войти и оценить <i class="fa-solid fa-angle-right"></i></a>
    @endauth
</div>
