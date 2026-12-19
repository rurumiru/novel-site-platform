![Rurumi](docs/banner.jpg)

<p align="center">
  <a href="README.md">English</a>　·　<a href="README_RU.md">Русский</a>　·　<a href="README_PT_BR.md">Português (Brasil)</a>
</p>

> Preview version. The screenshots, feature changes, setup instructions and test results below describe the local development build. The main branch contains the original application from 7def242.

<p align="center"><b>Laravel 13　·　PHP 8.3+　·　Livewire　·　Filament　·　PostgreSQL　·　Vite 8</b></p>

**Publish a series, manage its chapters and read across devices.** Rurumi brings a reader library, collaborative publishing tools and a Filament dashboard into one Laravel application. The current interface and demo stories are in Russian.

[![Rurumi](docs/preview.jpg)](docs/screens/home.jpg)

![✦](docs/orbit.svg)

## Changes since [7def242](https://github.com/rurumiru/novel-site-platform/commit/7def2427dc3988d9d001d4d18f027fc121b6795a)

- **Platform.** Updated Laravel to 13, PHP requirements to 8.3+, Vite to 8, PHPUnit to 12 and Spatie Permission to 7. Added a Composer lockfile, queue migrations, PostgreSQL notification JSON support and local fonts. Revised CI and proxy configuration.
- **Reading.** The same navigation and 1040 px content frame now connect the storefront, catalog, rankings and account pages. Book pages include chapters, reviews and recommendations. The reader has its own adjustable text column, progress bar and chapter controls.
- **Discovery.** New carousel, genre filters, completed stories and chronological chapter feed. The feed opens with 12 chapters, expands to 48 and links to a paginated archive. Multiple chapters from the same series stay visible.
- **Publishing.** Rebuilt the editor with image previews, searchable genres and tags, pricing and automatic unlock settings. Validation runs on save. Book and taxonomy changes share a transaction. Moderator edits preserve ownership.
- **Accounts and operations.** Illustrated sign-in and registration pages, password visibility controls, profile tabs with direct links and reading statistics. The dashboard adds shortcut metrics, sticky table headers and a shared media disk for local or S3 storage.
- **Demo.** 13 illustrated titles and 40 chapters, including six four-part short stories.

## Full-page screenshots

| Area | Desktop · 1440 px | Mobile · 390 px |
|---|---|---|
| **Discover** | [Home](docs/screens/home.jpg) · [Catalog](docs/screens/catalog.jpg) · [Updates](docs/screens/updates.jpg) · [Rankings](docs/screens/ranking.jpg) · [Book](docs/screens/book.jpg) · [Reader](docs/screens/reader.jpg) · [Subscription](docs/screens/subscription.jpg) | [Home](docs/screens/home-mobile.jpg) · [Catalog](docs/screens/catalog-mobile.jpg) · [Book](docs/screens/book-mobile.jpg) · [Reader](docs/screens/reader-mobile.jpg) |
| **Reader account** | [Sign in](docs/screens/login.jpg) · [Sign up](docs/screens/register.jpg) · [Recovery](docs/screens/reset.jpg) · [Profile](docs/screens/profile.jpg) · [Library](docs/screens/library.jpg) · [Messages](docs/screens/messages.jpg) · [Notifications](docs/screens/notifications.jpg) · [Support](docs/screens/support.jpg) | [Sign in](docs/screens/login-mobile.jpg) · [Sign up](docs/screens/register-mobile.jpg) · [Profile](docs/screens/profile-mobile.jpg) |
| **Community** | [Blog](docs/screens/blog.jpg) · [Reviews](docs/screens/reviews.jpg) · [Write a review](docs/screens/review.jpg) · [Members](docs/screens/users.jpg) · [Teams](docs/screens/teams.jpg) · [Recruitment](docs/screens/recruitment.jpg) · [Guide](docs/screens/guide.jpg) | — |
| **Author studio** | [Dashboard](docs/screens/author.jpg) · [New book](docs/screens/create.jpg) · [Edit book](docs/screens/edit.jpg) · [Chapter](docs/screens/chapter.jpg) · [Import](docs/screens/import.jpg) · [Analytics](docs/screens/stats.jpg) · [Book stats](docs/screens/bookstats.jpg) · [Corrections](docs/screens/errors.jpg) · [Requests](docs/screens/requests.jpg) | [Edit book](docs/screens/edit-mobile.jpg) |
| **Administration** | [Dashboard](docs/screens/admin.jpg) · [Books](docs/screens/admin-books.jpg) · [Genres](docs/screens/admin-genres.jpg) · [Comments](docs/screens/admin-comments.jpg) · [Tags](docs/screens/admin-tags.jpg) | [Dashboard](docs/screens/admin-mobile.jpg) |

<details>
<summary>Reader, author and admin previews</summary>

![Reader](docs/screens/reader.jpg)
![Editor](docs/screens/edit.jpg)
![Filament](docs/screens/admin.jpg)

</details>

![✦](docs/orbit.svg)

## Local setup

PHP 8.3+ · Composer 2 · Node.js 24 · PostgreSQL 17

```sh
git clone https://github.com/rurumiru/novel-site-platform.git
cd novel-site-platform
php -r "file_exists('.env') || copy('.env.example', '.env');"
```

Start with an empty PostgreSQL database. Set APP_URL to http://127.0.0.1:8137 and configure DB_* in .env. Keep AWS_BUCKET empty for local media.

```sh
composer install
php artisan key:generate
npm ci
npm run build
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8137
```

> Run DemoSeeder only on an isolated local database. It sets known passwords for demo accounts. Keep DEMO_MODE=false. Run queue:work and schedule:work in separate terminals.

```sh
php artisan db:seed --class=DemoSeeder
php artisan queue:work
php artisan schedule:work
```

## Existing installation

Back up the database, media and .env first. Check notification JSON before migrating PostgreSQL. Install locked dependencies, build assets, run migrations, restart workers and verify /up. Keep a database snapshot and the previous build for rollback.

```sh
composer install --no-dev --optimize-autoloader
npm ci --include=dev
npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan queue:restart
```

**Local checks** · `php artisan test` · `npm run build` · Chromium 1440 / 390 px

[MIT](LICENSE)　·　[GitHub](https://github.com/rurumiru)
