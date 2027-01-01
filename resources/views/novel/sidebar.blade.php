<aside class="book-rail" aria-label="Об авторе и книге">
    @if($novel->publisher)
        <section id="support">
            <h3 class="rail-heading">Поддержка автора</h3>
            <div class="rail-author">
                <a class="author-line" href="{{ route('users.show',$novel->publisher) }}" wire:navigate>
                    @include('partials.author-avatar',['user'=>$novel->publisher])
                    <div>
                        <small>Автор · {{ $novel->publisher->novels_count }} кн.</small>
                        <strong>{{ $novel->publisher->name }}</strong>
                    </div>
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
                @if($novel->publisher->bio)<p>{{ \Illuminate\Support\Str::limit($novel->publisher->bio,160) }}</p>@endif
                @livewire('donate-button', ['novel'=>$novel])
                <div class="rail-actions">
                    <a href="{{ route('users.show',$novel->publisher) }}" wire:navigate>Профиль автора</a>
                    @auth
                        @if(auth()->id() !== $novel->user_id)
                            <a href="{{ route('messages.user',$novel->user_id) }}" aria-label="Написать автору"><i class="fa-regular fa-envelope"></i></a>
                        @endif
                    @endauth
                </div>
            </div>
        </section>
    @endif

    @foreach([['Другие книги автора', $otherBooks], ['Похожие истории', $similar]] as [$heading,$books])
        @if($books->isNotEmpty())
            <section class="rail-section">
                <h3>
                    <a wire:navigate href="{{ $loop->first ? route('users.show',$novel->publisher) : route('catalog',['genre'=>$novel->genres->first()?->id]) }}">
                        {{ $heading }} <i class="fa-solid fa-chevron-right"></i>
                    </a>
                </h3>
                <div class="rail-books">
                    @foreach($books as $book)
                        <a href="{{ route('novel.show',$book) }}" wire:navigate>
                            <x-eriiba.cover :novel="$book"/>
                            <div>
                                <strong>{{ $book->title }}</strong>
                                <span class="rail-status">{{ $book->status === 'completed' ? 'Завершён' : ($book->status === 'hiatus' ? 'Заморожен' : 'Выходит') }}</span>
                                <small>{{ $book->genres->first()?->name ?? 'Новелла' }} · {{ $book->published_chapters_count }} гл.</small>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
    <section class="rail-section">
        <h3>О книге</h3>
        <dl class="edition-facts">
            @if($novel->release_year)<div><dt>Год</dt><dd>{{ $novel->release_year }}</dd></div>@endif
            @if($novel->original_author)<div><dt>Автор оригинала</dt><dd>{{ $novel->original_author }}</dd></div>@endif
            @if(preg_match('~^https?://~i',$novel->original_source ?? ''))
                <div><dt>Источник</dt><dd><a target="_blank" rel="noopener" href="{{ $novel->original_source }}">Открыть ↗</a></dd></div>
            @endif
            <div><dt>Слов</dt><dd>≈ {{ number_format($totalWords, 0, ',', ' ') }}</dd></div>
            <div><dt>Просмотры за месяц</dt><dd>{{ number_format($stats['month'], 0, ',', ' ') }}</dd></div>
            @if($lastPublished)<div><dt>Обновлено</dt><dd>{{ $lastPublished->format('d.m.Y') }}</dd></div>@endif
            @if($next = $novel->next_scheduled_chapter)
                <div><dt>Следующая глава</dt><dd>{{ $next->published_at->format('d.m H:i') }}</dd></div>
            @endif
        </dl>
    </section>
    @include('novel.download')
</aside>
