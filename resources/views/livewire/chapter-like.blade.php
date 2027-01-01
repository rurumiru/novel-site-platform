<button type="button" @auth wire:click="toggle" wire:loading.attr="disabled" @else @click="$dispatch('reader-login')" @endauth class="rv-recommend"
        aria-pressed="{{ $isLiked ? 'true' : 'false' }}"
        title="{{ $isLiked ? 'Отменить рекомендацию' : 'Рекомендовать главу' }}">
    <svg aria-hidden="true"><use href="#rv-like"/></svg>
    <span><span class="rv-desktop-label">Рекомендовать</span><span class="rv-mobile-label">Нравится</span><small> ({{ number_format($count, 0, ',', ' ') }})</small></span>
</button>
