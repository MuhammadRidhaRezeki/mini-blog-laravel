<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LikeController extends Controller
{
    /**
     * Like an article. Idempotent: liking an article that is
     * already liked changes nothing (the unique pair in the
     * database backs this up), so a double-click or a retried
     * request can never inflate the public count.
     */
    public function store(Request $request, Article $article): RedirectResponse
    {
        abort_unless($article->isPublished(), 404);

        $request->user()->likedArticles()->syncWithoutDetaching([$article->id]);

        return back()->with('success', 'Thanks for the like.');
    }

    /**
     * Remove a like. Idempotent too: unliking an article that was
     * never liked is a no-op. Unlike store(), this does not
     * require the article to be live, so a like left on an
     * article that was later unpublished can always be withdrawn.
     */
    public function destroy(Request $request, Article $article): RedirectResponse
    {
        $request->user()->likedArticles()->detach($article->id);

        return back()->with('success', 'Like removed.');
    }
}
