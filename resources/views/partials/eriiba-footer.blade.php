<footer class="imprint">
    <div>
        <section>
            <a href="{{ route('home') }}" wire:navigate class="imprint-logo">
                <img src="{{ asset('rurumi/mark.svg') }}?v={{ filemtime(public_path('rurumi/mark.svg')) }}" width="32" height="32" alt="">{{ $siteName }}
            </a>
            <p>Читайте веб-новеллы и публикуйте собственные истории по главам.</p>
        </section>
        @foreach([
            'Книги'=>['catalog'=>'Каталог','updates'=>'Обновления','rankings'=>'Рейтинги','subscription.index'=>'Подписка Plus'],
            'Сообщество'=>['reviews.index'=>'Обзоры','blog.index'=>'Блог','forum.index'=>'Форум','users.index'=>'Люди','teams.index'=>'Команды'],
            'Помощь'=>['guide'=>'Руководство','support.index'=>'Поддержка','recruitment.index'=>'Вакансии']
        ] as $group=>$links)
            <nav aria-label="{{ $group }}">
                <h3>{{ $group }}</h3>
                @foreach($links as $routeName=>$label)
                    <a href="{{ route($routeName) }}" wire:navigate>{{ $label }}</a>
                @endforeach
            </nav>
        @endforeach
    </div>
    <div class="imprint-bottom">
        <span>© {{ date('Y') }} {{ $siteName }}</span>
        @foreach(\App\Models\Page::where('is_published', true)->whereIn('slug',['about','rules','privacy','terms','privacy-policy'])->orderBy('id')->get(['slug','title']) as $info)
            <a href="{{ route('page.show',$info->slug) }}" wire:navigate>{{ $info->title }}</a>
        @endforeach
        <a class="imprint-credit" href="https://github.com/rurumiru/novel-site-platform" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-github"></i> Rurumi · GitHub</a>
    </div>
</footer>
