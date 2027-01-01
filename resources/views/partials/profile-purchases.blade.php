<h2>Активные подписки</h2>
@if($plans->isEmpty())
    <div class="ra-gap">
        @include('partials.reader-empty',['headline'=>'Активных подписок пока нет','hint'=>'Условия подписки можно узнать на странице книги.'])
    </div>
@else
    @foreach($plans as $plan)
        <div class="ra-record">
            <div>
                <small>{{ match($plan->type){'author_bundle'=>'Подписка на автора','plus'=>'Plus',default=>'Подписка на книгу'} }}</small>
                @if($plan->type==='author_bundle' && $plan->author)
                    <h3><a wire:navigate href="{{ route('users.show',$plan->author) }}">{{ $plan->author->name }}</a></h3>
                @elseif($plan->type==='plus')
                    <h3>Глобальная подписка</h3>
                @elseif($plan->novel)
                    <h3><a wire:navigate href="{{ route('novel.show',$plan->novel) }}">{{ $plan->novel->title }}</a></h3>
                @else
                    <h3>{{ $plan->uid }}</h3>
                @endif
            </div>
            <strong>{{ $plan->expires_at ? 'До '.$plan->expires_at->format('d.m.Y') : 'Активна' }}</strong>
        </div>
    @endforeach
    {{ $plans->links('partials.book-pages') }}
@endif
