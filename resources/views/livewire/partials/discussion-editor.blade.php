@php $limit = $isChapter ? 5000 : 2000; @endphp
<form wire:submit="post" class="talk-editor" wire:key="editor-{{ $replyId ?? 'root' }}" x-data="{ stickersOpen: false }">
    <header>
        <b>{{ match(true) {
            (bool)$to=>'Ответ для '.$to, (bool)$postId=>'Комментарий к записи',
            (bool)$isChapter=>'Комментарий к главе', (bool)$reviewId=>'Комментарий к обзору',
            default=>'Комментарий к книге',
        } }}</b>
        <button type="button" aria-label="Закрыть редактор" @if($to) wire:click="cancelAction" @else @click="writing=false" @endif><i class="fa-solid fa-xmark"></i></button>
    </header>
    @if($previewHtml)
        <div class="talk-body talk-preview">{!! $previewHtml !!}</div>
    @else
        <button type="button" class="talk-attachment" x-show="$wire.stickerId" x-cloak @click="$wire.stickerId=null" title="Убрать стикер">
            <img :src="$wire.stickerId ? $el.closest('form').querySelector('[data-sticker-id=&quot;'+$wire.stickerId+'&quot;] img')?.src : null" alt="Стикер">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <div class="talk-caution" x-cloak x-show="$wire.spoiler">Комментарий будет скрыт под спойлером</div>
    <textarea wire:model="draft" rows="3" maxlength="{{ $limit }}" aria-label="Ваш комментарий"
        placeholder="{{ $to ? 'Напишите ответ…' : 'Поделитесь впечатлениями…' }}"
        @keydown.ctrl.enter.prevent="$el.form.requestSubmit()" @keydown.ctrl.b.prevent="wrap('strong')" @keydown.ctrl.i.prevent="wrap('em')"></textarea>
    @endif
    @error('draft')<small role="alert">{{ $message }}</small>@enderror
    <div class="talk-tools">
        @unless($previewHtml)
        @foreach(['strong'=>['bold','Жирный'], 'em'=>['italic','Курсив'], 'u'=>['underline','Подчеркнуть'], 's'=>['strikethrough','Зачеркнуть']] as $tag=>[$icon,$tip])
            <button type="button" @click="wrap('{{ $tag }}')" title="{{ $tip }}" aria-label="{{ $tip }}"><i class="fa-solid fa-{{ $icon }}"></i></button>
        @endforeach
        <button type="button" @click="$wire.spoiler=!$wire.spoiler" :aria-pressed="$wire.spoiler" title="Спойлер" aria-label="Спойлер"><i class="fa-solid fa-eye-slash"></i><span class="talk-label">Спойлер</span></button>
        @if($stickers->isNotEmpty())
            <button type="button" @click="stickersOpen=!stickersOpen" :aria-expanded="stickersOpen" aria-label="Стикеры" title="Стикеры"><i class="fa-regular fa-face-smile"></i></button>
        @endif
        @endunless
        <button type="button" wire:click="preview" title="{{ $previewHtml ? 'Редактировать' : 'Предпросмотр' }}" aria-label="{{ $previewHtml ? 'Редактировать' : 'Предпросмотр' }}" :disabled="!$wire.stickerId && $wire.draft.trim().length<2">
            @if($previewHtml)<i class="fa-solid fa-pen"></i> Редактировать @else<i class="fa-regular fa-eye"></i>@endif
        </button>
        <small x-text="$wire.draft.length+' / {{ $limit }}'"></small>
        <button class="talk-submit" wire:loading.attr="disabled" :disabled="!$wire.stickerId && $wire.draft.trim().length<2">{{ $to ? 'Ответить' : 'Отправить' }}</button>
    </div>
    @if($stickers->isNotEmpty())
        <div class="talk-stickers" x-cloak x-show="stickersOpen && !$wire.previewHtml">
            @foreach($stickers as $sticker)
                <button type="button" data-sticker-id="{{ $sticker->id }}" title="{{ $sticker->name ?? $sticker->slug }}" @click="$wire.stickerId=Number($el.dataset.stickerId); stickersOpen=false">
                    <img loading="lazy" src="{{ $sticker->url }}" alt="{{ $sticker->name ?? $sticker->slug }}">
                </button>
            @endforeach
        </div>
    @endif
</form>
