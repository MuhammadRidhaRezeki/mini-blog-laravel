<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class SitemapController extends Controller
{
    /**
     * XML sitemap of every public page, for search engines.
     *
     * Only live content is listed, using the same visibility rules as
     * the public pages: articles must pass the published() scope
     * (drafts and future-dated/scheduled articles are excluded), and
     * an author, category or tag appears only when it has at least
     * one live article — so the sitemap never advertises a URL that
     * would 404 or show an empty list. Category and tag entries point
     * at the home-page filters (/?category=<slug>, /?tag=<slug>),
     * which is where those listings actually live.
     */
    public function __invoke(): Response
    {
        $articles = Article::query()
            ->published()
            ->latest('published_at')
            ->get();

        $authors = User::query()
            ->whereHas('publishedArticles')
            ->withMax('publishedArticles as latest_published_at', 'published_at')
            ->orderBy('name')
            ->get();

        $categories = Category::query()
            ->whereHas('publishedArticles')
            ->withMax('publishedArticles as latest_published_at', 'published_at')
            ->orderBy('name')
            ->get();

        $tags = Tag::query()
            ->whereHas('publishedArticles')
            ->withMax('publishedArticles as latest_published_at', 'published_at')
            ->orderBy('name')
            ->get();

        $entries = collect()
            ->push($this->entry(
                route('home'),
                $articles->max('updated_at'),
                'daily',
                '1.0',
            ))
            ->push($this->entry(
                route('authors.index'),
                $authors->max('latest_published_at'),
                'weekly',
                '0.6',
            ))
            ->merge($articles->map(fn (Article $article) => $this->entry(
                route('articles.show', $article),
                $article->updated_at ?? $article->published_at,
                'monthly',
                '0.8',
            )))
            ->merge($authors->map(fn (User $author) => $this->entry(
                route('authors.show', $author),
                $author->latest_published_at,
                'weekly',
                '0.6',
            )))
            ->merge($categories->map(fn (Category $category) => $this->entry(
                route('home', ['category' => $category->slug]),
                $category->latest_published_at,
                'weekly',
                '0.5',
            )))
            ->merge($tags->map(fn (Tag $tag) => $this->entry(
                route('home', ['tag' => $tag->slug]),
                $tag->latest_published_at,
                'weekly',
                '0.5',
            )));

        return response()
            ->view('sitemap', ['entries' => $entries])
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    /**
     * robots.txt, generated so the Sitemap line can carry the
     * absolute URL of this deployment (the sitemap protocol
     * requires an absolute URL, and the domain is not known ahead
     * of time). The private, login-only areas are disallowed;
     * everything public stays crawlable.
     */
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /dashboard',
            'Disallow: /my-articles',
            'Disallow: /categories',
            'Disallow: /bookmarks',
            'Disallow: /login',
            'Disallow: /register',
            '',
            'Sitemap: '.route('sitemap'),
            '',
        ];

        return response(implode("\n", $lines))
            ->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    /**
     * One sitemap <url> entry. $lastmod may be a date/time object, a
     * date string (from an aggregate like withMax) or null when
     * there is nothing to date the page by yet.
     *
     * @return array{loc: string, lastmod: ?string, changefreq: string, priority: string}
     */
    private function entry(string $loc, mixed $lastmod, string $changefreq, string $priority): array
    {
        if (is_string($lastmod)) {
            $lastmod = Carbon::parse($lastmod);
        }

        return [
            'loc' => $loc,
            'lastmod' => $lastmod?->toAtomString(),
            'changefreq' => $changefreq,
            'priority' => $priority,
        ];
    }
}
