<!DOCTYPE html>
<html lang="ru" class="scroll-smooth no-reader" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <meta name="googlebot" content="noindex, nofollow">
    <meta name="yandex" content="none">
    <meta name="description" content="@yield('meta_description', \App\Models\Setting::retrieve('site_description', 'Библиотека новелл — читайте лучшие произведения'))">
    <title>@yield('title', $title ?? \App\Models\Setting::retrieve('site_name', 'Rurumi'))</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('rurumi/mark.svg') }}?v={{ filemtime(public_path('rurumi/mark.svg')) }}">
    <meta name="theme-color" content="#151515">
    <link rel="stylesheet" href="{{ asset('css/eriiba.css') }}?v={{ \App\Models\Setting::retrieve('css_version', '5') }}">
    <link rel="stylesheet" href="{{ asset('css/eriiba-pages.css') }}?v={{ \App\Models\Setting::retrieve('css_version', '5') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script>
        (function() {
            function applyTheme() {
                var t = localStorage.getItem('theme') || 'light';
                // sepia больше НЕ глобальная тема — это «бумага» только для читалки.
                // Если в LS залип старый sepia — мигрируем в light, чтобы не «утекало».
                if (t === 'sepia') {
                    t = 'light';
                    localStorage.setItem('theme', 'light');
                    localStorage.setItem('reader_paper', 'sepia');
                }
                if (!['light','dark'].includes(t)) t = 'light';
                document.documentElement.setAttribute('data-theme', t);
                // Tailwind dark: класс — синхронизирован с data-theme=dark
                document.documentElement.classList.toggle('dark', t === 'dark');
            }
            applyTheme();

            new MutationObserver(function() {
                var t = localStorage.getItem('theme') || 'light';
                if (document.documentElement.getAttribute('data-theme') !== t) {
                    applyTheme();
                }
            }).observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-theme'] });

            document.addEventListener('livewire:navigate', applyTheme);
            document.addEventListener('livewire:navigated', function() {
                applyTheme();
                requestAnimationFrame(applyTheme);
                document.documentElement.classList.add('loaded');

                var isReader = !!document.getElementById('reader-scroll-area');
                if (!isReader) {
                    document.documentElement.classList.add('no-reader');
                    document.documentElement.classList.remove('h-full');
                    document.documentElement.style.removeProperty('height');
                    document.body.style.removeProperty('overflow');
                    document.body.style.removeProperty('height');
                    document.body.style.overflow = 'visible';
                    document.body.style.height = 'auto';
                    if (location.hash && document.getElementById(location.hash.slice(1))) {
                        document.getElementById(location.hash.slice(1)).scrollIntoView({behavior:'instant'});
                    } else {
                        window.scrollTo(0, 0);
                    }
                }
            });
            document.addEventListener('pageshow', applyTheme);
            if (document.readyState === 'complete') {
                document.documentElement.classList.add('loaded');
            } else {
                document.addEventListener('DOMContentLoaded', function() {
                    document.documentElement.classList.add('loaded');
                });
            }
        })();
    </script>

    <style>
        [x-cloak] { display: none !important; }
        body { -webkit-tap-highlight-color: transparent; }

        html.loaded body{ opacity: 1; transition: opacity 0.2s ease-out; }
        .page-transition { view-transition-name: main; }
        .zoomable { cursor: zoom-in; }
        figcaption, .attachment__caption, .attachment__name, .attachment__size,
        .trix-content figcaption, .fi-fo-rich-editor figcaption { display: none !important; }
        html, body { scrollbar-width: thin; }
        ::-webkit-scrollbar { width: 10px; height: 10px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--border-strong); border-radius: 6px; border: 2px solid var(--bg); }
        ::-webkit-scrollbar-thumb:hover { background: var(--text-faint); }
        html.no-reader body { overflow: auto !important; height: auto !important; min-height: 100vh; }
        .pb-safe { padding-bottom: max(env(safe-area-inset-bottom), 0px); }
        body {
            background: var(--bg);
            color: var(--text);
            font-family: var(--sans);
        }
    </style>
    @filamentStyles
    @livewireStyles
    <link rel="stylesheet" href="{{ asset('rurumi/site.css') }}">
    <link rel="stylesheet" href="{{ asset('rurumi/platform.css') }}">
    <link rel="stylesheet" href="{{ asset('rurumi/discovery.css') }}">
    <link rel="stylesheet" href="{{ asset('rurumi/author.css') }}">
    <link rel="stylesheet" href="{{ asset('rurumi/reader-account.css') }}">
    <link rel="stylesheet" href="{{ asset('rurumi/edition.css') }}?v={{ filemtime(public_path('rurumi/edition.css')) }}">
    @if(request()->routeIs('home'))
        <link rel="stylesheet" href="{{ asset('rurumi/home.css') }}?v={{ filemtime(public_path('rurumi/home.css')) }}">
    @endif
    @if(request()->routeIs('novel.read'))
        <link rel="stylesheet" href="{{ asset('rurumi/viewer.css') }}?v={{ filemtime(public_path('rurumi/viewer.css')) }}">
        <script src="{{ asset('rurumi/viewer.js') }}?v={{ filemtime(public_path('rurumi/viewer.js')) }}"></script>
    @endif
    @if(request()->routeIs('novel.show'))
        <link rel="stylesheet" href="{{ asset('rurumi/reading.css') }}?v={{ filemtime(public_path('rurumi/reading.css')) }}">
        <script src="{{ asset('rurumi/series.js') }}?v={{ filemtime(public_path('rurumi/series.js')) }}"></script>
    @endif
    <link rel="stylesheet" href="{{ asset('rurumi/mast.css') }}?v={{ filemtime(public_path('rurumi/mast.css')) }}">
    <script src="{{ asset('rurumi/mast.js') }}?v={{ filemtime(public_path('rurumi/mast.js')) }}"></script>
    @if(request()->routeIs('reviews.*','blog.*','forum.*'))
        <link rel="stylesheet" href="{{ asset('css/reviews.css') }}?v={{ filemtime(public_path('css/reviews.css')) }}">
    @endif
    @if(request()->routeIs('forum.*'))
        <link rel="stylesheet" href="{{ asset('css/forum.css') }}?v={{ filemtime(public_path('css/forum.css')) }}">
        <script src="{{ asset('rurumi/forum.js') }}?v={{ filemtime(public_path('rurumi/forum.js')) }}"></script>
    @endif
    @if(request()->routeIs('blog.*'))
        <link rel="stylesheet" href="{{ asset('rurumi/blog.css') }}?v={{ filemtime(public_path('rurumi/blog.css')) }}">
    @endif
    @if(request()->routeIs('novel.show','novel.read','reviews.show','blog.show','forum.threads.show'))
        <link rel="stylesheet" href="{{ asset('rurumi/discussion.css') }}?v={{ filemtime(public_path('rurumi/discussion.css')) }}">
        <script src="{{ asset('rurumi/discussion.js') }}?v={{ filemtime(public_path('rurumi/discussion.js')) }}"></script>
    @endif
</head>
<body class="flex flex-col min-h-screen antialiased" x-data="themeData()">

    @php $siteName = \App\Models\Setting::retrieve('site_name', 'Rurumi'); @endphp
    @hasSection('hideNav')
    @else
        @include('partials.masthead')
    @endif

    <main class="flex-grow site-frame" id="content" data-page="{{ request()->route()?->getName() }}">
        @if(session('error'))
            <div class="eri-section" style="padding-top:14px;padding-bottom:0;">
                <div class="eri-alert err">{{ session('error') }}</div>
            </div>
        @endif
        @if(session('success') && !request()->routeIs('profile','profile.settings','history','library','subscription.index','reviews.show','my-novels'))
            <div class="eri-section" style="padding-top:14px;padding-bottom:0;">
                <div class="eri-alert ok">{{ session('success') }}</div>
            </div>
        @endif
        @if(isset($slot)) {{ $slot }} @else @yield('content') @endif
    </main>

    @hasSection('hideFooter')
    @else
        @include('partials.eriiba-footer')
    @endif

    <script>
    function themeData() {
        return {
            theme: localStorage.getItem('theme') || 'light',
            init() {
                this.theme = localStorage.getItem('theme') || 'light';
            },
            setTheme(next) {
                if (!['light','dark','sepia'].includes(next)) return;
                this.theme = next;
                localStorage.setItem('theme', next);
                document.documentElement.setAttribute('data-theme', next);
                document.documentElement.classList.toggle('dark', next === 'dark');
                fetch('{{ route("theme.toggle") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' },
                    body: JSON.stringify({ theme: next })
                }).catch(() => {});
            },
            toggleTheme() {
                this.setTheme(this.theme === 'dark' ? 'light' : 'dark');
            }
        };
    }
    </script>
    @filamentScripts
    @stack('scripts')
    @livewireScripts
    <script>document.addEventListener('DOMContentLoaded', () => { const initImages = () => { const images = document.querySelectorAll('.prose img, .glass-card img, .group-image img, .reader-body img, .im-body img'); images.forEach((img, i) => { if (!img.loading && i > 2) img.loading = 'lazy'; if (img.classList.contains('no-zoom') || img.width < 50 || img.closest('.fi-avatar') || img.closest('.eri-avatar') || img.closest('.eri-cover')) return; img.classList.add('zoomable'); const parentLink = img.closest('a'); if (parentLink && !parentLink.href.match(/\.(jpeg|jpg|gif|png|webp)$/i)) return; img.addEventListener('click', (e) => { e.preventDefault(); e.stopPropagation(); window.dispatchEvent(new CustomEvent('open-lightbox', { detail: img.src })); }); }); }; initImages(); document.addEventListener('livewire:navigated', initImages); document.addEventListener('livewire:updated', initImages); });</script>
</body>
</html>
