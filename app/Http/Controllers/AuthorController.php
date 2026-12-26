<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\User;
use Illuminate\Contracts\View\View;

class AuthorController extends Controller
{
    /**
     * Public author directory: only users with at least one live
     * (published, not future-dated) article are listed, most
     * prolific first. Draft-only accounts stay invisible, exactly
     * like their drafts.
     */
    public function index(): View
    {
        $authors = User::query()
            ->whereHas('publishedArticles')
            ->withCount('publishedArticles')
            ->withCount('commentsReceived')
            ->withMax('publishedArticles as latest_published_at', 'published_at')
            ->orderByDesc('published_articles_count')
            ->orderBy('name')
            ->get();

        return view('authors.index', ['authors' => $authors]);
    }

    /**
     * Public author profile: identity, writing stats and the
     * author's published articles, newest first. The email
     * address is never shown.
     */
    public function show(User $author): View
    {
        abort_unless($author->publishedArticles()->exists(), 404);

        $author->loadCount(['publishedArticles', 'commentsReceived']);

        $articles = $author->publishedArticles()
            ->with(['category', 'tags'])
            ->withCount('comments')
            ->latest('published_at')
            ->paginate(6);

        // Categories this author has actually published in, with
        // their per-category published count.
        $categories = Category::query()
            ->whereHas('publishedArticles', fn ($query) => $query->where('user_id', $author->id))
            ->withCount(['publishedArticles' => fn ($query) => $query->where('user_id', $author->id)])
            ->orderByDesc('published_articles_count')
            ->orderBy('name')
            ->get();

        return view('authors.show', [
            'author' => $author,
            'articles' => $articles,
            'categories' => $categories,
        ]);
    }
}
