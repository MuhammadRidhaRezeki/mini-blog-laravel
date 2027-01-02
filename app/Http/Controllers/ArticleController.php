<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    /**
     * Public blog home: published articles, newest first,
     * with optional search, category and tag filters.
     */
    public function index(Request $request): View
    {
        $query = Article::published()
            ->with(['author', 'category', 'tags'])
            ->withCount(['comments', 'likedBy'])
            ->latest('published_at');

        if ($request->filled('search')) {
            $query->search($request->string('search')->toString());
        }

        if ($request->filled('category')) {
            $query->whereHas('category', function ($query) use ($request) {
                $query->where('slug', $request->string('category')->toString());
            });
        }

        if ($request->filled('tag')) {
            $query->whereHas('tags', function ($query) use ($request) {
                $query->where('slug', $request->string('tag')->toString());
            });
        }

        return view('home', [
            'articles' => $query->paginate(6)->withQueryString(),
            'categories' => Category::withCount('publishedArticles')->orderBy('name')->get(),
            'activeCategory' => $request->string('category')->toString(),
            // Only tags with at least one published article are public;
            // a tag used solely by drafts stays out of the sidebar.
            'tags' => Tag::whereHas('publishedArticles')
                ->withCount('publishedArticles')
                ->orderBy('name')
                ->get(),
            'activeTag' => $request->string('tag')->toString(),
            'search' => $request->string('search')->toString(),
        ]);
    }

    /**
     * Public article page, looked up by slug.
     */
    public function show(Article $article): View
    {
        abort_unless($article->isPublished(), 404);

        $article->load(['author', 'category', 'tags', 'comments.author'])
            ->loadCount('likedBy');

        $related = Article::published()
            ->with(['author', 'category', 'tags'])
            ->where('category_id', $article->category_id)
            ->where('id', '!=', $article->id)
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('articles.show', [
            'article' => $article,
            'related' => $related,
        ]);
    }
}
