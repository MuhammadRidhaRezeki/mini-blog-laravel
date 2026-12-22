# Mini Blog — Laravel

A small, readable Laravel blog: articles with categories, slugs and reading
time, search, comments, an RSS feed, author accounts with roles, and an author dashboard. No
frontend build step — Blade views with Bootstrap 5 from a CDN — so the whole
app runs with just PHP, Composer and SQLite.

Built in slices. Slice 1 is the foundation: database schema, Eloquent
models, seed data, authentication and the public blog pages. Slice 2 adds
article CRUD and category management. Slice 3 adds comments. Slice 4 adds
an RSS feed.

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
- **Comments** — logged-in readers comment on published articles (guests
  can read, and are sent to login to post); bodies are validated
  (2–2000 characters) and shown oldest-first with a per-article count on
  the home page. A comment can be deleted by its author, by the article's
  author moderating their own article, or by an admin. Drafts accept no
  comments, and deleting an article deletes its comments.
- **RSS feed** — `/feed` serves the 20 latest published articles as
  RSS 2.0 (`application/rss+xml`, cached for an hour): title, link,
  excerpt, category, author and publish date per item. Drafts and
  future-dated articles never appear. The layout advertises the feed
  with an autodiscovery `<link>` and an RSS nav item, so readers can
  subscribe from any page.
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
articles (with comment counts; 6 comments are seeded across 4 of them);
2 more articles are drafts and only appear on the dashboard.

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
    CommentController.php   # post/delete comments (delete: author, article author, admin)
    DashboardController.php # author dashboard counts
    FeedController.php      # RSS 2.0 feed of the 20 latest published articles
    MyArticleController.php # article CRUD + publish toggle (own, or all for admin)
  Models/
    Article.php             # published/draft/search scopes, slug, reading time, comments()
    Category.php            # slug generation, publishedArticles()
    Comment.php             # article/author relations, canBeDeletedBy()
    User.php                # roles: admin, author
database/
  migrations/               # users + role, categories, articles, comments
  seeders/                  # 3 users, 5 categories, 8 articles (6 published, 2 drafts), 6 comments
resources/views/
  layouts/app.blade.php     # Bootstrap shell + navbar
  home.blade.php            # article list, search, categories sidebar
  articles/show.blade.php   # article page + comments + related articles
  auth/                     # login, register
  categories/               # admin category list + forms
  dashboard.blade.php       # counts + latest articles
  feed/rss.blade.php        # RSS 2.0 channel + items
  my-articles/              # article list + create/edit forms
routes/web.php
```

## Testing

```bash
php artisan test
```

32 feature/unit tests (129 assertions) cover the public pages, article
management (ownership, slug uniqueness, publish toggling), category
management (admin-only, delete protection), comments (guest read /
login-to-post, validation, no comments on drafts, delete rights for the
comment author, article author and admin, cascade delete) and the RSS
feed (well-formed XML, drafts and future-dated articles excluded,
newest-first with a 20-item cap, XML escaping, empty feed).

## Roadmap

- ~~**Slice 2** — article CRUD and category management.~~ Done.
- ~~**Slice 3** — comments on articles for logged-in readers, with delete
  rights for the article author.~~ Done.
- ~~**Slice 4** — RSS feed of the latest published articles.~~ Done.
- **Later** — tags, Markdown rendering for article bodies.

## License

MIT — see [LICENSE](LICENSE).
