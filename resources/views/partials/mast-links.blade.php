@foreach($items as [$destination,$caption,$pattern,$glyph])
    @if(Route::has($destination))
        <a href="{{ route($destination) }}" wire:navigate @if(request()->routeIs($pattern)) aria-current="page" @endif>
            <i class="fa-solid fa-{{ $glyph }}"></i>{{ $caption }}
        </a>
    @endif
@endforeach
