<div class="journal journal-detail dispatch dispatch-story" x-data="{count:{{ $post->comments_count }}}" @comment-posted.window="count=$event.detail.count">
    <nav class="journal-trail" aria-label="Навигация по блогу">
        <a href="{{ route('blog.index') }}" wire:navigate><i class="fa-solid fa-arrow-left"></i> Блог Rurumi</a>
        <i class="fa-solid fa-angle-right"></i>
        <a href="{{ route('blog.index',['tab'=>$post->is_published ? $post->section : 'drafts']) }}" wire:navigate>
            {{ $post->is_published ? $post->section_label : 'Черновики' }}
        </a>
    </nav>
    <div class="journal-grid">
        <div>
            <article class="journal-article">
                <header>
                    @if(!$post->is_published)
                        <div class="journal-kind"><b>Черновик</b> Видно только редакции</div>
                    @endif
                    <h1>{{ $post->title }}</h1>
                    <div class="journal-by">
                        @if($post->author)
                            <a class="journal-identity" wire:navigate href="{{ route('users.show',$post->author) }}">
                                @include('partials.author-avatar',['user'=>$post->author])
                                <b>{{ $post->author->name }}</b>
                            </a>
                        @endif
                        <time>{{ ($post->published_at ?? $post->created_at)->format('d.m.Y') }}</time>
                        <span class="dispatch-minutes">{{ max(1,(int)ceil(mb_strlen(\App\Services\ReviewContent::text($body))/1100)) }} мин чтения</span>
                        @if($post->is_published)
                            <span title="Просмотры"><i class="fa-regular fa-eye"></i> {{ $post->views }}</span>
                            <a href="#discussion" title="Комментарии"><i class="fa-regular fa-comment"></i> <span x-text="count">{{ $post->comments_count }}</span></a>
                        @endif
                    </div>
                    @if($manage)
                        <div class="journal-manage">
                            <a wire:navigate href="{{ route('blog.edit',$post->slug) }}"><i class="fa-solid fa-pen"></i> {{ $post->is_published ? 'Редактировать' : 'Продолжить работу' }}</a>
                            @if($post->is_pinned)<span><i class="fa-solid fa-thumbtack"></i> Закреплено</span>@endif
                            <button type="button" @click="$refs.remove.showModal()"><i class="fa-regular fa-trash-can"></i> Удалить</button>
                        </div>
                        <dialog class="journal-dialog" x-ref="remove" aria-label="Удаление записи" @click.self="$refs.remove.close()">
                            <form action="{{ route('blog.destroy',$post->slug) }}" method="POST">
                                @csrf @method('DELETE')
                                <h2>Удалить запись?</h2>
                                <p>«{{ $post->title }}» и все комментарии к этой записи будут удалены без возможности восстановления.</p>
                                <div><button class="ink-btn outline" autofocus type="button" @click="$refs.remove.close()">Отмена</button><button class="ink-btn">Удалить</button></div>
                            </form>
                        </dialog>
                    @endif
                </header>
                @if($post->image_url)
                    <button class="dispatch-cover" type="button" aria-label="Открыть обложку" @click="$refs.photo.src=$el.querySelector('img').src;$refs.zoom.showModal()">
                        <img src="{{ $post->image_url }}" alt="{{ $post->title }}" fetchpriority="high">
                    </button>
                @endif
                <div class="essay" @click="if($event.target.tagName==='IMG'){$event.preventDefault();$refs.photo.src=$event.target.src;$refs.zoom.showModal()}">{!! $body !!}</div>
                <dialog class="journal-zoom" x-ref="zoom" aria-label="Иллюстрация" @click="$refs.zoom.close()">
                    <img x-ref="photo" alt="Иллюстрация записи">
                    <button aria-label="Закрыть" type="button"><i class="fa-solid fa-xmark"></i></button>
                </dialog>
                @if($post->is_published)
                    @if($post->is_recruitment)
                        <a class="ink-btn dispatch-apply" wire:navigate href="{{ route('recruitment.apply',$post->slug) }}"><i class="fa-regular fa-paper-plane"></i> Откликнуться на вакансию</a>
                    @endif
                    <footer class="journal-actions">
                        @auth
                            <button type="button" @class(['ink-btn','outline'=>$recommended]) aria-pressed="{{ $recommended?'true':'false' }}"
                                wire:click="recommend" wire:loading.attr="disabled" wire:target="recommend">
                                <i class="fa-{{ $recommended?'solid':'regular' }} fa-thumbs-up"></i>
                                {{ $recommended ? 'Вы рекомендуете' : 'Рекомендовать' }} <b>{{ $post->recommendations_count }}</b>
                            </button>
                        @else
                            <a class="ink-btn" href="{{ route('login',['blogPost'=>$post->id]) }}"><i class="fa-regular fa-thumbs-up"></i> Рекомендовать {{ $post->recommendations_count }}</a>
                        @endauth
                        <button class="ink-btn outline" type="button" @click="$refs.share.showModal()"><i class="fa-solid fa-arrow-up-from-bracket"></i> Поделиться</button>
                        <a class="journal-report" href="#discussion"><i class="fa-regular fa-comment"></i> Обсудить</a>
                        <dialog x-ref="share" aria-label="Поделиться" class="journal-dialog" @click.self="$refs.share.close()">
                            <div>
                                <button type="button" class="journal-close" @click="$refs.share.close()" aria-label="Закрыть"><i class="fa-solid fa-xmark"></i></button>
                                <h2>Поделиться записью</h2><p>{{ $post->title }}</p>
                                <x-share-buttons :url="$post->url" :title="$post->title"/>
                            </div>
                        </dialog>
                    </footer>
                @endif
            </article>
            @if($post->is_published)
                <div id="discussion">
                    @livewire('book-discussion',['postId'=>$post->id],key('blog-talk-'.$post->id))
                </div>
            @endif
        </div>
        <aside class="journal-rail">
            @foreach([['В этой рубрике',$related],['Ещё в блоге',$latest]] as [$label,$items])
                @if($items->count())
                    <section>
                        <h2>{{ $label }}</h2>
                        <div class="dispatch-stack">
                            @foreach($items as $item)
                                <a wire:navigate href="{{ $item->url }}">
                                    <span class="dispatch-art">@include('blog.art',['post'=>$item])</span>
                                    <span><b>{{ $item->title }}</b><small>{{ $item->section_label }}</small></span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach
            <a class="journal-shortcut" wire:navigate href="{{ route('blog.index') }}"><i class="fa-regular fa-newspaper"></i> Все записи <i class="fa-solid fa-angle-right"></i></a>
        </aside>
    </div>
</div>
