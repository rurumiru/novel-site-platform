<div align="center" markdown="1">

![Rurumi • Новый год 2027](docs/new-year-ru.jpg)

[English](README.md)　·　**Русский**　·　[Português (Brasil)](README_PT_BR.md)

[![Laravel](https://github.com/rurumiru/novel-site-platform/actions/workflows/laravel.yml/badge.svg?branch=main)](https://github.com/rurumiru/novel-site-platform/actions/workflows/laravel.yml) [![Demo](https://github.com/rurumiru/novel-site-platform/actions/workflows/deploy.yml/badge.svg?branch=main)](https://github.com/rurumiru/novel-site-platform/actions/workflows/deploy.yml) [![MIT](https://img.shields.io/badge/license-MIT-6252a6)](https://github.com/rurumiru/novel-site-platform/blob/main/LICENSE)

**[Запустить демоверсию](#demo)　·　[Возможности](#tour)　·　[Галерея](#gallery)　·　[Установка](#install)　·　[ZIP](https://github.com/rurumiru/novel-site-platform/archive/refs/heads/main.zip)**

</div>

**С Новым годом!** В этот раз под ёлкой целая библиотека. Забирайте исходники, публикуйте свою первую главу или посмотрите, как замечание читателя попадает к автору.

Rurumi — платформа для чтения и публикации веб-новелл на своём сервере. В новогодний выпуск вошли обновлённая читалка, кабинет автора, сообщество и админка. Интерфейс и демоистории на русском. Документация доступна на трёх языках.

<a href="docs/2027/home.jpg">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/2027/home-dark-view.jpg">
    <img width="100%" alt="Rurumi • Главная • 2027" src="docs/2027/home-view.jpg">
  </picture>
</a>

**Главная**　[Светлая тема](docs/2027/home.jpg)　·　[Тёмная тема](docs/2027/home-dark.jpg)　·　[Телефон](docs/2027/home-mobile.jpg)　·　[Телефон в тёмной теме](docs/2027/home-mobile-dark.jpg)

> Начните с «Хроник Безмолвной Башни». Архивариус каждое утро протирает стекло над картой города. Однажды на карте появляется башня, а изнутри кто-то стучит. Прочитайте первую главу и загляните в [обсуждение пропавшего этажа](docs/screens/topic.jpg).

<a id="tour"></a>

## От первой страницы до публикации

<p align="center">
  <a href="docs/screens/book.jpg"><img alt="Новелла" src="docs/screens/book-view.jpg" width="48%"></a>
  <a href="docs/screens/reader.jpg"><img alt="Читалка" src="docs/screens/reader-view.jpg" width="48%"></a>
</p>

### Найти книгу и продолжить с того же места

- **Главная и каталог.** Книги недели, рейтинги, рекомендации, лента новых глав с подгрузкой, завершённые истории и публикации сообщества. Поиск по названию или автору открывается по `Ctrl+K`. В каталоге есть фильтры по жанрам, тегам и статусу книги.
- **Страница новеллы.** Аннотация, профиль автора, тома, сортировка глав, подписка на обновления, обзоры и поддержка автора. Для скачивания можно разрешить TXT, FB2 и EPUB.
- **Читалка.** Настраиваются шрифт, межстрочный интервал, ширина текста и тема. Есть оглавление, навигация по главам и возврат к позиции после входа. Закладки, история чтения, избранное и оценки глав работают независимо.
- **Личный кабинет.** Регистрация, подтверждение почты, восстановление пароля, профиль, аватар, настройки, библиотека, прогресс, уведомления и обращения в поддержку. Личные сообщения доступны авторам и сотрудникам.

<p align="center">
  <a href="docs/screens/article.jpg"><img alt="Запись" src="docs/screens/article-view.jpg" width="48%"></a>
  <a href="docs/screens/forum.jpg"><img alt="Форум" src="docs/screens/forum-view.jpg" width="48%"></a>
</p>

### Обсудить прочитанное

- **Комментарии.** Обсуждения новелл, глав, обзоров и записей блога. В зависимости от раздела доступны ответы, реакции, спойлеры, стикеры и жалобы. Можно сообщить об опечатке или оставить заметку бета-читателя.
- **Обзоры.** Поиск книги, личные черновики, предпросмотр текста и иллюстраций, публикация, редактирование и удаление. У каждого обзора свои рекомендации и обсуждение.
- **Блог и вакансии.** Редакционные черновики, обложки, привязка книг, предпросмотр, публикация и снятие с публикации. На открытые вакансии можно подать заявку.
- **Форум.** Поиск по разделам, связь темы с книгой, редактирование и подписки. В длинных ветках помогают вложенные ответы, реакции, изображения, спойлеры, уведомления и очередь жалоб для модераторов.

<p align="center">
  <a href="docs/screens/edit.jpg"><img alt="Редактор книги" src="docs/screens/edit-view.jpg" width="48%"></a>
  <a href="docs/screens/admin.jpg"><img alt="Панель управления" src="docs/screens/admin-view.jpg" width="48%"></a>
</p>

### Выпускать главы и управлять платформой

- **Кабинет автора.** Создание книги с проверкой полей, обложкой, жанрами и тегами. Можно собирать тома, вставлять главы в нужное место, форматировать текст, добавлять иллюстрации, сохранять версии и назначать цену. Импорт из текста, TXT, FB2, EPUB и DOCX.
- **Статистика и редактура.** Просмотры, избранное, оценки и покупки по книгам и периодам. Авторы могут разбирать опечатки, обрабатывать заявки на подписку и работать с бета-читателями.
- **Админка.** Сводка Filament, пользователи и роли, каталог, главы, комментарии, наборы стикеров, страницы, баннеры, продвижение книг, промокоды, тарифы Plus, подписки и покупки глав.

> **Что важно знать.** Заявки на подписку подтверждаются вручную. Для автоматического приёма платежей нужна отдельная интеграция. Публичный раздел команд переводчиков пока показывает анонс. Ключи внешних сервисов и данные рабочих сайтов в комплект не входят.

<a id="gallery"></a>

## Rurumi на компьютере и телефоне

<p align="center">
  <a href="docs/2027/home-mobile.jpg"><img alt="Главная" src="docs/2027/home-mobile-view.jpg" width="24%"></a>
  <a href="docs/screens/catalog-mobile.jpg"><img alt="Каталог" src="docs/screens/catalog-mobile-view.jpg" width="24%"></a>
  <a href="docs/screens/library-mobile.jpg"><img alt="Библиотека" src="docs/screens/library-mobile-view.jpg" width="24%"></a>
  <a href="docs/screens/topic-mobile.jpg"><img alt="Тема" src="docs/screens/topic-mobile-view.jpg" width="24%"></a>
</p>

Выберите страницу, чтобы открыть снимок в полном размере. Все 72 снимка сделаны на данных из демоверсии.

| Раздел | Компьютер | Телефон |
|---|---|---|
| Поиск книг | [Главная](docs/2027/home.jpg) · [Тёмная тема](docs/2027/home-dark.jpg) · [Каталог](docs/screens/catalog.jpg) · [Новые главы](docs/screens/updates.jpg) · [Рейтинги](docs/screens/ranking.jpg) | [Главная](docs/2027/home-mobile.jpg) · [Тёмная тема](docs/2027/home-mobile-dark.jpg) · [Каталог](docs/screens/catalog-mobile.jpg) |
| Чтение | [Новелла](docs/screens/book.jpg) · [Читалка](docs/screens/reader.jpg) · [Комментарии](docs/screens/discussion.jpg) · [Профиль автора](docs/screens/writer.jpg) · [Профиль читателя](docs/screens/readerprofile.jpg) | [Новелла](docs/screens/book-mobile.jpg) · [Читалка](docs/screens/reader-mobile.jpg) · [Профиль автора](docs/screens/writer-mobile.jpg) |
| Аккаунт | [Вход](docs/screens/login.jpg) · [Регистрация](docs/screens/register.jpg) · [Сброс пароля](docs/screens/reset.jpg) · [Мой профиль](docs/screens/profile.jpg) · [Настройки](docs/screens/settings.jpg) | [Вход](docs/screens/login-mobile.jpg) · [Регистрация](docs/screens/register-mobile.jpg) · [Мой профиль](docs/screens/profile-mobile.jpg) |
| Личное | [Библиотека](docs/screens/library.jpg) · [История](docs/screens/history.jpg) · [Уведомления](docs/screens/notifications.jpg) · [Сообщения](docs/screens/messages.jpg) · [Поддержка](docs/screens/support.jpg) | [Библиотека](docs/screens/library-mobile.jpg) · [История](docs/screens/history-mobile.jpg) |
| Обзоры | [Обзоры](docs/screens/reviews.jpg) · [Страница обзора](docs/screens/reviewpost.jpg) · [Создание обзора](docs/screens/review.jpg) · [Редактор обзора](docs/screens/reviewedit.jpg) | [Обзоры](docs/screens/reviews-mobile.jpg) |
| Блог | [Блог](docs/screens/blog.jpg) · [Запись](docs/screens/article.jpg) · [Новая запись](docs/screens/blogcreate.jpg) · [Редактор записи](docs/screens/blogedit.jpg) · [Вакансии](docs/screens/recruitment.jpg) | [Блог](docs/screens/blog-mobile.jpg) · [Запись](docs/screens/article-mobile.jpg) |
| Форум | [Форум](docs/screens/forum.jpg) · [Раздел](docs/screens/section.jpg) · [Тема](docs/screens/topic.jpg) · [Новая тема](docs/screens/forumcreate.jpg) · [Редактор темы](docs/screens/forumedit.jpg) · [Жалобы](docs/screens/reports.jpg) | [Форум](docs/screens/forum-mobile.jpg) · [Тема](docs/screens/topic-mobile.jpg) · [Новая тема](docs/screens/forumcreate-mobile.jpg) |
| Публикация | [Кабинет автора](docs/screens/author.jpg) · [Новая книга](docs/screens/create.jpg) · [Редактор книги](docs/screens/edit.jpg) · [Редактор главы](docs/screens/chapter.jpg) · [Импорт](docs/screens/import.jpg) | [Редактор книги](docs/screens/edit-mobile.jpg) |
| Обратная связь | [Статистика автора](docs/screens/stats.jpg) · [Статистика книги](docs/screens/bookstats.jpg) · [Опечатки](docs/screens/errors.jpg) · [Заявки](docs/screens/requests.jpg) | — |
| Сообщество | [Участники](docs/screens/users.jpg) · [Команды](docs/screens/teams.jpg) · [Подписка Plus](docs/screens/subscription.jpg) · [Руководство](docs/screens/guide.jpg) | — |
| Управление | [Панель управления](docs/screens/admin.jpg) · [Книги](docs/screens/admin-books.jpg) · [Жанры](docs/screens/admin-genres.jpg) · [Теги](docs/screens/admin-tags.jpg) · [Комментарии](docs/screens/admin-comments.jpg) | [Панель управления](docs/screens/admin-mobile.jpg) |

![✦](docs/orbit.svg)

<a id="demo"></a>

## Локальная демоверсия

Для свежего клона нужны **PHP 8.3**, Composer 2, Node.js 24 и npm. Включите PDO SQLite, DOM/XML, GD, Intl, Mbstring и ZIP. [Скрипт установки](https://github.com/rurumiru/novel-site-platform/blob/main/scripts/demo.php) создаёт локальный `.env`, ключ, базу SQLite и ссылку на хранилище. При наличии `.env` или базы скрипт остановится до перезаписи.

```sh
git clone https://github.com/rurumiru/novel-site-platform.git
cd novel-site-platform
composer install
npm ci
npm run build
php scripts/demo.php
php artisan serve --host=127.0.0.1 --port=8000
```

Откройте [127.0.0.1:8000](http://127.0.0.1:8000). В демоверсии **13 новелл, 40 глав, 6 обзоров, 8 записей блога и 16 тем в 9 разделах форума**. У всех демонстрационных аккаунтов общий публичный пароль `demo12345`.

| Логин | Что попробовать | URL |
|---|---|---|
| `demo_reader` | Продолжить чтение, поставить закладку и написать обзор | `/library` |
| `demo_reader2` | Открыть пустую библиотеку | `/history` |
| `demo_author` | Изменить книгу, импортировать главы и открыть статистику | `/my-novels` |
| `demo_mod` | Разобрать жалобы на форуме и отредактировать блог | `/forum/moderation/reports` |
| `demo_admin` | Открыть панель управления Filament | `/admin` |

> [!WARNING]
> Запускайте демоверсию только на локальном адресе. Аккаунты с публичными паролями нельзя переносить на рабочий сервер. Оставьте `DEMO_MODE=false`. При включении этого режима планировщик удаляет контент без демонстрационной метки.

<a id="install"></a>

## Установка на своём сервере

**PHP 8.3 · Laravel 13 · Livewire 4 · Filament 5 · Vue 3 · Tailwind CSS 4 · Vite 8 · Quill 2**

Для нового сайта используйте отдельную копию проекта и пустую базу PostgreSQL с расширением PHP `pdo_pgsql`. Скопируйте [`.env.example`](https://github.com/rurumiru/novel-site-platform/blob/main/.env.example) в `.env`. Задайте `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, параметры `DB_*` и отправку почты. Оставьте `AWS_BUCKET` пустым для локальных файлов или настройте S3. Команды ниже предназначены только для первой установки.

```sh
composer install --no-dev --optimize-autoloader
php artisan key:generate
npm ci --include=dev
npm run build
php artisan migrate --seed --force
php artisan storage:link
```

Укажите `public/` как корневую папку сайта. Дайте процессу PHP права на запись в `storage/` и `bootstrap/cache/`. Через консоль сервера назначьте роль `owner` проверенной учётной записи администратора. Запустите `php artisan queue:work` под присмотром менеджера процессов и вызывайте `php artisan schedule:run` раз в минуту. Перед открытием сайта проверьте `/up`, вход, загрузку картинки и чтение главы.

### Обновление существующего сайта

Сохраните резервную копию базы, медиафайлов и `.env`. Проверьте релиз на копии, просмотрите [миграции](https://github.com/rurumiru/novel-site-platform/tree/main/database/migrations) и добавьте новые настройки окружения. Сохраните прежний `APP_KEY`. После замены файлов выполните команды в окно обслуживания. Если структура форума уже настроена вручную, пропустите `ForumSeeder`. Демоскрипт на рабочем сайте не запускайте.

```sh
composer install --no-dev --optimize-autoloader
php artisan optimize:clear
npm ci --include=dev
npm run build
php artisan migrate --force
php artisan db:seed --class=ForumSeeder --force
php artisan queue:restart
```

### Разработка и проверки

Для разработки установите зависимости окружения разработки и запустите `npm run dev` вместе с сервером Laravel. Команда `php artisan test` использует SQLite в памяти. В релизе 59 тестов, включая проверки прогресса чтения, видимости публикаций, редакторов, обсуждений, модерации форума и статистики. GitHub Actions отдельно собирает фронтенд и проверяет демоустановку в чистой копии.

[Laravel](https://github.com/rurumiru/novel-site-platform/blob/main/composer.json) · [Vue / Vite](https://github.com/rurumiru/novel-site-platform/blob/main/package.json) · [HTTP](https://github.com/rurumiru/novel-site-platform/blob/main/routes/web.php) · [Forum](https://github.com/rurumiru/novel-site-platform/tree/main/app/Forum) · [Filament](https://github.com/rurumiru/novel-site-platform/tree/main/app/Filament) · [Tests](https://github.com/rurumiru/novel-site-platform/tree/main/tests/Feature)

### Что изменилось

В [изменениях относительно предыдущей публичной версии](https://github.com/rurumiru/novel-site-platform/compare/70e15cc...v2027.1.0) собран код интерфейса, который раньше можно было увидеть на скриншотах. В `main` вошли общая навигация, каталог, читалка, профили, кабинеты автора и администратора, обзоры, блог и форум. Вместе с ними опубликованы демоиллюстрации, файлы фиксации версий Composer и npm и проверки установки.

<div align="center" markdown="1">

**Пусть в новом году будет больше историй, ради которых хочется прочесть ещё одну главу.**

[MIT](https://github.com/rurumiru/novel-site-platform/blob/main/LICENSE)　·　[rurumiru](https://github.com/rurumiru)　·　[Issues](https://github.com/rurumiru/novel-site-platform/issues)　·　[Releases](https://github.com/rurumiru/novel-site-platform/releases)

</div>
