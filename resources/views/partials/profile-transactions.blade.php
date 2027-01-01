<div class="ra-heading ra-balance">
    <div><small>Доступный баланс</small><h2>{{ number_format((float)$user->balance,2,',',' ') }} ₽</h2></div>
    @livewire('redeem-promo-code')
</div>
<h2>История операций</h2>
@forelse($payments as $payment)
    <div class="ra-record">
        <div><small>{{ $payment->created_at?->format('d.m.Y · H:i') }} · {{ $payment->uid }}</small>
            <h3>{{ $payment->description ?: 'Операция' }}</h3>
        </div>
        <div>
            <strong>{{ number_format((float)$payment->amount,2,',',' ') }} ₽</strong>
            <small>{{ match($payment->status){'completed'=>'Выполнено','pending'=>'В обработке','failed'=>'Ошибка','cancelled'=>'Отменено','rejected'=>'Отклонено',default=>$payment->status} }}</small>
        </div>
    </div>
@empty
    <p class="ra-empty ra-gap">Здесь появятся операции по счёту.</p>
@endforelse
{{ $payments->links('partials.book-pages') }}
