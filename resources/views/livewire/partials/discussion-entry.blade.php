@php
    $person = $entry->user;
    $name = $person?->name ?? 'Читатель';
    $ref = $entry->commentable_type === \App\Models\Chapter::class ? $entry->commentable_id : null;
    $children = $entry->relationLoaded('replies') ? $entry->replies : collect();
    $entryId = $entry->id;
@endphp
<article class="talk-entry" wire:key="entry-{{ $entryId }}" id="comment-{{ $entryId }}">
    <header>
        <div>
            @if($person)
                <a class="talk-name" href="{{ route('users.show', $person) }}" wire:navigate>{{ $name }}</a>
                @if($person->id === $author)<small class="talk-author">{{ $postId ? 'Автор записи' : ($reviewId ? 'Автор обзора' : 'Автор') }}</small>@endif
                @foreach($person->getDisplayBadges() as $badge)
                    <i class="fa-solid {{ $badge['icon'] }}" title="{{ $badge['label'] }}" aria-label="{{ $badge['label'] }}"></i>
                @endforeach
            @else
                <b>{{ $name }}</b>
            @endif
            <time datetime="{{ $entry->created_at?->toAtomString() }}" title="{{ $entry->created_at?->format('d.m.Y H:i') }}">{{ $entry->created_at?->format('d.m.y · H:i') }}</time>
            @if(!$depth && !$chapterId && $novelId)
                @if($ref)
                    <a class="talk-source" href="{{ route('novel.read',[$novelId,$ref]) }}" wire:navigate><i class="fa-regular fa-file-lines"></i>{{ $titles[$ref] ?? 'К главе' }} <i class="fa-solid fa-angle-right"></i></a>
                @else
                    <span class="talk-source">О книге</span>
                @endif
            @endif
        </div>
        @if($person)
            <a class="talk-avatar" href="{{ route('users.show', $person) }}" aria-label="Профиль {{ $name }}" wire:navigate>
                @if($person->avatar)
                    <img src="{{ $person->avatar_url }}" alt="" loading="lazy">
                @else
                    {{ mb_strtoupper(mb_substr($name, 0, 1)) }}
                @endif
            </a>
        @endif
    </header>
    <div class="talk-body">{!! \App\Services\CommentContentRenderer::toSafeHtml($entry->content) !!}</div>
    <div class="talk-actions">
        @if($children->isNotEmpty())
            <button type="button" class="talk-show" @click="toggle({{ $entryId }})" :aria-expanded="visible({{ $entryId }})">
                <i class="fa-solid" :class="visible({{ $entryId }})?'fa-angle-up':'fa-angle-down'"></i> Ответы ({{ $children->count() }})
            </button>
        @endif
        @auth
            <button type="button" wire:click="respond({{ $entryId }})" wire:loading.attr="disabled"><i class="fa-solid fa-reply"></i>Ответить</button>
        @else
            <a @if($chapterId) :href="loginUrl" @else href="{{ $login }}" @endif><i class="fa-solid fa-reply"></i>Ответить</a>
        @endauth
        @foreach(['recommend'=>['Рекомендовать','thumbs-up',$entry->recommended_by_me,$entry->recommendations_count], 'like'=>['Нравится','heart',$entry->liked_by_me,$entry->likes_count]] as $kind=>[$label,$icon,$active,$amount])
            <button type="button" title="{{ $label }}" aria-label="{{ $label }} · {{ $amount }}" aria-pressed="{{ $active ? 'true' : 'false' }}"
                @auth wire:click="react({{ $entryId }},'{{ $kind }}')" wire:loading.attr="disabled"
                @else @click="location.assign({{ $chapterId ? 'loginUrl' : \Illuminate\Support\Js::from($login) }})" @endauth>
                <i class="{{ $active ? 'fa-solid' : 'fa-regular' }} fa-{{ $icon }}"></i><span class="talk-label">{{ $label }}</span>{{ $amount }}
            </button>
        @endforeach
        @if(!$person || auth()->id() !== $person->id)
            <button type="button" aria-label="Пожаловаться" title="{{ $entry->reported_by_me ? 'Жалоба отправлена' : 'Пожаловаться' }}" @disabled($entry->reported_by_me)
                @auth wire:click="flag({{ $entryId }})" @else @click="location.assign({{ $chapterId ? 'loginUrl' : \Illuminate\Support\Js::from($login) }})" @endauth>
                <i class="fa-regular fa-flag"></i><span class="talk-label">{{ $entry->reported_by_me ? 'Отправлено' : 'Жалоба' }}</span>
            </button>
        @endif
    </div>
    @if($replyId === $entryId)
        @include('livewire.partials.discussion-editor',['to'=>$name,'isChapter'=>(bool)$ref])
    @endif
    @if($reportId === $entryId)
        <form wire:submit="submitReport" class="talk-flag" wire:key="flag-{{ $entryId }}">
            <b>Пожаловаться на комментарий</b>
            <select wire:model="reason" aria-label="Причина жалобы" required>
                <option value="">Выберите причину</option>
                @foreach(['Оскорбления','Спам и реклама','Открытый спойлер','Нарушение правил','Другое'] as $value)
                    <option>{{ $value }}</option>
                @endforeach
            </select>
            <textarea wire:model="details" maxlength="1000" rows="2" placeholder="Подробности (необязательно)" aria-label="Подробности жалобы"></textarea>
            @error('reason')<small role="alert">{{ $message }}</small>@enderror
            @error('details')<small role="alert">{{ $message }}</small>@enderror
            <div><button type="button" wire:click="cancelAction">Отмена</button><button class="talk-submit">Отправить жалобу</button></div>
        </form>
    @endif
    @if($children->isNotEmpty())
        <div class="talk-replies" x-cloak x-show="visible({{ $entryId }})">
            @foreach($children as $child)
                @include('livewire.partials.discussion-entry', ['entry'=>$child,'depth'=>$depth+1])
            @endforeach
        </div>
    @endif
</article>
