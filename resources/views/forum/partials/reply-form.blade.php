<dialog class="journal-dialog board-composer" x-ref="composer" aria-labelledby="reply-caption" @cancel.prevent="closeEditor()">
    <div>
        <button class="journal-close" aria-label="Закрыть" @click="closeEditor()"><i class="fa-solid fa-xmark"></i></button>
        <h2 x-text="caption" id="reply-caption"></h2>
        <form @submit.prevent="sendReply()" @keydown.ctrl.enter.prevent="sendReply()">
            <div class="board-tools">
                <button type="button" aria-label="Жирный" title="Жирный" @click="format('**')"><i class="fa-solid fa-bold"></i></button>
                <button type="button" aria-label="Курсив" title="Курсив" @click="format('*')"><i class="fa-solid fa-italic"></i></button>
                <button type="button" aria-label="Цитата" title="Цитата" @click="format('> ')"><i class="fa-solid fa-quote-left"></i></button>
                @if($stickers->count())
                    <button type="button" @click="palette=!palette" :aria-expanded="palette" title="Стикеры" aria-label="Стикеры"><i class="fa-regular fa-face-smile"></i></button>
                @endif
                <button type="button" @click="previewReply()" :disabled="submitting" x-text="preview?'К тексту':'Предпросмотр'"></button>
            </div>
            <div class="board-palette" x-show="palette" x-cloak>
                @foreach($stickers as $sticker)
                    <button type="button" @click="draft.sticker=@js($sticker->slug);palette=false;preview=''" :aria-pressed="draft.sticker===@js($sticker->slug)">
                        <img loading="lazy" src="{{ $sticker->url }}" alt="{{ $sticker->name ?: $sticker->slug }}">
                    </button>
                @endforeach
            </div>
            <div x-show="!preview">
                @foreach($stickers as $sticker)
                    <button type="button" class="board-picked" x-cloak x-show="draft.sticker===@js($sticker->slug)" @click="draft.sticker=''" aria-label="Убрать стикер">
                        <img loading="lazy" src="{{ $sticker->url }}" alt=""><i class="fa-solid fa-xmark"></i>
                    </button>
                @endforeach
                <textarea x-ref="answer" x-model="draft.body" maxlength="30000" rows="6" placeholder="Напишите ответ…" aria-label="Текст ответа"></textarea>
            </div>
            <div class="talk-body board-preview" x-show="preview" x-html="preview"></div>
            <div class="board-options">
                <label><input type="checkbox" x-model="draft.spoiler" @change="preview=''"> Скрыть под спойлером</label>
                <small x-text="draft.body.length+' / 30 000'"></small>
            </div>
            <p role="alert" x-text="error" x-show="error"></p>
            <footer>
                <button type="button" class="ink-btn outline" @click="closeEditor()">Отмена</button>
                <button class="ink-btn" :disabled="submitting" x-text="editUrl?'Сохранить':'Отправить'"></button>
            </footer>
        </form>
    </div>
</dialog>
