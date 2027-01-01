<dialog x-ref="drawer" class="rv-sheet rv-drawer" :data-panel="panel" aria-labelledby="rv-panel-title"
        @cancel.prevent="close()" @click.self="close()">
    <div class="rv-box">
        <header class="rv-panel-head">
            <button class="rv-icon" x-show="backPanel" type="button" aria-label="К настройкам" @click="open('settings')"><i class="fa-solid fa-chevron-left"></i></button>
            <h2 id="rv-panel-title" x-text="panelTitle"></h2>
            <button class="rv-icon" type="button" aria-label="Закрыть" @click="close()"><svg aria-hidden="true"><use href="#rv-x"/></svg></button>
        </header>
        <div class="rv-scroll" x-ref="panelScroll">
            @include('novel.reader.settings')
            @guest
                <section x-show="panel==='signin'" class="rv-help">
                    <p>Войдите, чтобы добавлять книги в избранное, рекомендовать главы и участвовать в обсуждении.</p>
                    <p>После входа вы вернётесь к этому месту в главе.</p>
                    <a class="rv-primary" :href="loginUrl">Войти и вернуться к чтению</a>
                    <button class="rv-reset" type="button" @click="close()">Продолжить без входа</button>
                </section>
            @endguest
            @include('novel.reader.discussion')
            <section x-show="panel==='history'" class="rv-history">
                @auth
                    @foreach($recent as $visit)
                        <a href="{{ route('novel.read', [$visit->novel_id,$visit->chapter_id]) }}"
                            @if($visit->chapter_id === $chapter->id) aria-current="page" @click.prevent="close()" @else wire:navigate @endif>
                            <img src="{{ \App\Models\Novel::storageUrl($visit->novel->cover_image) ?: asset('rurumi/guide.webp') }}" alt="" loading="lazy">
                            <div>
                                <strong>{{ $visit->novel->title }}</strong><span>{{ $visit->chapter->title }}</span>
                                <small>{{ $visit->chapter_id === $chapter->id ? 'Сейчас' : $visit->updated_at->diffForHumans() }}</small>
                            </div>
                            <b @if($visit->chapter_id === $chapter->id) x-text="Math.round(percent)+'%'" @endif>{{ round($visit->percent) }}%</b>
                        </a>
                    @endforeach
                    <a class="rv-primary" href="{{ route('history') }}" wire:navigate>Вся история чтения</a>
                @else
                    <p class="rv-help-text">Последние главы на этом устройстве. После входа история сохраняется в вашем профиле.</p>
                    <template x-for="row in recent" :key="row.id">
                        <a :href="historyUrl(row)" :aria-current="row.id===id ? 'page' : null" @click="if (row.id===id) { $event.preventDefault(); close() }">
                            <div><strong x-text="row.book"></strong><span x-text="row.title"></span></div>
                            <b x-text="row.id===id ? 'Сейчас' : readState(row.id,0)"></b>
                        </a>
                    </template>
                    <button class="rv-reset" type="button" @click="clearHistory()" x-show="recent.length">Очистить список на устройстве</button>
                @endauth
            </section>
            <div x-show="panel==='share'" class="rv-share">
                <strong>{{ $novel->title }}</strong>
                <p>{{ $chapter->title }}</p>
                <x-share-buttons :url="route('novel.read', [$novel,$chapter])" :title="$chapter->title . ' — ' . $novel->title" size="sm"/>
                <button class="rv-primary" type="button" @click="copyLink()">Скопировать ссылку</button>
            </div>
            <section class="rv-help" x-show="panel==='help'">
                <p>Нажмите на текст, чтобы скрыть панели. Нажмите ещё раз, чтобы их вернуть.</p>
                <p>Перемещайте полоску над заголовком, чтобы перейти к нужному месту главы.</p>
                <p>Сердце добавляет книгу в избранное. Большой палец внизу рекомендует отдельную главу.</p>
                @auth
                    <p>Чтобы сообщить об опечатке, выделите отрывок до 500 знаков. Закладку можно поставить в настройках.</p>
                @else
                    <p>Позиция сохраняется в браузере. Войдите для синхронизации, закладок и обсуждения.</p>
                @endauth
                <dl>
                    <div><dt>Переход между главами</dt><dd>← →</dd></div>
                    <div><dt>Оглавление</dt><dd>T</dd></div>
                    <div><dt>Настройки</dt><dd>S</dd></div>
                    <div><dt>{{ $isPreview ? 'Заметка автору' : 'Комментарии' }}</dt><dd>C</dd></div>
                    <div><dt>Скрыть или вернуть панели</dt><dd>F</dd></div>
                    <div><dt>Закрыть окно</dt><dd>Esc</dd></div>
                </dl>
            </section>
            <section class="rv-note" x-show="panel==='note'">
                <strong x-text="noteLabel"></strong>
                <p x-text="noteBody"></p>
            </section>
            <div class="rv-image" x-show="panel==='image'">
                <img :src="picture || null" alt="Иллюстрация к главе" @click="zoom=!zoom" :class="{zoom}">
            </div>
            @auth
                <form class="rv-form" x-show="['typo','report','beta'].includes(panel)" @submit.prevent="submitForm()">
                    <blockquote x-show="panel==='typo'" x-text="fragment"></blockquote>
                    <label x-show="panel==='report'">Причина
                        <select x-model="reason" :required="panel==='report'">
                            <option value="">Выберите причину</option>
                            @foreach(['Нарушение правил','Неуместный контент','Оскорбления','Плагиат','Спам или реклама','Нечитаемый текст','Другое'] as $reason)
                                <option>{{ $reason }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        <span x-text="panel==='typo' ? 'Исправление (необязательно)' : panel==='beta' ? 'Заметка для автора' : 'Подробности (необязательно)'"></span>
                        <textarea x-model="feedback" rows="6" :maxlength="panel==='beta' ? 2000 : 1000" :required="panel==='beta'"></textarea>
                    </label>
                    <button class="rv-primary" :disabled="busy || (panel==='report' && !reason) || (panel==='beta' && feedback.trim().length<2)" x-text="busy ? 'Отправляем…' : 'Отправить'"></button>
                </form>
            @endauth
        </div>
        <div class="rv-panel-status" x-cloak x-show="message" x-text="message" role="status"></div>
    </div>
</dialog>
