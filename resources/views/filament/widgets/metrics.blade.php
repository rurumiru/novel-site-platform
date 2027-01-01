<x-filament-widgets::widget>
    <div class="desk-summary">
        <header>
            <h2>Показатели сайта</h2>
            <div class="desk-range" role="group" aria-label="Период показателей">
                @foreach([7,30,90] as $span)
                    <button type="button" wire:click="$set('period', {{ $span }})" aria-pressed="{{ $days===$span?'true':'false' }}">{{ $span }} дней</button>
                @endforeach
            </div>
        </header>
        <div class="desk-metrics" wire:loading.class.delay="desk-wait">
            @foreach($metrics as [$name,$value,$caption,$icon,$href])
                <div class="desk-metric">
                    <div><i class="fa-solid fa-{{ $icon }}"></i>{{ $name }} @if($loop->first) за {{ $days }} дней @endif</div>
                    @if($href)<a href="{{ $href }}" aria-label="{{ $name }} · {{ $value }}">{{ $value }} <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                    @else<strong>{{ $value }}</strong>@endif
                    <small>{{ $caption }}</small>
                    @if($loop->first)
                        <figure class="desk-activity" aria-label="Просмотры по дням">
                            @foreach($daily as $point)
                                <span style="height:{{ max(3,round(100*$point['count']/$max)) }}%" title="{{ $point['day'] }} · {{ $point['count'] }}" @if(!$point['count']) class="quiet" @endif></span>
                            @endforeach
                        </figure>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-filament-widgets::widget>
