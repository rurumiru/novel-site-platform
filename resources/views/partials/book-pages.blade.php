@if($paginator->hasPages())
    <nav class="book-pages" aria-label="Страницы">
        <span>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} из {{ $paginator->total() }}</span>
        @foreach(['Назад'=>-1,'Далее'=>1] as $label=>$step)
            @php $number = $paginator->currentPage() + $step; @endphp
            @if($step === 1)<strong>{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</strong>@endif
            @if($number < 1 || $number > $paginator->lastPage())
                <button disabled>{{ $label }}</button>
            @elseif(isset($scrollTo))
                <button type="button" wire:click="gotoPage({{ $number }})" wire:loading.attr="disabled"
                    @click="document.querySelector('{{ $scrollTo }}')?.scrollIntoView()">{{ $label }}</button>
            @else
                <a href="{{ $paginator->url($number) }}" wire:navigate>{{ $label }}</a>
            @endif
        @endforeach
    </nav>
@endif
