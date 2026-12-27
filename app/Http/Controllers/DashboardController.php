<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Author dashboard: own article counts plus the latest articles.
     * Admins see the totals for the whole blog.
     */
    public function index(): View
    {
        $user = Auth::user();

        $articles = $user->isAdmin()
            ? Article::query()
            : $user->articles();

        return view('dashboard', [
            'totalArticles' => (clone $articles)->count(),
            'publishedArticles' => (clone $articles)->published()->count(),
            'scheduledArticles' => (clone $articles)->scheduled()->count(),
            'draftArticles' => (clone $articles)->draft()->count(),
            'totalCategories' => Category::count(),
            'latestArticles' => (clone $articles)
                ->with(['author', 'category'])
                ->latest()
                ->take(5)
                ->get(),
        ]);
    }
}
