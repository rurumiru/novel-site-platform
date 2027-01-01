@php
    $me = auth()->user();
    $writer = $me?->hasRole(['author','super_admin','owner']);
    $mail = $me?->hasRole(['owner','super_admin','deputy_admin','moderator','editor','author']);
    $links = [
        ['home','Главная','home','house'],
        ['catalog','Каталог','catalog','compass'],
        ['updates','Обновления','updates','clock-rotate-left'],
        ['rankings','Рейтинги','rankings','trophy'],
        ['reviews.index','Обзоры','reviews.*','pen-nib'],
        ['blog.index','Блог','blog.*','newspaper'],
        ['forum.index','Форум','forum.*','comments'],
    ];
    $more = [
        ['users.index','Читатели и авторы','users.*','user-group'],
        ['teams.index','Команды','teams.*','people-group'],
        ['recruitment.index','Набор в команды','recruitment.*','bullhorn'],
    ];
    $personal = [
        ['profile','Профиль','profile','user'],
        ['library','Библиотека','library','bookmark'],
        ['history','История чтения','history','clock-rotate-left'],
        ['profile.settings','Настройки','profile.settings','gear'],
    ];
    if ($writer) $personal[] = ['my-novels','Мои новеллы','my-novels','feather'];
    if ($mail) $personal[] = ['messages','Сообщения','messages*','envelope'];
    if ($me?->hasRole(['owner','super_admin','deputy_admin','moderator'])) $personal[] = ['moderator.panel','Модерация','moderator.*','shield-halved'];
    $quick = [$links[0],$links[1],$links[4],$me ? $personal[1] : $links[2],$me ? $personal[0] : ['login','Войти','login','user']];
@endphp
<a class="jump-main" href="#content">Перейти к содержанию</a>
<header class="mast" x-data="{menu:'', mobileSearch:false, find(){ this.menu=''; this.mobileSearch=true; this.$nextTick(()=>{const input=this.$root.querySelector('[name=search]');input.focus();input.select()}) }}"
    @keydown.window.ctrl.k.prevent="find()" @keydown.window.meta.k.prevent="find()" @keydown.escape.window="menu='';mobileSearch=false"
    @click.outside="menu='';mobileSearch=false" :class="{'searching':mobileSearch}">
    <div class="mast-upper">
        <button type="button" class="mast-icon mast-menu" aria-label="Меню" @click="$refs.drawer.showModal()">
            <svg viewBox="0 0 24 24"><path d="M3 5.5h18M3 12h18M3 18.5h18"/></svg>
        </button>
        <a class="mast-logo" href="{{ route('home') }}" wire:navigate aria-label="На главную">
            <img src="{{ asset('rurumi/mark.svg') }}?v={{ filemtime(public_path('rurumi/mark.svg')) }}" width="36" height="36" alt="">{{ $siteName }}
        </a>
        <form action="{{ route('catalog') }}" class="mast-search" role="search" method="GET"
            x-data="bookLookup(@js(route('books.lookup')))" @click.outside="closeResults();mobileSearch=false"
            @keydown.escape.window="closeResults()" @focusout="if (!$el.contains($event.relatedTarget)) closeResults()"
            @submit="if(active && items[cursor]){$event.preventDefault();location.assign(items[cursor].url)}">
            <input type="search" name="search" x-ref="quick" x-model="term" placeholder="Поиск по названию или автору" maxlength="120" autocomplete="off"
                aria-label="Поиск книг и авторов" :aria-expanded="active" @focus="menu='';search()" @input="search()" @keydown.down.prevent="step(1)" @keydown.up.prevent="step(-1)">
            <button type="submit" aria-label="Найти"><svg viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="7.5"/><path d="m16.2 16.2 5 5"/></svg></button>
            <kbd x-show="!term && !active" aria-hidden="true">Ctrl K</kbd>
            <button class="mast-search-close" type="button" aria-label="Закрыть поиск" @click="closeResults();mobileSearch=false"><i class="fa-solid fa-xmark"></i></button>
            @include('partials.book-lookup',['picker'=>false])
        </form>
        <div class="mast-tools">
            <button type="button" class="mast-icon mast-search-open" aria-label="Поиск" @click.stop="find()">
                <svg viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="7.5"/><path d="m16.2 16.2 5 5"/></svg>
            </button>
            <button type="button" class="mast-icon" aria-label="Сменить тему" :title="theme==='dark'?'Светлая тема':'Тёмная тема'" @click="toggleTheme()">
                <svg x-show="theme!=='dark'" viewBox="0 0 24 24"><path d="M20.9 14.2a9.3 9.3 0 0 1-11-11 9.4 9.4 0 1 0 11 11Z"/></svg>
                <svg x-show="theme==='dark'" x-cloak viewBox="0 0 24 24"><circle cx="12" cy="12" r="4.3"/><path d="M12 1.5v2M12 20.5v2M1.5 12h2M20.5 12h2M4.6 4.6 6 6M18 18l1.4 1.4M4.6 19.4 6 18M18 6l1.4-1.4"/></svg>
            </button>
            @auth
                @if($mail)<span class="mast-mail">@livewire('messages-icon')</span>@endif
                @php $unread = $me->unreadNotifications()->count(); @endphp
                <a href="{{ route('notifications') }}" wire:navigate class="mast-icon" title="Уведомления" aria-label="Уведомления">
                    <svg viewBox="0 0 24 24"><path d="M3.3 17.2C5 15 5 14 5 10a7 7 0 1 1 14 0c0 4 0 5 1.7 7.2.3.5 0 1.1-.7 1.1H4c-.7 0-1-.6-.7-1.1M9.6 18.3a2.4 2.4 0 0 0 4.8 0"/></svg>
                    @if($unread)<b>{{ $unread>9?'9+':$unread }}</b>@endif
                </a>
                <div class="mast-pop" @click.outside="if(menu==='account') menu=''" @focusout="if(!$el.contains($event.relatedTarget)) menu=''">
                    <button class="mast-person" type="button" @click="menu=menu==='account'?'':'account'" :aria-expanded="menu==='account'" aria-label="Меню профиля">
                        @if($me->avatar)<img src="{{ $me->avatar_url }}" alt="">@else{{ mb_strtoupper(mb_substr($me->name,0,1)) }}@endif
                    </button>
                    <div class="mast-list mast-account" x-show="menu==='account'" x-cloak x-transition.opacity.duration.140ms>
                        <strong>{{ $me->name }}</strong>
                        @include('partials.mast-links',['items'=>$personal])
                        <form action="{{ route('logout') }}" method="POST">@csrf<button><i class="fa-solid fa-arrow-right-from-bracket"></i> Выйти</button></form>
                    </div>
                </div>
            @else
                <a class="mast-login" href="{{ route('login') }}" wire:navigate><svg viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M4.5 21v-2a7.5 5.5 0 0 1 15 0v2"/></svg>Войти</a>
                <a class="ink-btn mast-join" href="{{ route('register') }}" wire:navigate>Регистрация</a>
            @endauth
        </div>
    </div>
    <div class="mast-band">
        <nav class="mast-sections" aria-label="Основная навигация">
            @foreach($links as [$route,$label,$match])
                @if($route==='reviews.index')<span class="mast-break" aria-hidden="true"></span>@endif
                <a href="{{ route($route) }}" wire:navigate @if(request()->routeIs($match)) aria-current="page" @endif>
                    @if($route==='catalog')
                        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                    @endif
                    {{ $label }}
                </a>
            @endforeach
            <div class="mast-pop" @click.outside="if(menu==='community') menu=''" @focusout="if(!$el.contains($event.relatedTarget)) menu=''">
                <button class="mast-community" type="button" @click="menu=menu==='community'?'':'community'" :aria-expanded="menu==='community'"
                    @if(request()->routeIs('users.*','teams.*','recruitment.*')) aria-current="page" @endif>Сообщество <i class="fa-solid fa-angle-down"></i></button>
                <div class="mast-list" x-cloak x-show="menu==='community'" x-transition.opacity.duration.140ms>
                    @include('partials.mast-links',['items'=>$more])
                </div>
            </div>
            <a class="mast-library" href="{{ route('library') }}" wire:navigate @if(request()->routeIs('library','history')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24"><path d="M4 3v18M9 3v18M13.5 4l4-1L22 20l-4 1z"/></svg>Библиотека
            </a>
            @if($writer)<a class="mast-studio" href="{{ route('my-novels') }}" wire:navigate @if(request()->routeIs('my-novels')) aria-current="page" @endif><i class="fa-solid fa-feather"></i>Мои новеллы</a>@endif
        </nav>
    </div>
    <dialog x-ref="drawer" class="mast-drawer" @click.self="$refs.drawer.close()" aria-label="Меню сайта">
        <div class="mast-list">
            <div><a class="mast-logo" href="{{ route('home') }}" wire:navigate><img src="{{ asset('rurumi/mark.svg') }}?v={{ filemtime(public_path('rurumi/mark.svg')) }}" alt="">{{ $siteName }}</a>
                <button type="button" aria-label="Закрыть меню" @click="$refs.drawer.close()"><i class="fa-solid fa-xmark"></i></button></div>
            @guest
                <div class="mast-access"><a class="ink-btn" href="{{ route('login') }}" wire:navigate>Войти</a><a href="{{ route('register') }}" wire:navigate>Регистрация</a></div>
            @endguest
            @include('partials.mast-links',['items'=>$links])
            <strong>Сообщество</strong>
            @include('partials.mast-links',['items'=>$more])
            @auth
                <strong>{{ $me->name }}</strong>
                @include('partials.mast-links',['items'=>$personal])
                <form action="{{ route('logout') }}" method="POST">@csrf<button><i class="fa-solid fa-arrow-right-from-bracket"></i> Выйти</button></form>
            @endauth
        </div>
    </dialog>
</header>
<nav class="mast-bottom" aria-label="Быстрые ссылки">
    @foreach($quick as [$route,$label,$match,$icon])
        <a href="{{ route($route) }}" wire:navigate @if(request()->routeIs($match)) aria-current="page" @endif>
            <i class="fa-solid fa-{{ $icon }}"></i><span>{{ $label }}</span>
        </a>
    @endforeach
</nav>
