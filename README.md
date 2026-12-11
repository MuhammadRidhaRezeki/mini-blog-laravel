# Mini Blog — Laravel

A small, readable Laravel blog: articles with categories, slugs and reading
time, search, author accounts with roles, and an author dashboard. No
frontend build step — Blade views with Bootstrap 5 from a CDN — so the whole
app runs with just PHP, Composer and SQLite.

Built in slices. Slice 1 is the foundation: database schema, Eloquent
models, seed data, authentication and the public blog pages. Slice 2 adds
article CRUD and category management. Comments land in slice 3.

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
- **Article management** — create, edit, publish/unpublish and delete from
  `/my-articles`, with search and a status filter. Authors manage only
  their own articles, admins manage all; slugs stay unique (duplicate
  titles get a `-2` suffix) and unpublishing keeps the original publish
  date for when the article goes live again.
- **Category management** — admins create, rename and delete categories
  from `/categories`; a category that still has articles cannot be
  deleted until they are moved.
- **Reading time** — estimated from the body at 200 words per minute.

## Tech stack

- PHP 8.3, Laravel 13 (framework v13.45.0)
- SQLite by default (MySQL works by changing `DB_CONNECTION` in `.env`)
- Blade + Bootstrap 5 (CDN), no Vite build needed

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
    CategoryController.php  # admin-only category management
    DashboardController.php # author dashboard counts
    MyArticleController.php # article CRUD + publish toggle (own, or all for admin)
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
  categories/               # admin category list + forms
  dashboard.blade.php       # counts + latest articles
  my-articles/              # article list + create/edit forms
routes/web.php
```

## Testing

```bash
php artisan test
```

Feature tests cover the public pages, article management (ownership,
slug uniqueness, publish toggling) and category management (admin-only,
delete protection).

## Roadmap

- ~~**Slice 2** — article CRUD and category management.~~ Done.
- **Slice 3** — comments on articles for logged-in readers, with delete
  rights for the article author.
- **Later** — tags, RSS feed, Markdown rendering for article bodies.

## License

MIT — see [LICENSE](LICENSE).
