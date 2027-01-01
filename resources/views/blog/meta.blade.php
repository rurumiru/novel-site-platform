<footer class="journal-meta">
    @if($post->author)
        <a href="{{ route('users.show',$post->author) }}" wire:navigate>{{ $post->author->name }}</a>
    @endif
    @if($post->is_published)
        <span title="Просмотры"><i class="fa-regular fa-eye"></i> {{ $post->views }}</span>
        <span title="Рекомендации"><i class="fa-regular fa-thumbs-up"></i> {{ $post->recommendations_count }}</span>
        <a title="Комментарии" href="{{ $post->url }}#discussion"><i class="fa-regular fa-comment"></i> {{ $post->comments_count }}</a>
    @else
        <span>Изменено {{ $post->updated_at->format('d.m.Y H:i') }}</span>
    @endif
</footer>
