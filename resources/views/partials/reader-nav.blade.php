<nav class="ra-nav" aria-label="Личный кабинет">
    @foreach(['profile'=>['Профиль','user'],'library'=>['Библиотека','book-open'],'history'=>['История','clock-rotate-left'],'profile.settings'=>['Настройки','gear']] as $name=>[$title,$icon])
        <a href="{{ route($name) }}" wire:navigate @if(request()->routeIs($name)) aria-current="page" @endif>
            <i class="fa-solid fa-{{ $icon }}"></i>{{ $title }}
        </a>
    @endforeach
</nav>
@if(session('success'))<div role="status" class="ra-notice"><i class="fa-solid fa-check"></i>{{ session('success') }}</div>@endif
@if($errors->any())
    <div role="alert" class="ra-notice">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
@endif
