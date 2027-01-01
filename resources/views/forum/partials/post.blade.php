<article id="post-{{ $post->id }}" class="talk-entry" x-data="{open:true}" @board-expand.window="open=$event.detail">
    <header>
        <div>
            @if($post->author)
                <a class="talk-name" href="{{ route('users.show',$post->author) }}">{{ $post->author->name }}</a>
            @else <b>Читатель</b> @endif
            @if($post->user_id === $thread->user_id)<span class="talk-author">Автор темы</span>@endif
            <time>{{ $post->created_at->format('d.m.Y · H:i') }}{{ $post->edited_at?' · изменено':'' }}</time>
        </div>
        @if($post->author)
            <a class="talk-avatar" href="{{ route('users.show',$post->author) }}" aria-label="{{ $post->author->name }}">
                @if($post->author->avatar)<img loading="lazy" src="{{ $post->author->avatar_url }}" alt="">@else{{ $post->author->initials }}@endif
            </a>
        @endif
    </header>
    <div class="talk-body">
        @if($depth > 0)<a class="board-address" href="#post-{{ $post->parent_id }}"><i class="fa-solid fa-reply"></i> {{ $post->parent->author?->name }}</a>@endif
        {!! $post->body_html !!}
    </div>
    <div class="talk-actions">
        @if($post->replies->count())
            <button class="talk-show" @click="open=!open" :aria-expanded="open"><i class="fa-solid" :class="open?'fa-chevron-up':'fa-chevron-down'"></i> Ответы ({{ $post->replies->count() }})</button>
        @endif
        @if($canReply)
            <button @click="write({{ $post->id }},@js($post->author?->name))"><i class="fa-solid fa-reply"></i> Ответить</button>
        @endif
        @include('forum.partials.reaction',['item'=>$post,'main'=>false])
        <button aria-label="Скопировать ссылку" title="Скопировать ссылку" @click="copyLink(@js($post->url()))"><i class="fa-solid fa-link"></i></button>
        @auth
            @can('update',$post)
                <button title="Редактировать ответ" aria-label="Редактировать ответ" @click="edit(@js(route('forum.posts.update',$post)),@js(\App\Forum\Support\ReplyContent::unpack($post->body)))"><i class="fa-regular fa-pen-to-square"></i></button>
            @endcan
            @can('delete',$post)
                <button title="Удалить ответ" aria-label="Удалить ответ" @click="removeItem(@js(route('forum.posts.destroy',$post)))"><i class="fa-regular fa-trash-can"></i></button>
            @endcan
            @if(auth()->id() !== $post->user_id)
                <button title="Пожаловаться" aria-label="Пожаловаться" @click="report(@js(route('forum.posts.report',$post)))"><i class="fa-regular fa-flag"></i></button>
            @endif
        @endauth
    </div>
    @if($post->replies->count())
        <div class="talk-replies" x-show="open">
            @foreach($post->replies as $child)
                @include('forum.partials.post',['post'=>$child,'depth'=>$depth+1])
            @endforeach
        </div>
    @endif
</article>
