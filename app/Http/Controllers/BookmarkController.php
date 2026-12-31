<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookmarkController extends Controller
{
    /**
     * The logged-in reader's reading list, most recently saved first.
     *
     * Only live articles are listed: if an author unpublishes or
     * reschedules an article after it was saved, it disappears from
     * the list (its public URL would 404 anyway) and comes back if
     * it goes live again. The bookmark row itself is kept.
     */
    public function index(Request $request): View
    {
        $bookmarks = $request->user()->bookmarks()
            ->published()
            ->with(['author', 'category', 'tags'])
            ->withCount('comments')
            ->paginate(6);

        return view('bookmarks.index', [
            'articles' => $bookmarks,
        ]);
    }

    /**
     * Save an article to the reading list. Idempotent: saving an
     * article that is already bookmarked changes nothing (the
     * unique pair in the database backs this up).
     */
    public function store(Request $request, Article $article): RedirectResponse
    {
        abort_unless($article->isPublished(), 404);

        $request->user()->bookmarks()->syncWithoutDetaching([$article->id]);

        return back()->with('success', 'Saved to your reading list.');
    }

    /**
     * Remove an article from the reading list. Idempotent too:
     * removing an article that was never saved is a no-op. Unlike
     * store(), this does not require the article to be live, so a
     * stale bookmark can always be cleaned up.
     */
    public function destroy(Request $request, Article $article): RedirectResponse
    {
        $request->user()->bookmarks()->detach($article->id);

        return back()->with('success', 'Removed from your reading list.');
    }
}
