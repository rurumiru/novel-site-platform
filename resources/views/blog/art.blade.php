@if($post->image_url)
    <img src="{{ $post->image_url }}" alt="{{ $post->title }}" loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}" decoding="async">
@else
    <span aria-label="{{ $post->title }}"><i class="fa-solid fa-{{ match($post->section) {
        'interview'=>'microphone-lines','selection'=>'book-open','guide'=>'compass','recruitment'=>'user-group', default=>'newspaper',
    } }}"></i></span>
@endif
