@php($count = $heroTopAllTime->count())
<section class="ru-feature" aria-label="В центре внимания"
    x-data="{active: 0, start: 0, total: {{ $count }},
        step(n) { this.active = (this.active+n+this.total)%this.total },
        pos(i) { const d = (i-this.active+this.total)%this.total; return d===0 ? 'center' : d===1 ? 'next' : d===this.total-1 ? 'prev' : 'away' }}"
    @keydown.left.prevent="step(-1)" @keydown.right.prevent="step(1)"
    @touchstart.passive="start=$event.touches[0].clientX"
    @touchend.passive="let dx=$event.changedTouches[0].clientX-start; if(Math.abs(dx)>50) step(dx<0?1:-1)">
    <div class="ru-stage">
        @foreach($heroTopAllTime as $book)
            @php($art = \App\Models\Novel::storageUrl($book->cover_image))
            <a href="{{ route('novel.show', $book->id) }}" wire:navigate class="ru-slide"
               data-pos="{{ $loop->first ? 'center' : ($loop->index === 1 ? 'next' : ($loop->last ? 'prev' : 'away')) }}" :data-pos="pos({{ $loop->index }})"
               :tabindex="active === {{ $loop->index }} ? 0 : -1"
               style="--tone:{{ ['#123950','#46245d','#54271c','#16375f','#61172a','#135785','#262253'][$loop->index] }}">
                @if($art)<img class="ru-scene" src="{{ $art }}" alt="" @if($loop->first) fetchpriority="high" @endif>@endif
                <div class="ru-copy">
                    <span class="ru-kicker">RURUMI &nbsp; ✦ &nbsp; {{ $book->genres->first()?->name ?? 'Выбор читателей' }}</span>
                    <h2>{{ $book->title }}</h2>
                    <p>{{ strip_tags($book->description) }}</p>
                    <strong>Открыть книгу &nbsp; →</strong>
                </div>
            </a>
        @endforeach
        @if($count > 1)
            <button type="button" class="ru-back" aria-label="Предыдущая книга" @click="step(-1)">‹</button>
            <button type="button" class="ru-next" aria-label="Следующая книга" @click="step(1)">›</button>
            <div class="ru-dots">
                @foreach($heroTopAllTime as $book)
                    <button type="button" aria-label="{{ $book->title }}" :aria-pressed="active === {{ $loop->index }}" @click="active = {{ $loop->index }}"></button>
                @endforeach
            </div>
        @endif
    </div>
</section>
