<div class="ra-fields">
    <section id="appearance">
        <h2>Изображения</h2>
        @foreach(['avatar','banner'] as $type)
            @continue($type==='banner' && !$user->can_set_banner)
            @php
                $avatar = $type==='avatar';
                $src = $avatar ? ($user->avatar ? $user->avatar_url : null) : $user->banner_url;
            @endphp
            <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="ra-upload"
                x-data="{ preview:null, fileName:'', change(file){
                    if (this.preview) URL.revokeObjectURL(this.preview);
                    this.preview=file ? URL.createObjectURL(file) : null;
                    this.fileName=file?.name || '';
                }, destroy(){if(this.preview) URL.revokeObjectURL(this.preview)} }">
                @csrf
                <input type="hidden" name="upload" value="{{ $type }}">
                <div class="{{ $avatar ? 'author-face' : 'ra-banner' }}">
                    @if($src)<img x-show="!preview" src="{{ $src }}" alt="">
                    @else<span x-show="!preview">{{ $avatar ? $user->initials : '16:9' }}</span>@endif
                    <template x-if="preview"><img :src="preview" alt="Предпросмотр"></template>
                </div>
                <div>
                    <label class="ra-file">
                        <i class="fa-solid fa-arrow-up-from-bracket"></i>
                        {{ $avatar ? 'Выбрать аватар' : 'Выбрать обложку' }}
                        <input type="file" name="{{ $type }}" accept="image/jpeg,image/png,image/webp,image/gif" required @change="change($event.target.files[0])">
                    </label>
                    <small x-show="!preview">JPG, PNG, GIF или WebP до {{ $avatar ? 5 : 10 }} МБ</small>
                    <small x-cloak x-show="preview" x-text="fileName"></small>
                </div>
                <button class="ra-button" x-show="preview" x-cloak>Загрузить</button>
            </form>
        @endforeach
    </section>
    <form method="post" action="{{ route('profile.update') }}" class="ra-details" x-data="{length:0}" @reset="$nextTick(() => length=$refs.bio.value.length)">
        @csrf
        <section id="personal">
            <h2>Личные данные</h2>
            <div class="ra-pair">
                <label>Отображаемое имя
                    <input type="text" name="name" required maxlength="255" autocomplete="name" value="{{ old('name',$user->name) }}">
                </label>
                <label>Логин
                    @if($user->username)
                        <input type="text" readonly value="{{ '@'.$user->username }}">
                        <small>Логин нельзя изменить.</small>
                    @else
                        <input type="text" name="username" minlength="3" maxlength="30" value="{{ old('username') }}" pattern="[a-zA-Z0-9_\-]{3,30}">
                        <small>Задаётся один раз. От 3 до 30 символов.</small>
                    @endif
                </label>
            </div>
            <label x-init="length=$refs.bio.value.length">
                <span>О себе <small class="ra-length" x-text="length+' / 1000'"></small></span>
                <textarea x-ref="bio" @input="length=$event.target.value.length" name="bio" maxlength="1000" rows="4" placeholder="Например, какие истории вы любите">{{ old('bio',$user->bio_pending ?? $user->bio) }}</textarea>
                <small>{{ $user->bio_pending ? 'Новое описание ожидает проверки. До одобрения читатели видят прежний текст.' : 'Текст появится в публичном профиле после проверки.' }}</small>
            </label>
        </section>
        <section id="age-info">
            <h2>Возраст и пол</h2>
            <p>Эти данные нужны для доступа к книгам с возрастными ограничениями. После сохранения изменить их самостоятельно нельзя.</p>
            <div class="ra-pair">
                <label>Дата рождения
                    @if($user->birth_date)<input readonly value="{{ $user->birth_date->format('d.m.Y') }}">
                    @else<input type="date" name="birth_date" min="1920-01-02" max="{{ now()->subYears(5)->subDay()->toDateString() }}" value="{{ old('birth_date') }}">@endif
                </label>
                <label>Пол
                    <select name="gender" @disabled($user->gender)>
                        <option value="">Не выбран</option>
                        @foreach(['female'=>'Женский','male'=>'Мужской','hidden'=>'Не указывать'] as $value=>$text)
                            <option value="{{ $value }}" @selected(old('gender',$user->gender)===$value)>{{ $text }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </section>
        <section id="links">
            <h2>Ссылки</h2>
            <label>Сайт или социальная сеть<input type="url" name="social_link" placeholder="https://" value="{{ old('social_link',$user->social_link) }}" maxlength="255"></label>
            <label>Ссылка для поддержки<input type="url" name="donation_link" placeholder="https://" value="{{ old('donation_link',$user->donation_link) }}" maxlength="255">
                <small>{{ $user->donation_link && !$user->is_donation_link_approved ? 'Ссылка ожидает одобрения.' : 'Публикуется после проверки администратором.' }}</small>
            </label>
            @if($user->hasRole(['author','super_admin']))
                <label>Скидка на подписку на автора, %<input type="number" min="0" max="90" name="bundle_discount" value="{{ old('bundle_discount',$user->bundle_discount ?? 15) }}"></label>
            @endif
        </section>
        <div class="ra-save"><button type="reset">Отменить</button><button type="submit" class="ra-button">Сохранить изменения</button></div>
    </form>
    <section id="theme-choice">
        <h2>Оформление</h2>
        <p>Тема применяется сразу на этом устройстве. Фон страниц читалки можно настроить отдельно.</p>
        <div class="ra-themes">
            @foreach(['light'=>['Светлая','sun'],'dark'=>['Тёмная','moon']] as $key=>[$name,$symbol])
                <button type="button" :aria-pressed="theme==='{{ $key }}'" @click="setTheme('{{ $key }}')"><i class="fa-regular fa-{{ $symbol }}"></i>{{ $name }}</button>
            @endforeach
        </div>
    </section>
    <section id="mail">
        <h2>Электронная почта</h2>
        <p>{{ $user->email }} · {{ $user->hasVerifiedEmail() ? 'Подтверждена' : 'Не подтверждена' }}</p>
        @unless($user->hasVerifiedEmail())<a href="{{ route('verification.notice') }}" class="ra-external">Подтвердить текущую почту</a>@endunless
        @if(!$emailChange)
            <form action="{{ route('email-change.submit') }}" method="POST">
                @csrf
                <label>Новая почта
                    <input type="email" name="new_email" value="{{ old('new_email') }}" required placeholder="name@example.com">
                    <small>Отправим код на новый адрес. После подтверждения заявку проверит администратор.</small>
                </label>
                <button class="ra-button">Отправить код</button>
            </form>
        @else
            @if($emailChange->status==='pending_code')
                <form action="{{ route('email-change.verify') }}" method="POST">
                    @csrf
                    <label>Код из письма на {{ $emailChange->new_email }}
                        <input type="text" name="code" required maxlength="6" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code">
                    </label>
                    <button class="ra-button">Подтвердить код</button>
                </form>
            @else
                <p>Изменение адреса на {{ $emailChange->new_email }} ожидает одобрения администратора.</p>
            @endif
            <form action="{{ route('email-change.cancel') }}" method="POST">@csrf<button class="ra-external">Отменить заявку</button></form>
        @endif
    </section>
    <section id="security">
        <h2>Смена пароля</h2>
        <form action="{{ route('profile.password') }}" method="POST">
            @csrf @method('PUT')
            <input type="hidden" name="username" autocomplete="username" value="{{ $user->username ?: $user->email }}">
            <label>Текущий пароль<input type="password" name="current_password" required autocomplete="current-password"></label>
            <div class="ra-pair">
                <label>Новый пароль
                    <input type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">
                    <small>От 8 до 72 символов.</small>
                </label>
                <label>Повторите новый пароль<input type="password" name="password_confirmation" minlength="8" maxlength="72" required autocomplete="new-password"></label>
            </div>
            <button type="submit" class="ra-button">Изменить пароль</button>
        </form>
    </section>
</div>
