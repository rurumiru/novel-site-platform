@extends('layouts.app')
@section('title','Жалобы — Форум Rurumi')
@section('content')
<div class="journal board">
    <nav class="journal-trail"><a href="{{ route('forum.index') }}"><i class="fa-solid fa-arrow-left"></i>Форум</a></nav>
    <header class="journal-top"><h1>Жалобы на форуме</h1><span>В очереди — {{ $reports->total() }}</span></header>
    <section class="board-list">
        @forelse($reports as $report)
            @php
                $target = $report->reportable;
                $topic = $target instanceof \App\Forum\Models\Post ? $target->thread : $target;
            @endphp
            <article class="board-case">
                <div class="journal-kind">
                    <b>{{ ['spam'=>'Спам','abuse'=>'Оскорбления','offtopic'=>'Не по теме','nsfw'=>'Недопустимый контент'][$report->reason] ?? 'Другое' }}</b>
                    {{ $report->reporter?->name }} · {{ $report->created_at->format('d.m.Y H:i') }}
                </div>
                @if($topic)
                    <a class="journal-title" href="{{ $target->url() }}"><h2>{{ $topic->title }} <i class="fa-solid fa-angle-right"></i></h2></a>
                    <p>{{ $target->author?->name }} · {{ \App\Services\ReviewContent::excerpt($target->body_html ?? '',220) }}</p>
                @else <p>Публикация удалена</p> @endif
                @if($report->comment)<blockquote>{{ $report->comment }}</blockquote>@endif
                <form action="{{ route('forum.moderation.reports.resolve',$report) }}" method="POST" class="journal-actions">@csrf
                    <button class="ink-btn" name="status" value="accepted">Принять</button>
                    <button class="ink-btn outline" name="status" value="rejected">Отклонить</button>
                </form>
            </article>
        @empty
            <div class="journal-empty"><i class="fa-regular fa-circle-check"></i><h2>Все жалобы рассмотрены</h2></div>
        @endforelse
    </section>
    @include('forum.partials.pages',['pager'=>$reports])
</div>
@endsection
