<div class="series-support">
    @if(session('donation_ok'))<p role="status">{{ session('donation_ok') }}</p>@endif
    @auth
        @if(auth()->id() !== $novel->user_id)
            <div class="series-contribution"><span>Ваша поддержка</span> <b>{{ number_format($mine,0,',',' ') }} ₽</b></div>
            @if(!$open)
                <button type="button" class="eri-btn block" wire:click="begin" wire:loading.attr="disabled"><i class="fa-regular fa-heart"></i> Поддержать автора</button>
            @else
                <form wire:submit="donate" wire:confirm="Перевести указанную сумму с баланса автору книги?">
                    <label>Сумма в рублях
                        <input type="number" wire:model="amount" min="10" max="100000" required>
                    </label>
                    <div class="support-presets">
                        @foreach([50,100,250,500] as $choice)
                            <button type="button" @click="$wire.amount={{ $choice }}" :aria-pressed="Number($wire.amount)==={{ $choice }}">{{ $choice }}</button>
                        @endforeach
                    </div>
                    <label>Сообщение автору
                        <textarea wire:model="message" rows="2" maxlength="280" placeholder="Необязательно"></textarea>
                    </label>
                    <label class="support-anon"><input type="checkbox" wire:model="isAnonymous"> Скрыть имя в списке</label>
                    @if($error)<p role="alert">{{ $error }}</p>@endif
                    @foreach($errors->all() as $messageText)<p role="alert">{{ $messageText }}</p>@endforeach
                    <button class="eri-btn block" wire:loading.attr="disabled">Перевести <span x-text="$wire.amount"></span> ₽</button>
                    <button type="button" wire:click="$set('open',false)" class="support-back">Отмена</button>
                </form>
            @endif
        @endif
    @else
        <a class="eri-btn block" href="{{ route('login',['bookSupport'=>$novel->id]) }}" wire:navigate><i class="fa-regular fa-heart"></i> Поддержать автора</a>
    @endauth
    @if($leaders->isNotEmpty())
        <ol class="support-leaders" aria-label="Поддержали автора">
            @foreach($leaders as $leader)
                <li><span>{{ $loop->iteration }}</span> {{ $leader->user?->name ?? 'Читатель' }} <b>{{ number_format($leader->total,0,',',' ') }} ₽</b></li>
            @endforeach
        </ol>
    @endif
</div>
