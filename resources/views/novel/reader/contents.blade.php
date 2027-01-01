<dialog id="rv-toc" class="rv-sheet rv-contents" x-ref="toc" aria-labelledby="rv-toc-title"
        @cancel.prevent="close()" @click.self="if(!pinned) close()">
    <div class="rv-box">
        <header class="rv-panel-head">
            <h2 id="rv-toc-title">Оглавление</h2>
            <button type="button" class="rv-pin" @click="pin()" :aria-pressed="pinned" :title="pinned ? 'Открепить оглавление' : 'Закрепить слева'">
                <i class="fa-solid fa-thumbtack"></i><span x-text="pinned ? 'Открепить' : 'Закрепить'"></span>
            </button>
            <button class="rv-icon" type="button" aria-label="Закрыть оглавление" @click="toggleToc()"><svg aria-hidden="true"><use href="#rv-x"/></svg></button>
        </header>
        <a class="rv-book" href="{{ route('novel.show', $novel) }}" wire:navigate>
            <img src="{{ \App\Models\Novel::storageUrl($novel->cover_image) ?: asset('rurumi/guide.webp') }}" alt="">
            <div><strong>{{ $novel->title }}</strong><small>Глава {{ $index + 1 }} из {{ $contents->count() }} · {{ $minutes }} мин чтения</small></div>
            <i class="fa-solid fa-chevron-right"></i>
        </a>
        <div class="rv-seek" x-show="scrollable">
            <label for="rv-position">Позиция в главе <output x-text="Math.round(target)+'%'"></output></label>
            <input id="rv-position" type="range" min="0" max="100" step="1" x-model.number="target">
            <button type="button" @click="seek()" :disabled="Math.abs(target-percent)<0.5">Перейти</button>
        </div>
        <div class="rv-find">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" aria-label="Поиск глав" placeholder="Название или номер" x-model.debounce.120ms="query">
            <button type="button" @click="reverse = !reverse" :title="reverse ? 'Сначала старые' : 'Сначала новые'" aria-label="Изменить порядок глав" :aria-pressed="reverse">
                <i class="fa-solid" :class="reverse ? 'fa-arrow-up-wide-short' : 'fa-arrow-down-wide-short'"></i>
            </button>
        </div>
        <div class="rv-scroll rv-list" x-ref="list" :class="{ 'reverse': reverse }">
            @foreach($contents as $i => $item)
                @php
                    $active = $item->id === $chapter->id;
                    $locked = $item->is_locked && !$unlocked->contains($item->id);
                    $label = $volumeNames->get($item->volume_id, 'Без тома');
                @endphp
                @if($volumeNames->isNotEmpty() && ($loop->first || $contents[$i-1]->volume_id !== $item->volume_id))
                    <strong class="rv-volume" x-show="!query.trim() && !reverse">{{ $label }}</strong>
                @endif
                <a class="rv-row" href="{{ route('novel.read', [$novel, $item]) }}" @if($active) aria-current="page" @click.prevent="if(!pinned) close()" @else wire:navigate @endif
                   data-index="{{ $i+1 }}" data-name="{{ $item->title }}" data-id="{{ $item->id }}" x-show="matches($el)">
                    <small>{{ $i+1 }}</small>
                    <span>{{ $item->title }}
                        @if(!$item->is_published || $item->published_at?->isFuture())<small>Предпросмотр</small>@endif
                        @if($volumeNames->count() > 1)<small x-show="reverse || query.trim()">{{ $label }}</small>@endif
                    </span>
                    @if($active)
                        <em>Сейчас</em>
                    @elseif($locked)
                        <i class="fa-solid fa-lock" aria-label="Закрытая глава"></i>
                    @elseif($marks->has($item->id))
                        <i class="fa-solid fa-bookmark" aria-label="Есть закладка"></i>
                    @else
                        <em x-text="readState({{ $item->id }}, {{ (float)$progress->get($item->id, 0) }})"></em>
                    @endif
                </a>
            @endforeach
            <p class="rv-empty" x-show="query.trim() && !hasResults()">Глав с таким названием или номером нет.</p>
        </div>
        <button class="rv-current" type="button" @click="showCurrent()">К текущей главе</button>
    </div>
</dialog>
