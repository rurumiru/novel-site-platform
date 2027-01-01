<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Модерация</x-slot>
        <x-slot name="description">{{ $totalPending ? 'Ожидают проверки · '.$totalPending : 'Все заявки обработаны' }}</x-slot>
        <div class="desk-queue">
            @foreach(collect($queues)->sortByDesc('count') as $q)
                <a href="{{ $q['href'] }}">
                    <i class="fa-solid {{ $q['icon'] }}"></i>
                    <span>{{ $q['label'] }}</span>
                    <b @class(['waiting'=>$q['count']])>{{ $q['count'] }}</b>
                    <i class="fa-solid fa-chevron-right"></i>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
