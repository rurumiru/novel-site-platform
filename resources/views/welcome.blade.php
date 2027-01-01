@extends('layouts.app')
@section('meta_description', \App\Models\Setting::retrieve('site_description', 'Библиотека новелл — читайте лучшие произведения'))

@section('content')
<div class="eri-page home-page">

    @if($discovery['books'])
        @include('partials.rurumi-feature')
    @endif


    @php
        $adBanners = \App\Models\AdBanner::where('is_active', true)->orderBy('sort_order')->get();
        $adIndex = 0;
    @endphp

    @foreach($blocks as $block)
        @php $type = $block['type'] ?? 'block'; @endphp
        @if($type === 'continue' && !empty($block['data']) && $block['data']->count())
            <section class="eri-section continue-section">
                <x-eriiba.section-head :title="$block['title'] ?? 'Продолжить чтение'" :sub="$block['data']->count() . ' в работе'" />
                <div class="continue-grid">
                    @foreach($block['data']->take(6) as $progress)
                        @if($progress->novel)
                            @php
                                $pct = max(0, min(100, (int) ($progress->percent ?? 0)));
                            @endphp
                            <a href="{{ route('novel.read', [$progress->novel->id, $progress->chapter_id]) }}" class="continue-card">
                                <div class="continue-cover">
                                    <x-eriiba.cover :novel="$progress->novel" />
                                </div>
                                <div>
                                    <div class="continue-title">{{ $progress->novel->title }}</div>
                                    <div class="continue-chapter">{{ $progress->chapter?->title ?? 'Глава' }}</div>
                                    <div class="continue-bar"><div class="continue-bar-fill" style="width: {{ $pct }}%"></div></div>
                                    <div class="continue-stats"><span>{{ $pct }}% прочитано</span></div>
                                </div>
                                <div class="continue-cta"><i class="fa-solid fa-arrow-right"></i></div>
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach

    @if($latest->isNotEmpty() || $shelves->isNotEmpty())
        <div class="home-columns">
            @if($latest->isNotEmpty())
                @include('partials.chapter-feed', ['chapters' => $latest, 'home' => true])
            @endif
            @if($shelves->isNotEmpty())
                <section class="home-complete" id="finished-books" x-data="{selected:0}">
                    <header>
                        <h2>{{ $shelves->count()===1 && $shelves->has('Завершённые') ? 'Завершённые истории' : 'Из каталога' }}</h2>
                        <a href="{{ route('catalog',$shelves->count()===1 && $shelves->has('Завершённые') ? ['status'=>'completed'] : []) }}" wire:navigate>Все <i class="fa-solid fa-chevron-right"></i></a>
                    </header>
                    @if($shelves->count()>1)
                        <nav>
                            @foreach($shelves as $label=>$items)
                                <button type="button" @click="selected={{ $loop->index }}" :aria-pressed="selected==={{ $loop->index }}">{{ $label }}</button>
                            @endforeach
                        </nav>
                    @endif
                    @foreach($shelves as $items)
                        <div x-show="selected==={{ $loop->index }}" @if(!$loop->first) x-cloak @endif>
                            @foreach($items as $book)
                                <a href="{{ route('novel.show', $book->id) }}" wire:navigate>
                                    <x-eriiba.cover :novel="$book"/>
                                    <div>
                                        <small>{{ $book->genres->first()?->name }} · {{ $book->published_chapters_count }} гл.</small>
                                        <strong>{{ $book->title }}</strong>
                                        <p>{{ \Illuminate\Support\Str::limit(strip_tags($book->description), 115) }}</p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </section>
            @endif
        </div>
    @endif
    @if($reviewsLatest->isNotEmpty() || $topics->isNotEmpty())
    <div class="home-columns">
        @if($reviewsLatest->isNotEmpty())
            <section class="home-reviews" x-data="{ revMode: 'latest' }">
                <header>
                    <h2>Обзоры читателей</h2>
                    <nav aria-label="Обзоры читателей">
                        <button type="button" :aria-pressed="revMode==='latest'" @click="revMode='latest'">Свежие</button>
                        <button type="button" :aria-pressed="revMode==='popular'" @click="revMode='popular'">Популярные</button>
                    </nav>
                    <a href="{{ route('reviews.index') }}" wire:navigate>Все <i class="fa-solid fa-angle-right"></i></a>
                </header>
                @foreach(['latest'=>$reviewsLatest, 'popular'=>$reviewsPopular] as $mode=>$list)
                    <div x-show="revMode==='{{ $mode }}'" @if($mode !== 'latest') x-cloak @endif>
                        @foreach($list as $review)
                            @include('partials.journal-entry')
                        @endforeach
                    </div>
                @endforeach
            </section>
        @endif

        @if($topics->isNotEmpty())
            <section class="home-talk">
                <header>
                    <h2>На форуме</h2>
                    <a href="{{ route('forum.index') }}" wire:navigate>Все темы <i class="fa-solid fa-chevron-right"></i></a>
                </header>
                @foreach($topics as $topic)
                    <a href="{{ $topic->url() }}">
                        <small>{{ $topic->section->name }}</small>
                        <strong>{{ $topic->title }}</strong>
                        <span>{{ $topic->author?->name }} <i class="fa-regular fa-comment"></i> {{ $topic->reply_count }}</span>
                    </a>
                @endforeach
            </section>
        @endif
    </div>
    @endif

    @foreach($blocks as $block)
        @php $type = $block['type'] ?? 'block'; @endphp

        @if($type === 'continue') @continue @endif

        @if(($type === 'block' || $type === 'collection') && !empty($block['data']) && $block['data']->count())
            <section class="eri-section">
                <x-eriiba.section-head :title="$block['title'] ?? 'Подборка'" :more="route('catalog', ['sort' => $block['sort'] ?? 'latest'])" />

                @if(($block['layout'] ?? 'grid') === 'list')
                    <div class="ch-table">
                        @foreach($block['data']->take(10) as $novel)
                            <a href="{{ route('novel.show', $novel->id) }}" wire:navigate class="ch-row" style="grid-template-columns: 56px 1fr auto;">
                                <x-eriiba.cover :novel="$novel" />
                                <div>
                                    <div class="ch-title">{{ $novel->title }}</div>
                                    <div class="ch-meta" style="justify-content:flex-start;">
                                        @if(isset($novel->chapters_count))<span>{{ $novel->chapters_count }} глав</span>@endif
                                        @if(($novel->avg_rating ?? 0) > 0)<span>★ {{ number_format((float) $novel->avg_rating, 1) }}</span>@endif
                                    </div>
                                </div>
                                <i class="fa-solid fa-chevron-right" style="color:var(--text-muted)"></i>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="eri-grid-row">
                        @foreach($block['data']->take(($block['rows'] ?? 1) * 6) as $i => $novel)
                            <x-eriiba.novel-card :novel="$novel" :rank="($block['show_rank'] ?? false) ? $i+1 : null" />
                        @endforeach
                    </div>
                @endif
            </section>

            @if(isset($adBanners[$adIndex]))
                <section class="eri-section" style="padding-top:0;padding-bottom:14px;">
                    <div style="position:relative;border-radius:var(--r-md);overflow:hidden;background:var(--surface);border:1px solid var(--border);max-height:140px;">
                        <img src="{{ $adBanners[$adIndex]->image_url }}" alt="Реклама" loading="lazy"
                             style="width:100%;height:140px;object-fit:cover;display:block;">
                        @if($adBanners[$adIndex]->url)<a href="{{ $adBanners[$adIndex]->url }}" target="_blank" style="position:absolute;inset:0;"></a>@endif
                        <div style="position:absolute;top:8px;right:8px;background:rgba(0,0,0,0.55);color:#fff;font-size:10px;padding:2px 8px;border-radius:999px;">Реклама</div>
                    </div>
                </section>
                @php $adIndex++; @endphp
            @endif

        @elseif($type === 'favorites' && !empty($block['data']) && $block['data']->count())
            <section class="eri-section">
                <x-eriiba.section-head :title="$block['title'] ?? 'Обновления избранного'" />
                <div class="ch-table">
                    @foreach($block['data']->take(8) as $chapter)
                        <a href="{{ route('novel.read', [$chapter->novel->id, $chapter->id]) }}" wire:navigate class="ch-row" style="grid-template-columns: 56px 1fr auto;">
                            <x-eriiba.cover :novel="$chapter->novel" />
                            <div>
                                <div class="ch-title" style="font-family:var(--display);font-size:15px;">{{ $chapter->novel->title }}</div>
                                <div style="font-family:var(--serif);font-size:13px;color:var(--text-2);margin-top:2px;">{{ $chapter->title }}</div>
                            </div>
                            <span class="ch-num">{{ \Carbon\Carbon::parse($chapter->published_at ?? $chapter->created_at)->diffForHumans(null, true, true) }}</span>
                        </a>
                    @endforeach
                </div>
            </section>

        @elseif($type === 'schedule' && !empty($block['data']) && $block['data']->count())
            <section class="eri-section">
                <x-eriiba.section-head :title="$block['title'] ?? 'Расписание'" sub="следующие выходы" />
                <div class="ch-table">
                    @foreach($block['data']->take(8) as $chapter)
                        <div class="ch-row" style="grid-template-columns: 56px 1fr auto;">
                            <x-eriiba.cover :novel="$chapter->novel" />
                            <div>
                                <div class="ch-title" style="font-family:var(--display);font-size:15px;">{{ $chapter->novel->title }}</div>
                                <div style="font-family:var(--serif);font-size:13px;color:var(--text-2);margin-top:2px;">{{ $chapter->title }}</div>
                            </div>
                            <span class="eri-chip warn"><i class="fa-solid fa-clock" style="font-size:9px;"></i> {{ $chapter->published_at->format('d.m в H:i') }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

        @elseif($type === 'banner_custom' && !empty($block['custom_content']))
            <section class="eri-section">
                <div style="border-radius:var(--r-md);overflow:hidden;border:1px solid var(--border);">{!! $block['custom_content'] !!}</div>
            </section>
        @endif
    @endforeach

    @php $bigAds = ($adBanners ?? collect())->slice($adIndex ?? 0, 2)->values(); @endphp
    @if($bigAds->count() >= 1)
        <section class="eri-section" style="padding-top:8px;">
            <div class="home-big-ads">
                @foreach($bigAds as $ad)
                    @php
                        $href = $ad->url ?? '#';
                        $isExt = $href !== '#' && (str_starts_with($href, 'http://') || str_starts_with($href, 'https://'));
                    @endphp
                    <a href="{{ $href }}" @if($isExt) target="_blank" rel="noopener" @else wire:navigate @endif class="home-big-ad">
                        <img src="{{ $ad->image_url }}" alt="Реклама" loading="lazy">
                    </a>
                @endforeach
            </div>
            @php $adIndex = ($adIndex ?? 0) + $bigAds->count(); @endphp
        </section>
    @endif

    @if(!empty($featuredNovels) && $featuredNovels->isNotEmpty())
        @php $editorial = $featuredNovels->last(); @endphp
        <section class="eri-section">
            <div class="editorial">
                <div class="editorial-cover">
                    <x-eriiba.cover :novel="$editorial" />
                </div>
                <div>
                    <div class="editorial-eyebrow">Продвижение · {{ now()->translatedFormat('F') }}</div>
                    <h2 class="editorial-title">«{{ $editorial->title }}»</h2>
                    @php
                        $synEd = strip_tags($editorial->synopsis ?? $editorial->description ?? '');
                        $synEd = preg_replace('/[*_`#>]+/u', '', $synEd);
                        $synEd = preg_replace('/\s+/u', ' ', trim($synEd));
                        $synEd = \Illuminate\Support\Str::words($synEd, 32, '…');
                    @endphp
                    @if($synEd)
                        <p class="editorial-quote">{{ $synEd }}</p>
                    @endif
                    <div class="editorial-meta">
                        <span>{{ $editorial->publisher->name ?? 'Автор' }}</span>
                        <span>·</span>
                        <span>{{ $editorial->chapters_count ?? 0 }} глав</span>
                    </div>
                    <div class="editorial-actions">
                        <a class="eri-btn primary" href="{{ route('novel.show', $editorial->id) }}" wire:navigate>Открыть страницу</a>
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if($homeEvents->count())
        <section class="eri-section">
            <x-eriiba.section-head title="События в разгаре" sub="Активные продвижения и промо-кампании" />
            <div class="home-events">
                @foreach($homeEvents as $ev)
                    @if($ev->novel)
                        <a href="{{ route('novel.show', $ev->novel->id) }}" wire:navigate class="home-event-card placeholder">
                            @if($ev->novel->cover_image)
                                <img src="{{ \App\Models\Novel::storageUrl($ev->novel->cover_image) }}" alt="" loading="lazy">
                            @endif
                            <div class="overlay">
                                <div class="title">{{ $ev->novel->title }}</div>
                            </div>
                        </a>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

</div>
@endsection
