@unless($isPreview)
    <div x-show="panel==='comments'" @feed-loaded="commentCount=$event.detail.count" @comment-posted="commentCount=$event.detail.count">
        @livewire('book-discussion', ['novel'=>$novel, 'chapterId'=>$chapter->id], key('chapter-talk-'.$chapter->id))
    </div>
@endunless
