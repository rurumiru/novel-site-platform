@if($pager->hasPages())
<nav class="board-pages" aria-label="Страницы">
    @if($pager->previousPageUrl())<a href="{{ $pager->previousPageUrl() }}" aria-label="Назад"><i class="fa-solid fa-chevron-left"></i></a>@endif
    @foreach($pager->getUrlRange(max(1,$pager->currentPage()-2),min($pager->lastPage(),$pager->currentPage()+2)) as $i=>$url)
        <a href="{{ $url }}" @if($i===$pager->currentPage()) aria-current="page" @endif>{{ $i }}</a>
    @endforeach
    @if($pager->nextPageUrl())<a href="{{ $pager->nextPageUrl() }}" aria-label="Дальше"><i class="fa-solid fa-chevron-right"></i></a>@endif
</nav>
@endif
