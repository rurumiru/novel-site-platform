<div class="ra-empty">
    <i class="fa-solid fa-book-open"></i>
    <h3>{{ $headline }}</h3>
    <p>{{ $hint }}</p>
    <a class="ra-button" href="{{ $resetUrl ?? route('catalog') }}" wire:navigate>{{ isset($resetUrl) ? 'Сбросить фильтры' : 'Перейти в каталог' }}</a>
</div>
