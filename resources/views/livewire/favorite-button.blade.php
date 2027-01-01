@if($inReader)
    <button type="button" class="rv-icon" @auth wire:click="toggle" wire:loading.attr="disabled" @else @click="$dispatch('reader-login')" @endauth
            aria-pressed="{{ $isFavorited ? 'true' : 'false' }}"
            title="{{ $isFavorited ? 'Убрать книгу из избранного' : 'Добавить книгу в избранное' }}"
            aria-label="{{ $isFavorited ? 'Убрать книгу из избранного' : 'Добавить книгу в избранное' }}">
        <svg aria-hidden="true"><use href="#rv-heart"/></svg>
    </button>
@else
    <button type="button" wire:click="toggle" wire:loading.attr="disabled"
        aria-pressed="{{ $isFavorited ? 'true' : 'false' }}"
        title="{{ $isFavorited ? 'Убрать из избранного' : 'Добавить в избранное' }}"
        aria-label="{{ $isFavorited ? 'Убрать из избранного' : 'Добавить в избранное' }}">
        <svg viewBox="0 0 24 24" fill="{{ $isFavorited ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.65" stroke-linejoin="round"><path d="M12 21S2 14.8 2 8.2A5.2 5.2 0 0 1 12 6a5.2 5.2 0 0 1 10 2.2C22 14.8 12 21 12 21Z"/></svg>
    </button>
@endif
