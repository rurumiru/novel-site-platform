@if($items->isNotEmpty())
<section>
    <h2>{{ $caption }}</h2>
    <div class="journal-ranked">
        @foreach($items as $item)
            <a href="{{ $item->url() }}">
                <em>{{ $loop->iteration }}</em>
                <span><b>{{ $item->title }}</b><small>{{ $item->section->name }} · <i class="fa-regular fa-comment"></i> {{ $item->reply_count }}</small></span>
            </a>
        @endforeach
    </div>
</section>
@endif
