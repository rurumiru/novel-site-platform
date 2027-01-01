<section class="rv-settings" x-show="panel==='settings'">
    <div class="rv-options rv-paper" role="group" aria-label="Фон страницы">
        @foreach(['auto'=>'Сайт','light'=>'Белый','sepia'=>'Сепия','dark'=>'Ночь'] as $value=>$label)
            <button type="button" @click="setPaper('{{ $value }}')" :aria-pressed="theme==='{{ $value }}'">
                <span data-color="{{ $value }}">Аа</span>{{ $label }}
            </button>
        @endforeach
    </div>
    <div class="rv-options rv-faces" role="group" aria-label="Гарнитура">
        <button type="button" @click="setFace('sans')" :aria-pressed="face==='sans'">Без засечек</button>
        <button type="button" @click="setFace('serif')" :aria-pressed="face==='serif'">С засечками</button>
    </div>
    @foreach(['size'=>'Размер букв','leading'=>'Межстрочный интервал','gap'=>'Отступ между абзацами','width'=>'Ширина текста'] as $prop=>$label)
        <div class="rv-adjust rv-{{ $prop }}">
            <span>{{ $label }}</span>
            <button type="button" aria-label="Уменьшить — {{ $label }}" :disabled="atLimit('{{ $prop }}', -1)" @click="adjust('{{ $prop }}',-1)">−</button>
            <output x-text="displayValue('{{ $prop }}')"></output>
            <button type="button" aria-label="Увеличить — {{ $label }}" :disabled="atLimit('{{ $prop }}', 1)" @click="adjust('{{ $prop }}',1)">+</button>
        </div>
    @endforeach
    <button class="rv-reset" type="button" @click="defaults()">Вернуть стандартное оформление</button>
    <div class="rv-menu">
        <button type="button" @click="focusMode(true)"><i class="fa-regular fa-eye-slash"></i>Скрыть панели <kbd>F</kbd></button>
        <button type="button" x-show="canFullscreen" @click="fullscreen()"><i class="fa-solid fa-expand"></i><span x-text="full ? 'Выйти из полноэкранного режима' : 'На весь экран'"></span></button>
        <button class="rv-guide-toggle" type="button" @click="toggleGuide()" :aria-pressed="guide"><i class="fa-regular fa-face-smile"></i>Помощница <b x-text="guide ? 'Вкл.' : 'Выкл.'"></b></button>
        @auth
            <button type="button" @click="bookmark()" :disabled="bookmarkBusy"><i class="fa-regular fa-bookmark"></i><span x-text="saved ? 'Убрать закладку' : 'Поставить закладку здесь'"></span></button>
            <button type="button" x-show="saved" @click="close();go(mark,true)"><i class="fa-solid fa-bookmark"></i>К закладке <b x-text="Math.round(mark)+'%'"></b></button>
            @if($isBetaReader)
                <button type="button" @click="open('beta')"><i class="fa-regular fa-pen-to-square"></i>Заметка автору</button>
            @endif
        @endauth
        <button type="button" @click="open('share')"><i class="fa-solid fa-arrow-up-from-bracket"></i>Поделиться главой</button>
        <button type="button" @click="open('help')"><i class="fa-regular fa-circle-question"></i>Как пользоваться читалкой <kbd>?</kbd></button>
        @auth
            <button type="button" @click="open('report')"><i class="fa-regular fa-flag"></i>Пожаловаться на главу</button>
        @endauth
    </div>
</section>
