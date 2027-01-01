<x-filament-panels::page>
    <form wire:submit="save" class="desk-config">
        {{ $this->form }}
        
        <div class="desk-save"><span>Настройки сайта</span>
            <x-filament::button type="submit">
                Сохранить настройки
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
