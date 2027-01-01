@php
    $endpoint = $main ? route('forum.threads.react',$item->slug) : route('forum.posts.react',$item);
    $counts = $item->reactions->countBy('emoji');
    $mine = $item->reactions->where('user_id',auth()->id())->pluck('emoji');
@endphp
@auth
    <div class="board-react" x-data="forumReactions(@js($endpoint),@js($counts),@js($mine))" @click.outside="menu=false" @keydown.escape="menu=false">
        <button type="button" class="{{ $main?'ink-btn':'' }}" @click="react('like')" :disabled="busy" :aria-pressed="mine.includes('like')" aria-label="Нравится">
            <i :class="mine.includes('like')?'fa-solid':'fa-regular'" class="fa-thumbs-up"></i>
            @if($main) Нравится @endif <span x-text="counts.like || 0"></span>
        </button>
        <button type="button" class="{{ $main?'ink-btn outline':'' }}" @click="menu=!menu" :aria-expanded="menu" title="Другие реакции" aria-label="Другие реакции">
            <i class="fa-regular fa-face-smile"></i><span x-show="rest" x-text="rest"></span>
        </button>
        <div class="board-emotes" x-show="menu" x-cloak>
            @foreach(['heart'=>['❤️','Люблю'],'fire'=>['🔥','Огонь'],'laugh'=>['😄','Смешно'],'sad'=>['😢','Грустно'],'angry'=>['😠','Злюсь']] as $type=>[$symbol,$text])
                <button title="{{ $text }}" aria-label="{{ $text }}" :aria-pressed="mine.includes('{{ $type }}')" @click="react('{{ $type }}')" :disabled="busy">
                    {{ $symbol }}<small x-text="counts.{{ $type }} || 0"></small>
                </button>
            @endforeach
        </div>
    </div>
@else
    <a class="{{ $main?'ink-btn':'' }}" href="{{ $login }}" title="Войти, чтобы отреагировать"><i class="fa-regular fa-thumbs-up"></i>
        @if($main) Реакции @endif {{ $item->reactions_count }}
    </a>
@endauth
