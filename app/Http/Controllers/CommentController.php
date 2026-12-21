<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    /**
     * Post a comment on a published article (logged-in readers only;
     * the route sits behind the auth middleware).
     */
    public function store(Request $request, Article $article): RedirectResponse
    {
        abort_unless($article->isPublished(), 404);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $article->comments()->create([
            'body' => trim($validated['body']),
            'user_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('articles.show', $article->slug)
            ->withFragment('comments')
            ->with('success', 'Comment posted.');
    }

    /**
     * Delete a comment. Allowed for the comment's author, the
     * article's author (moderation) and admins — see
     * Comment::canBeDeletedBy().
     */
    public function destroy(Request $request, Comment $comment): RedirectResponse
    {
        $comment->load('article');

        abort_unless($comment->canBeDeletedBy($request->user()), 403);

        $slug = $comment->article->slug;
        $comment->delete();

        return redirect()
            ->route('articles.show', $slug)
            ->withFragment('comments')
            ->with('success', 'Comment deleted.');
    }
}
