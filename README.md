# Mini Blog — Laravel

A small, readable Laravel blog: articles with categories, tags, Markdown bodies, slugs and
reading time, search, comments, an RSS feed, author accounts with roles, and
an author dashboard. No
frontend build step — Blade views with Bootstrap 5 from a CDN — so the whole
app runs with just PHP, Composer and SQLite.

Built in slices. Slice 1 is the foundation: database schema, Eloquent
models, seed data, authentication and the public blog pages. Slice 2 adds
article CRUD and category management. Slice 3 adds comments. Slice 4 adds
an RSS feed. Slice 5 adds tags. Slice 6 adds Markdown rendering.
Slice 7 adds cover-image uploads. Slice 8 adds author
profile pages. Slice 9 adds scheduled publishing. Slice 10 adds a
sitemap and a generated robots.txt. Slice 11 adds bookmarks
(a private reading list). Slice 12 adds article likes.

## Features

- **Public blog** — published articles, newest first (6 per page, with
  pagination that keeps the active search/category/tag), with search and a
  category filter; article pages show the author, publish date, reading time
  and related articles from the same category.
- **Articles** — title, unique slug, excerpt, body, `draft` / `published`
  status and `published_at`; slugs are generated from the title, excerpts
  from the body when empty. Drafts never appear on the public pages.
- **Categories** — five seeded categories (Laravel, PHP, Web Development,
  Tutorial, Notes) with a per-category published count on the home page.
- **Tags** — an article has one category but up to 10 tags, typed as a
  comma-separated field in the article form. New tags are created
  automatically and identity is the slug, so `Laravel`, `laravel` and
  `#laravel` are the same tag (the first spelling wins). Tag badges on the
  home page and article pages link to `/?tag=<slug>`, which filters the
  published list; the sidebar shows every tag with a published article and
  its count — a tag used only by drafts stays hidden until one goes live.
  Clearing the field on edit removes all tags, and deleting an article or a
  tag cascades the pivot table.
- **Roles** — `admin` manages everything, `author` writes their own
  articles. Self-registration always creates an author account; the admin
  account is created by the seeder.
- **Dashboard** — total / published / scheduled / draft counts plus the latest articles
  (admins see the whole blog, authors see only their own).
- **Article management** — create, edit, publish/unpublish and delete from
  `/my-articles`, with search and a status filter. Authors manage only
  their own articles, admins manage all; slugs stay unique (duplicate
  titles get a `-2` suffix) and unpublishing keeps the original publish
  date for when the article goes live again. The status filter speaks in
  visible states — draft, scheduled, published (live).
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
  excerpt, category, tags, author and publish date per item. Drafts and
  future-dated articles never appear. The layout advertises the feed
  with an autodiscovery `<link>` and an RSS nav item, so readers can
  subscribe from any page.
- **Markdown bodies** — article bodies are written in Markdown
  (headings, emphasis, lists, links, blockquotes, fenced code blocks)
  and rendered on the article page with `Str::markdown()` (CommonMark,
  bundled with the framework — no extra package). Rendering is safe by
  configuration: raw HTML in the body is stripped and unsafe link
  schemes (`javascript:`, `data:`, ...) are neutralised, so an author
  cannot inject markup into a reader's page. Plain-text bodies still
  render as paragraphs, generated excerpts and the reading-time
  estimate use the plain-text form (no `##`/`**` noise), and comments
  deliberately stay plain text.
- **Cover images** — an article may carry one optional cover
  (JPG/PNG/WebP, max 2 MB), uploaded from the article form and stored on
  the public disk under `covers/`; the database keeps only the path.
  The cover shows on the home-page card and at the top of the article.
  Uploading a new image replaces the old file, the edit form's
  "remove current cover" checkbox clears it, and deleting an article
  deletes its cover file — no orphaned uploads. Run
  `php artisan storage:link` once so `/storage/...` URLs resolve.
- **Author profiles** — `/authors` is a public directory of everyone
  with a live article (most prolific first, with published-article and
  comments-received counts and the latest article date), and
  `/authors/{id}` is that writer's profile: initials avatar, role,
  writing-since date, stats (published articles, comments received on
  live articles, categories written in with per-category counts) and
  their published articles, newest first, 6 per page. Author names on
  the home page and article pages link to the profile. Draft-only and
  future-dated-only accounts have no public profile (404) and are not
  listed, and email addresses are never shown.
- **Scheduled publishing** — the article form has an optional publish
  date. Leave it empty to publish immediately; set a future date with
  status `published` and the article is scheduled: hidden from the home
  page, its own URL (404), the RSS feed and author pages until that
  moment, then live automatically — no cron job, the published scope
  simply starts matching it. Scheduled articles carry a yellow badge
  with their go-live time in `/my-articles` and on the dashboard, can
  be rescheduled from the edit form, and have a "Publish now" button;
  clearing the date while editing also publishes immediately. Drafts
  ignore the date, and editing a live article without touching the
  date keeps its original publish date. Times are in the app timezone
  (`config/app.php`, UTC by default).
- **Sitemap & robots.txt** — `/sitemap.xml` lists every public page
  for search engines (home, the author directory, each live article
  and author profile, and the category/tag home-page filters), with
  `lastmod`, `changefreq` and `priority` per URL, cached for an hour.
  It uses the same visibility rules as the public pages: drafts and
  scheduled articles never appear, and an author, category or tag is
  listed only when it has a live article, so no listed URL 404s or
  shows an empty list. `/robots.txt` is generated rather than a
  static file so its `Sitemap:` line can carry this deployment's
  absolute sitemap URL; it disallows the login-only areas
  (`/dashboard`, `/my-articles`, `/categories`, `/bookmarks`,
  `/login`, `/register`) and leaves everything public crawlable. The layout
  also advertises the sitemap with a `<link rel="sitemap">`.
- **Bookmarks / reading list** — logged-in readers save any live
  article from its page ("Save to reading list") and find it under
  `/bookmarks`, most recently saved first, 6 per page, with the
  saved date shown. The list is private (guests are sent to login,
  and nobody sees anyone else's saves), saving twice keeps one
  bookmark (a unique user+article pair in the database backs the
  idempotent endpoint), and removing works from both the article
  page and the list. Drafts and scheduled articles cannot be
  bookmarked (404, like comments); if an article is unpublished
  after being saved it disappears from the list until it goes live
  again, and deleting an article or a user cascades its bookmarks.
- **Likes** — logged-in readers give any live article a public
  thumbs-up from its page ("Like (n)" / "Liked (n) — unlike"),
  and the count shows on the home-page card next to the comment
  count, so guests see it too (with a login prompt instead of
  the button). Liking twice keeps one like (a unique
  user+article pair backs the idempotent endpoint), drafts and
  scheduled articles cannot be liked (404, like comments and
  bookmarks), and a like can still be withdrawn after the
  article is unpublished. Deleting an article or a user cascades
  its likes. Unlike bookmarks, likes are public, not private.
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
php artisan storage:link   # once, so cover images resolve
php artisan serve
```

Open http://localhost:8000 — the home page lists the 6 seeded published
articles (with comment and like counts and tag badges; 6 comments,
15 tags and 8 likes are seeded across the 8 articles);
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
    ArticleController.php   # public index (search + category + tag) and show by slug
    BookmarkController.php  # private reading list (save/remove, live articles only)
    AuthorController.php    # public author directory + profile (live articles only)
    AuthController.php      # login / register / logout
    CategoryController.php  # admin-only category management
    CommentController.php   # post/delete comments (delete: author, article author, admin)
    DashboardController.php # author dashboard counts
    FeedController.php      # RSS 2.0 feed of the 20 latest published articles
    LikeController.php      # public article likes (idempotent like/unlike, live articles only)
    MyArticleController.php # article CRUD + publish toggle + scheduling + cover upload (own, or all for admin)
    SitemapController.php   # /sitemap.xml (live pages only) + generated /robots.txt
  Models/
    Article.php             # scopes (published/scheduled/draft), publicationState(), slug, coverUrl(), bodyHtml()/plainTextBody() Markdown, reading time, comments(), tags(), bookmarkedBy(), likedBy()
    Category.php            # slug generation, publishedArticles()
    Comment.php             # article/author relations, canBeDeletedBy()
    Tag.php                 # slug identity, parseNames()/idsForNames() for the form field
    User.php                # roles: admin, author; publishedArticles(), commentsReceived(), initials(), bookmarks(), likedArticles()/hasLiked()
database/
  migrations/               # users + role, categories, articles (+ cover_image), comments, tags + article_tag pivot, bookmarks, article_likes
  seeders/                  # 3 users, 5 categories, 8 articles (6 published, 2 drafts), 6 comments, 15 tags, 8 likes
resources/views/
  layouts/app.blade.php     # Bootstrap shell + navbar
  home.blade.php            # article list, search, categories + tags sidebar
  articles/show.blade.php   # article page + comments + related articles
  authors/                  # author directory + profile pages
  bookmarks/                # private reading list
  auth/                     # login, register
  categories/               # admin category list + forms
  dashboard.blade.php       # counts + latest articles
  feed/rss.blade.php        # RSS 2.0 channel + items
  sitemap.blade.php         # sitemap <urlset> entries
  my-articles/              # article list + create/edit forms
routes/web.php
```

## Testing

```bash
php artisan test
```

102 feature/unit tests (434 assertions) cover the public pages, article
management (ownership, slug uniqueness, publish toggling), category
management (admin-only, delete protection), comments (guest read /
login-to-post, validation, no comments on drafts, delete rights for the
comment author, article author and admin, cascade delete), the RSS
feed (well-formed XML, drafts and future-dated articles excluded,
newest-first with a 20-item cap, XML escaping, empty feed) and tags
(slug-deduped parsing, existing-tag reuse, replace/clear on update,
edit-form prefill, count/length validation, public tag filter with
drafts hidden, pivot cascade on article/tag delete, tags as RSS
categories, seeded tags) and Markdown rendering (headings/lists/code,
safe vs unsafe links, raw HTML/script stripped, plain-text paragraphs,
Markdown-free generated excerpts and reading time, form hint) and
cover images (upload on create, no-cover default, non-image and
oversized rejection, replace/remove/keep on edit with old-file
cleanup, file deleted with the article, cover shown on home and
article pages) and author profiles (directory lists only authors
with live articles, most prolific first; profile stats, category
breakdown and newest-first pagination; comments on non-live
articles excluded from the received count; draft-only profiles
404; email never shown; home/article author links) and scheduled
publishing (future date hides the article from home, its URL and the
feed; it goes live when its time arrives; drafts ignore the date;
invalid dates rejected; reschedule, clear-to-publish-now and the
Publish now button; live articles keep their date on edit; scheduled
filter and dashboard count; edit-form date prefill) and the sitemap
(well-formed XML listing home, authors and live articles; drafts,
scheduled articles and draft-only authors/categories/tags excluded;
category/tag filter URLs; `lastmod` from `updated_at`; empty-blog
sitemap; robots.txt absolute Sitemap line and private-area
disallows; layout sitemap link) and bookmarks (save/remove,
saving twice keeps one row, removing an unsaved article is a
no-op, guests sent to login, drafts and scheduled articles
rejected, the list shows only your own live saves newest-first
and hides an article unpublished after saving, empty-list
message, save/saved button state on the article page, cascade
on article/user delete) and likes (like/unlike, liking twice
keeps one row, unliking an article never liked is a no-op,
guests sent to login but still see the count, drafts and
scheduled articles rejected, a like can be withdrawn after
unpublishing, counts on home and article pages, button state,
cascade on article/user delete).

## Roadmap

- ~~**Slice 2** — article CRUD and category management.~~ Done.
- ~~**Slice 3** — comments on articles for logged-in readers, with delete
  rights for the article author.~~ Done.
- ~~**Slice 4** — RSS feed of the latest published articles.~~ Done.
- ~~**Slice 5** — tags: many-to-many labels with a public tag filter.~~ Done.
- ~~**Slice 6** — Markdown rendering for article bodies (safe: raw
  HTML stripped, unsafe links neutralised).~~ Done.
- ~~**Slice 7** — cover-image uploads (replace/remove with file
  cleanup).~~ Done. (Home-page pagination already shipped with the
  public list: 6 per page, filters preserved.)
- ~~**Slice 8** — author profile pages (directory + per-author
  profile with stats).~~ Done.
- ~~**Slice 9** — scheduled publishing (future publish date, hidden
  until it goes live on its own).~~ Done.
- ~~**Slice 10** — sitemap.xml of every live public page plus a
  generated robots.txt pointing at it.~~ Done.
- ~~**Slice 11** — bookmarks: a private reading list per reader.~~
  Done.
- ~~**Slice 12** — likes: a public thumbs-up per reader, with
  counts on the home page and article page.~~ Done.

## License

MIT — see [LICENSE](LICENSE).
