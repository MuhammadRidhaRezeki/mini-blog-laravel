<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Response;

class FeedController extends Controller
{
    /**
     * RSS 2.0 feed of the latest published articles.
     *
     * Drafts and future-dated articles are excluded by the published()
     * scope, exactly as on the public blog pages. The feed is capped at
     * the 20 most recent articles so readers always get a small,
     * predictable document.
     */
    public function __invoke(): Response
    {
        $articles = Article::query()
            ->published()
            ->with(['author', 'category', 'tags'])
            ->latest('published_at')
            ->limit(20)
            ->get();

        return response()
            ->view('feed.rss', ['articles' => $articles])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
