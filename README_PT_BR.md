![Rurumi](docs/banner.jpg)

<p align="center">
  <a href="README.md">English</a>　·　<a href="README_RU.md">Русский</a>　·　<a href="README_PT_BR.md">Português (Brasil)</a>
</p>

> Prévia. As capturas de tela, alterações, instruções de instalação e resultados dos testes descrevem a versão local em desenvolvimento. A branch main contém o código original de 7def242.

<p align="center"><b>Laravel 13　·　PHP 8.3+　·　Livewire　·　Filament　·　PostgreSQL　·　Vite 8</b></p>

**Publique séries, edite capítulos em equipe e leia em diferentes dispositivos.** O Rurumi reúne biblioteca, ferramentas de publicação e painel administrativo do Filament em um aplicativo Laravel. A interface e as histórias de demonstração estão em russo.

[![Rurumi](docs/preview.jpg)](docs/screens/home.jpg)

![✦](docs/orbit.svg)

## Mudanças desde [7def242](https://github.com/rurumiru/novel-site-platform/commit/7def2427dc3988d9d001d4d18f027fc121b6795a)

- **Plataforma.** Atualizamos o Laravel para a versão 13, o requisito de PHP para 8.3+, o Vite para 8, o PHPUnit para 12 e o Spatie Permission para 7. Incluímos composer.lock, migrações de filas, notificações em JSON no PostgreSQL e fontes locais. Revisamos o CI e os proxies.
- **Leitura.** A página inicial, o catálogo, o ranking e a conta compartilham a navegação e uma área de 1040 px. A página da obra reúne capítulos, avaliações e recomendações. O leitor tem coluna ajustável, indicador de progresso e navegação entre capítulos.
- **Descoberta.** Novo carrossel, filtros por gênero, histórias concluídas e lista cronológica. A lista começa com 12 capítulos, expande até 48 e leva ao arquivo paginado. Vários capítulos da mesma série aparecem juntos.
- **Publicação.** O editor oferece prévia das imagens, busca de gêneros e tags, preços e liberação automática. O servidor valida os dados e as permissões ao salvar. A obra e suas relações são gravadas na mesma transação. As edições da moderação preservam a autoria.
- **Conta e gestão.** Login e cadastro com ilustrações e opção de exibir a senha. O perfil tem abas com links diretos e estatísticas. O painel inclui atalhos nos indicadores, cabeçalhos fixos e armazenamento de mídia local ou no S3.
- **Demonstração.** 13 obras ilustradas e 40 capítulos, incluindo seis contos com quatro capítulos cada.

## Capturas de página inteira

| Área | Desktop · 1440 px | Mobile · 390 px |
|---|---|---|
| **Descoberta** | [Início](docs/screens/home.jpg) · [Catálogo](docs/screens/catalog.jpg) · [Atualizações](docs/screens/updates.jpg) · [Ranking](docs/screens/ranking.jpg) · [Obra](docs/screens/book.jpg) · [Leitor](docs/screens/reader.jpg) · [Assinatura](docs/screens/subscription.jpg) | [Início](docs/screens/home-mobile.jpg) · [Catálogo](docs/screens/catalog-mobile.jpg) · [Obra](docs/screens/book-mobile.jpg) · [Leitor](docs/screens/reader-mobile.jpg) |
| **Conta** | [Entrar](docs/screens/login.jpg) · [Criar conta](docs/screens/register.jpg) · [Recuperação](docs/screens/reset.jpg) · [Perfil](docs/screens/profile.jpg) · [Biblioteca](docs/screens/library.jpg) · [Mensagens](docs/screens/messages.jpg) · [Notificações](docs/screens/notifications.jpg) · [Suporte](docs/screens/support.jpg) | [Entrar](docs/screens/login-mobile.jpg) · [Criar conta](docs/screens/register-mobile.jpg) · [Perfil](docs/screens/profile-mobile.jpg) |
| **Comunidade** | [Blog](docs/screens/blog.jpg) · [Resenhas](docs/screens/reviews.jpg) · [Nova resenha](docs/screens/review.jpg) · [Membros](docs/screens/users.jpg) · [Equipes](docs/screens/teams.jpg) · [Vagas](docs/screens/recruitment.jpg) · [Guia](docs/screens/guide.jpg) | — |
| **Área do autor** | [Painel](docs/screens/author.jpg) · [Nova obra](docs/screens/create.jpg) · [Editar obra](docs/screens/edit.jpg) · [Capítulo](docs/screens/chapter.jpg) · [Importação](docs/screens/import.jpg) · [Análises](docs/screens/stats.jpg) · [Estatísticas da obra](docs/screens/bookstats.jpg) · [Correções](docs/screens/errors.jpg) · [Solicitações](docs/screens/requests.jpg) | [Editar obra](docs/screens/edit-mobile.jpg) |
| **Administração** | [Painel](docs/screens/admin.jpg) · [Obras](docs/screens/admin-books.jpg) · [Gêneros](docs/screens/admin-genres.jpg) · [Comentários](docs/screens/admin-comments.jpg) · [Tags](docs/screens/admin-tags.jpg) | [Painel](docs/screens/admin-mobile.jpg) |

<details>
<summary>Prévias do leitor, editor e painel</summary>

![Reader](docs/screens/reader.jpg)
![Editor](docs/screens/edit.jpg)
![Filament](docs/screens/admin.jpg)

</details>

![✦](docs/orbit.svg)

## Instalação local

PHP 8.3+ · Composer 2 · Node.js 24 · PostgreSQL 17

```sh
git clone https://github.com/rurumiru/novel-site-platform.git
cd novel-site-platform
php -r "file_exists('.env') || copy('.env.example', '.env');"
```

Crie um banco PostgreSQL vazio. No .env, defina APP_URL=http://127.0.0.1:8137 e configure DB_*. Deixe AWS_BUCKET vazio para usar arquivos locais.

```sh
composer install
php artisan key:generate
npm ci
npm run build
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8137
```

> Execute o DemoSeeder apenas em um banco local isolado. Ele define senhas conhecidas para contas de teste. Mantenha DEMO_MODE=false. Execute queue:work e schedule:work em terminais separados.

```sh
php artisan db:seed --class=DemoSeeder
php artisan queue:work
php artisan schedule:work
```

## Instalação existente

Faça backup do banco, dos arquivos e do .env. Valide o JSON das notificações antes de migrar o PostgreSQL. Instale as dependências dos arquivos de lock, compile os recursos, execute as migrações, reinicie os workers e confira /up. Guarde o banco anterior e a versão anterior para reversão.

```sh
composer install --no-dev --optimize-autoloader
npm ci --include=dev
npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan queue:restart
```

**Verificações locais** · `php artisan test` · `npm run build` · Chromium 1440 / 390 px

[MIT](LICENSE)　·　[GitHub](https://github.com/rurumiru)
