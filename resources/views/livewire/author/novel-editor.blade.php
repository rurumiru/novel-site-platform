@php
    $novelForSidebar = $novel ?? null;
    if ($novel) {
        $totalChapters = $novel->chapters()->count();
    }
@endphp

<div class="studio" x-data="{ activeTab: 'settings' }"
     x-bind:class="(activeTab === 'chapters' && {{ $novelForSidebar ? 'true' : 'false' }}) ? 'editor-with-sidebar' : 'editor-shell'">

    @if($novelForSidebar)
    <template x-if="activeTab === 'chapters'">
        <div>
            @include('livewire.author.partials.editor-sidebar', ['novel' => $novelForSidebar, 'currentChId' => null])
        </div>
    </template>
    @endif

    <div x-bind:class="(activeTab === 'chapters' && {{ $novelForSidebar ? 'true' : 'false' }}) ? 'editor-main' : ''">

        <header class="studio-heading">
            <div>
                <a href="{{ route('my-novels') }}"><i class="fa-solid fa-chevron-left"></i> Мои тайтлы</a>
                <h1>{{ $novel?->title ?? 'Новый тайтл' }}</h1>
            </div>
            @if($novel && !$isEditor)
                <a href="{{ route('author.novel.import', $novelId) }}">Импорт глав</a>
                <a href="{{ route('novel.show', $novelId) }}">Открыть страницу ↗</a>
            @endif
        </header>
        @if(session('success'))<p role="status" class="studio-notice">{{ session('success') }}</p>@endif
        @if(!$isEditor)
        @if($novelId)
        <div class="ne-tabs">
            <button type="button" @click="activeTab = 'settings'" :class="activeTab === 'settings' ? 'ne-tab on' : 'ne-tab'">
                <i class="fa-solid fa-sliders"></i> О тайтле
            </button>
            <button type="button" @click="activeTab = 'chapters'" :class="activeTab === 'chapters' ? 'ne-tab on' : 'ne-tab'">
                <i class="fa-solid fa-list-ol"></i> Содержание
                <span class="ne-tab-count">{{ $totalChapters ?? 0 }}</span>
            </button>
            <button type="button" @click="activeTab = 'team'" :class="activeTab === 'team' ? 'ne-tab on' : 'ne-tab'">
                <i class="fa-solid fa-users"></i> Команда
            </button>
        </div>
        @endif

        <div x-show="activeTab === 'settings'" x-cloak>
            <form wire:submit="save" class="studio-form" novalidate>
                <aside>
                    @foreach(['cover_image'=>['Обложка',$existingCover,'2:3 · до 5 МБ'], 'background_image'=>['Баннер',$existingBackground,'16:9 · до 10 МБ']] as $field=>[$label,$path,$hint])
                        <label class="studio-upload">
                            {{ $label }}
                            <span>
                                @if($this->$field)
                                    <img src="{{ $this->$field->temporaryUrl() }}" alt="{{ $label }}">
                                @elseif($path)
                                    <img src="{{ \App\Models\Novel::storageUrl($path) }}" alt="{{ $label }}">
                                @else
                                    <i class="fa-regular fa-image"></i>
                                @endif
                                <b>{{ $path || $this->$field ? 'Заменить' : 'Выбрать файл' }}</b>
                                <input type="file" wire:model="{{ $field }}" accept="image/jpeg,image/png,image/webp,image/gif">
                            </span>
                            <small>{{ $hint }}</small>
                            <small wire:loading wire:target="{{ $field }}">Загрузка…</small>
                            @error($field)<em>{{ $message }}</em>@enderror
                        </label>
                    @endforeach
                    <small>JPG, PNG, GIF или WebP</small>
                </aside>
                <div class="studio-fields">
                    <fieldset>
                        <legend>Основная информация</legend>
                        <label>Название *
                            <input wire:model="title" maxlength="255" placeholder="Название произведения" required>
                            @error('title')<em>{{ $message }}</em>@enderror
                        </label>
                        <div>Аннотация *
                            {{ $this->form }}
                            @error('description')<em>{{ $message }}</em>@enderror
                        </div>
                        <div class="studio-pair">
                            <label>Псевдоним<input wire:model="author_name" maxlength="255" placeholder="{{ auth()->user()->name }}"></label>
                            <label>Статус<select wire:model="status">
                                <option value="ongoing">Выходит</option>
                                <option value="completed">Завершён</option>
                                <option value="hiatus">Заморожен</option>
                            </select></label>
                        </div>
                        @if(auth()->user()->hasRole('super_admin'))
                            <label><input type="checkbox" wire:model="is_adult"> Только для взрослых (18+)</label>
                        @endif
                    </fieldset>
                    @foreach(['genres'=>['Жанры',$allGenres], 'tags'=>['Теги',$allTags]] as $key=>[$label,$options])
                        @if($options->isNotEmpty())
                            <fieldset x-data="{query:''}">
                                <legend>{{ $label }} <small x-text="$wire.{{ $key }}.length"></small></legend>
                                @if($options->count()>10)
                                    <input type="search" x-model="query" placeholder="Найти по названию" aria-label="Поиск — {{ $label }}">
                                @endif
                                <div class="studio-options">
                                    @foreach($options as $option)
                                        <label x-show="$el.textContent.toLowerCase().includes(query.trim().toLowerCase())">
                                            <input type="checkbox" wire:model.number="{{ $key }}" value="{{ $option->id }}">
                                            {{ $option->name }}
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endif
                    @endforeach
                    <fieldset>
                        <legend>Об издании</legend>
                        <div class="studio-pair">
                            <label>Автор оригинала<input wire:model="original_author" maxlength="255" placeholder="Для перевода"></label>
                            <label>Год выпуска<input type="number" wire:model="release_year" min="1900" max="2100" placeholder="{{ date('Y') }}">
                                @error('release_year')<em>{{ $message }}</em>@enderror
                            </label>
                        </div>
                        <label>Ссылка на оригинал<input type="url" wire:model="original_source" maxlength="255" placeholder="https://">
                            @error('original_source')<em>{{ $message }}</em>@enderror
                        </label>
                        <label>Примечание<textarea wire:model="extra_info" maxlength="5000" rows="3"></textarea></label>
                    </fieldset>
                    <fieldset>
                        <legend>Доступ к главам</legend>
                        <div class="studio-pair">
                            <label>Подписка, ₽<input type="number" wire:model="price" min="0" step="0.01">
                                <small>При нулевой цене главы продаются отдельно.</small>
                            </label>
                            <label>Открывать по главе каждые N дней<input type="number" wire:model="auto_unlock_interval_days" min="1" max="365" placeholder="Отключено">
                                <small>От 1 до 365 дней. Оставьте пустым для отключения.</small>
                            </label>
                        </div>
                    </fieldset>
                    @if($errors->any())
                        <div role="alert">@foreach(array_unique($errors->all()) as $message)<em>{{ $message }}</em>@endforeach</div>
                    @endif
                    <footer>
                        <a href="{{ route('my-novels') }}">Отмена</a>
                        <button type="submit" wire:loading.attr="disabled">
                            <span wire:loading.remove>{{ $novelId ? 'Сохранить изменения' : (auth()->user()->can_create_novels || auth()->user()->hasRole('super_admin') ? 'Создать тайтл' : 'Отправить на модерацию') }}</span>
                            <span wire:loading>Подождите…</span>
                        </button>
                    </footer>
                </div>
            </form>
            <x-filament-actions::modals />
        </div>

        @if($novel)
        <div x-show="activeTab === 'chapters'" x-cloak>
            <section class="editor-section">
                @livewire('author.chapter-manager', ['novel' => $novel, 'isEditor' => $isEditor, 'editorCanReadPaid' => $editorCanReadPaid], key($novel->id))
            </section>
        </div>

        <div x-show="activeTab === 'team'" x-cloak>

            @if(!$isEditor)
            <section class="editor-section" style="margin-bottom:20px;">
                <h2 style="display:flex;align-items:center;gap:8px;">
                    <i class="fa-solid fa-people-group" style="color:var(--accent);"></i>
                    Команда переводчиков
                    <span style="font-size:11px;font-weight:400;color:var(--text-muted);margin-left:4px;">Привяжите команду и настройте доли дохода</span>
                </h2>
                @livewire('author.novel-team-manager', ['novel' => $novel], key('team-mgr-'.$novel->id))
            </section>
            @endif

            <div class="editor-grid" style="grid-template-columns:repeat(3, 1fr);">
                <section class="editor-section">
                    <h2><i class="fa-solid fa-pen-nib" style="color:var(--accent); margin-right:6px;"></i>Редакторы</h2>
                    <p style="font-size:12px; color:var(--text-muted); margin:0 0 14px;">Работа над текстом. Можно дать доступ к платным главам.</p>
                    @livewire('author.editor-manager', ['novel' => $novel], key('editors-'.$novel->id))
                </section>
                <section class="editor-section">
                    <h2><i class="fa-solid fa-users" style="color:var(--accent); margin-right:6px;"></i>Бета-ридеры</h2>
                    <p style="font-size:12px; color:var(--text-muted); margin:0 0 14px;">Читают неопубликованные и платные главы бесплатно.</p>
                    @livewire('author.beta-reader-manager', ['novel' => $novel], key('beta-'.$novel->id))
                </section>
                <section class="editor-section">
                    <h2><i class="fa-solid fa-rocket" style="color:#f59e0b; margin-right:6px;"></i>Продвижение</h2>
                    <p style="font-size:12px; color:var(--text-muted); margin:0 0 14px;">Главная страница или топ каталога.</p>
                    @livewire('author.promote-novel', ['novel' => $novel], key('promo-'.$novel->id))
                </section>
            </div>
        </div>
        @endif

        @else
        
        @if($novel)
            <section class="editor-section">
                @livewire('author.chapter-manager', ['novel' => $novel, 'isEditor' => $isEditor, 'editorCanReadPaid' => $editorCanReadPaid], key($novel->id))
            </section>
        @endif
        @endif
    </div>

</div>
