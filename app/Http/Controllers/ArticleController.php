<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    /**
     * Public blog home: published articles, newest first,
     * with optional search and category filter.
     */
    public function index(Request $request): View
    {
        $query = Article::published()
            ->with(['author', 'category'])
            ->withCount('comments')
            ->latest('published_at');

        if ($request->filled('search')) {
            $query->search($request->string('search')->toString());
        }

        if ($request->filled('category')) {
            $query->whereHas('category', function ($query) use ($request) {
                $query->where('slug', $request->string('category')->toString());
            });
        }

        return view('home', [
            'articles' => $query->paginate(6)->withQueryString(),
            'categories' => Category::withCount('publishedArticles')->orderBy('name')->get(),
            'activeCategory' => $request->string('category')->toString(),
            'search' => $request->string('search')->toString(),
        ]);
    }

    /**
     * Public article page, looked up by slug.
     */
    public function show(Article $article): View
    {
        abort_unless($article->isPublished(), 404);

        $article->load(['author', 'category', 'comments.author']);

        $related = Article::published()
            ->with(['author', 'category'])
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
