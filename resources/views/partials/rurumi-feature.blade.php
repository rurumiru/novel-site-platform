@php
    $lead = $discovery['books'][$discovery['slides'][0]];
    $props = \Illuminate\Support\Arr::only($discovery, ['slides','books','shelves','catalog']);
    $charts = collect([
        ['Популярные', $discovery['top'], route('rankings',['sort'=>'views'])],
        ['Новые', $discovery['newcomers'], route('catalog',['sort'=>'latest'])],
        ['Сейчас выходят', $discovery['ongoing'], route('catalog',['status'=>'ongoing','sort'=>'popular'])],
    ])->filter(fn($chart) => count($chart[1]));
@endphp
<div @class(['front-grid','front-solo'=>count($discovery['books']) < 5])>
    <div data-discovery wire:ignore>
        <script type="application/json">{!! \Illuminate\Support\Js::encode($props) !!}</script>
        <div data-app>
            <section @class(['week-pick','has-panorama'=>$lead['art']]) aria-label="Книги недели">
                <a class="week-art" href="{{ $lead['url'] }}" aria-label="{{ $lead['title'] }}"><img src="{{ $lead['art'] ?: $lead['cover'] }}" fetchpriority="high" alt=""></a>
                <div class="week-text">
                    <div class="week-label"><i class="fa-solid fa-crown"></i> Книги недели</div>
                    <h1><a href="{{ $lead['url'] }}">{{ $lead['title'] }}</a></h1>
                    <div class="week-meta">
                        <a href="{{ $lead['genreUrl'] }}">{{ $lead['genre'] }}</a><span>{{ $lead['chapters'] }} гл.</span>
                        @if($lead['finished'])<span>Завершено</span>@endif
                    </div>
                    <p>{{ $lead['description'] }}</p>
                    <div class="week-actions">
                        @if($lead['read'])<a href="{{ $lead['read'] }}"><i class="fa-solid fa-book-open"></i> Читать</a>@endif
                        <a href="{{ $lead['url'] }}">О книге <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>
            </section>
            <section class="pick-shelf">
                <header><h2>Рекомендуем</h2><div class="pick-controls"><a href="{{ $discovery['catalog'] }}">Каталог →</a></div></header>
                <div class="pick-rail">
                    @foreach($discovery['shelves'][0]['ids'] as $id)
                        @php $book = $discovery['books'][$id]; @endphp
                        <a class="pick-book" href="{{ $book['url'] }}">
                            <div><img src="{{ $book['cover'] }}" alt="" loading="lazy"></div>
                            <strong>{{ $book['title'] }}</strong><span>{{ $book['genre'] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
    @if(count($discovery['books']) >= 5)
        <section class="week-rank" aria-label="Рейтинги" x-data="{chart:0}">
            <header><h2>Топ книг</h2>
                @foreach($charts as [$name,$list,$href])
                    <a href="{{ $href }}" wire:navigate x-show="chart==={{ $loop->index }}" @if(!$loop->first) x-cloak @endif>{{ $loop->first?'Все рейтинги':'В каталог' }} <i class="fa-solid fa-chevron-right"></i></a>
                @endforeach
            </header>
            <nav aria-label="Рейтинг новелл">
                @foreach($charts as [$name])
                    <button type="button" @click="chart={{ $loop->index }}" :aria-pressed="chart==={{ $loop->index }}">{{ $name }}</button>
                @endforeach
            </nav>
            @foreach($charts as [$name,$list,$href])
                <ol x-show="chart==={{ $loop->index }}" @if(!$loop->first) x-cloak @endif>
                    @foreach($list as $id)
                        @php $book = $discovery['books'][$id]; @endphp
                        <li><a href="{{ $book['url'] }}" wire:navigate>
                            <em>{{ $loop->iteration }}</em>
                            <img src="{{ $book['cover'] }}" alt="">
                            <div>
                                <strong>{{ $book['title'] }}</strong>
                                <small>{{ $book['genre'] }} · {{ $book['chapters'] }} гл.</small>
                            </div>
                        </a></li>
                    @endforeach
                </ol>
            @endforeach
        </section>
    @endif
</div>
