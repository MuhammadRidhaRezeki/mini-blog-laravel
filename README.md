# Mini Blog — Laravel

A small, readable Laravel blog: articles with categories, slugs and reading
time, search, author accounts with roles, and an author dashboard. No
frontend build step — Blade views with Bootstrap 5 from a CDN — so the whole
app runs with just PHP, Composer and SQLite.

Built in slices. Slice 1 (this release) is the foundation: database schema,
Eloquent models, seed data, authentication and the public blog pages. Article
CRUD, category management and comments land in the following slices.

## Features

- **Public blog** — published articles, newest first, with search and a
  category filter; article pages show the author, publish date, reading time
  and related articles from the same category.
- **Articles** — title, unique slug, excerpt, body, `draft` / `published`
  status and `published_at`; slugs are generated from the title, excerpts
  from the body when empty. Drafts never appear on the public pages.
- **Categories** — five seeded categories (Laravel, PHP, Web Development,
  Tutorial, Notes) with a per-category published count on the home page.
- **Roles** — `admin` manages everything, `author` writes their own
  articles. Self-registration always creates an author account; the admin
  account is created by the seeder.
- **Dashboard** — total / published / draft counts plus the latest articles
  (admins see the whole blog, authors see only their own).
- **Reading time** — estimated from the body at 200 words per minute.

## Tech stack

- PHP 8.3, Laravel 13 (framework v13.45.0)
- SQLite by default (MySQL works by changing `DB_CONNECTION` in `.env`)
- Blade + Bootstrap 5 (CDN), no Vite build needed for slice 1

## Quick start

```bash
git clone https://github.com/MuhammadRidhaRezeki/mini-blog-laravel.git
cd mini-blog-laravel
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Open http://localhost:8000 — the home page lists the 6 seeded published
articles; 2 more are drafts and only appear on the dashboard.

### Demo accounts (seeded, password `password`)

| Role   | Email                 |
| ------ | --------------------- |
| Admin  | admin@miniblog.test   |
| Author | ridha@miniblog.test   |
| Author | aisyah@miniblog.test  |

## Project structure

```
app/
  Http/Controllers/
    ArticleController.php   # public index (search + category) and show by slug
    AuthController.php      # login / register / logout
    DashboardController.php # author dashboard counts
  Models/
    Article.php             # published/draft/search scopes, slug, reading time
    Category.php            # slug generation, publishedArticles()
    User.php                # roles: admin, author
database/
  migrations/               # users + role, categories, articles
  seeders/                  # 3 users, 5 categories, 8 articles (6 published, 2 drafts)
resources/views/
  layouts/app.blade.php     # Bootstrap shell + navbar
  home.blade.php            # article list, search, categories sidebar
  articles/show.blade.php   # article page + related articles
  auth/                     # login, register
  dashboard.blade.php       # counts + latest articles
routes/web.php
```

## Roadmap

- **Slice 2** — article CRUD: create, edit, publish/unpublish and delete
  (authors manage their own, admins manage all), category management.
- **Slice 3** — comments on articles for logged-in readers, with delete
  rights for the article author.
- **Later** — tags, RSS feed, Markdown rendering for article bodies.

## License

MIT — see [LICENSE](LICENSE).
