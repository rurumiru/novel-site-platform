![Rurumi](docs/banner.jpg)

<p align="center">
  <a href="README.md">English</a>　·　<a href="README_RU.md">Русский</a>　·　<a href="README_PT_BR.md">Português (Brasil)</a>
</p>

> Предварительный обзор. Скриншоты, изменения, инструкции по установке и результаты тестов относятся к локальной версии в разработке. В main опубликован исходный код приложения из 7def242.

<p align="center"><b>Laravel 13　·　PHP 8.3+　·　Livewire　·　Filament　·　PostgreSQL　·　Vite 8</b></p>

**Публикуйте новеллы, работайте над главами вместе и читайте с любого устройства.** Rurumi объединяет библиотеку читателя, кабинет автора и панель управления Filament в одном приложении Laravel. Интерфейс и демоистории на русском языке.

[![Rurumi](docs/preview.jpg)](docs/screens/home.jpg)

![✦](docs/orbit.svg)

## Что изменилось после [7def242](https://github.com/rurumiru/novel-site-platform/commit/7def2427dc3988d9d001d4d18f027fc121b6795a)

- **Платформа.** Обновлены Laravel до 13, требования PHP до 8.3+, Vite до 8, PHPUnit до 12 и Spatie Permission до 7. Добавлены composer.lock, миграции очередей, поддержка JSON в уведомлениях PostgreSQL и локальные шрифты. Обновлены CI и настройки прокси.
- **Чтение.** Витрина, каталог, рейтинги и кабинет используют общую навигацию и ширину 1040 пикселей. Страница книги объединяет главы, отзывы и рекомендации. Читалка получила отдельную регулируемую колонку текста, индикатор прогресса и переходы по главам.
- **Поиск книг.** Переработаны карусель, фильтры жанров, завершённые истории и лента глав. Сразу видны 12 глав, по кнопке открываются до 48. В архиве есть страницы. Несколько глав одной книги остаются в ленте.
- **Публикация.** В редакторе появились предпросмотр изображений, поиск жанров и тегов, цена и интервал открытия глав. При сохранении проверяются поля и права. Книга и связи сохраняются в одной транзакции. Правки модератора сохраняют владельца.
- **Аккаунт и управление.** У входа и регистрации появились иллюстрации и показ пароля, у профиля — вкладки с прямыми ссылками и статистика. В админке добавлены переходы из сводки, закреплённые заголовки таблиц и выбор локального хранилища или S3 для медиа.
- **Демо.** 13 тайтлов с обложками и 40 глав, включая шесть коротких историй по четыре главы.

## Полные снимки страниц

| Раздел | Desktop · 1440 px | Mobile · 390 px |
|---|---|---|
| **Витрина** | [Главная](docs/screens/home.jpg) · [Каталог](docs/screens/catalog.jpg) · [Обновления](docs/screens/updates.jpg) · [Рейтинги](docs/screens/ranking.jpg) · [Тайтл](docs/screens/book.jpg) · [Читалка](docs/screens/reader.jpg) · [Подписка](docs/screens/subscription.jpg) | [Главная](docs/screens/home-mobile.jpg) · [Каталог](docs/screens/catalog-mobile.jpg) · [Тайтл](docs/screens/book-mobile.jpg) · [Читалка](docs/screens/reader-mobile.jpg) |
| **Личный кабинет** | [Вход](docs/screens/login.jpg) · [Регистрация](docs/screens/register.jpg) · [Восстановление](docs/screens/reset.jpg) · [Профиль](docs/screens/profile.jpg) · [Библиотека](docs/screens/library.jpg) · [Сообщения](docs/screens/messages.jpg) · [Уведомления](docs/screens/notifications.jpg) · [Поддержка](docs/screens/support.jpg) | [Вход](docs/screens/login-mobile.jpg) · [Регистрация](docs/screens/register-mobile.jpg) · [Профиль](docs/screens/profile-mobile.jpg) |
| **Сообщество** | [Блог](docs/screens/blog.jpg) · [Обзоры](docs/screens/reviews.jpg) · [Новый обзор](docs/screens/review.jpg) · [Пользователи](docs/screens/users.jpg) · [Команды](docs/screens/teams.jpg) · [Вакансии](docs/screens/recruitment.jpg) · [Справка](docs/screens/guide.jpg) | — |
| **Кабинет автора** | [Обзор](docs/screens/author.jpg) · [Новый тайтл](docs/screens/create.jpg) · [Редактирование](docs/screens/edit.jpg) · [Глава](docs/screens/chapter.jpg) · [Импорт](docs/screens/import.jpg) · [Аналитика](docs/screens/stats.jpg) · [Статистика книги](docs/screens/bookstats.jpg) · [Ошибки](docs/screens/errors.jpg) · [Заявки](docs/screens/requests.jpg) | [Редактирование](docs/screens/edit-mobile.jpg) |
| **Администрирование** | [Сводка](docs/screens/admin.jpg) · [Тайтлы](docs/screens/admin-books.jpg) · [Жанры](docs/screens/admin-genres.jpg) · [Комментарии](docs/screens/admin-comments.jpg) · [Теги](docs/screens/admin-tags.jpg) | [Сводка](docs/screens/admin-mobile.jpg) |

<details>
<summary>Превью читалки, редактора и админки</summary>

![Reader](docs/screens/reader.jpg)
![Editor](docs/screens/edit.jpg)
![Filament](docs/screens/admin.jpg)

</details>

![✦](docs/orbit.svg)

## Локальная установка

PHP 8.3+ · Composer 2 · Node.js 24 · PostgreSQL 17

```sh
git clone https://github.com/rurumiru/novel-site-platform.git
cd novel-site-platform
php -r "file_exists('.env') || copy('.env.example', '.env');"
```

Создайте пустую базу PostgreSQL. В .env задайте APP_URL=http://127.0.0.1:8137 и параметры DB_*. Для локальных файлов оставьте AWS_BUCKET пустым.

```sh
composer install
php artisan key:generate
npm ci
npm run build
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8137
```

> Запускайте DemoSeeder только в изолированной локальной БД. Он задаёт известные пароли демоаккаунтов. Оставьте DEMO_MODE=false. Запустите queue:work и schedule:work в отдельных терминалах.

```sh
php artisan db:seed --class=DemoSeeder
php artisan queue:work
php artisan schedule:work
```

## Существующая установка

Сначала сохраните БД, медиа и .env. Проверьте JSON уведомлений перед миграцией PostgreSQL. Установите зависимости по lock-файлам, соберите фронтенд, примените миграции, перезапустите обработчики и проверьте /up. Для отката сохраните снимок БД и предыдущую сборку.

```sh
composer install --no-dev --optimize-autoloader
npm ci --include=dev
npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan queue:restart
```

**Локальные проверки** · `php artisan test` · `npm run build` · Chromium 1440 / 390 px

[MIT](LICENSE)　·　[GitHub](https://github.com/rurumiru)
