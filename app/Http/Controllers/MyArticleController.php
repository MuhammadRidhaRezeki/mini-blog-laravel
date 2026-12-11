<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Article management for logged-in users.
 *
 * Authors manage only their own articles; admins manage every article.
 * Publishing is a status change, never a separate copy: a published
 * article gets `published_at` stamped the first time it goes live, and
 * unpublishing keeps that timestamp so re-publishing restores the
 * original publish date.
 */
class MyArticleController extends Controller
{
    /**
     * List articles the current user may manage, newest first.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = ($user->isAdmin() ? Article::query() : $user->articles())
            ->with(['author', 'category'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $query->search($request->string('search')->toString());
        }

        return view('my-articles.index', [
            'articles' => $query->paginate(10)->withQueryString(),
            'status' => $request->string('status')->toString(),
            'search' => $request->string('search')->toString(),
        ]);
    }

    public function create(): View
    {
        return view('my-articles.create', [
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $article = $request->user()->articles()->create([
            ...$data,
            'slug' => $this->uniqueSlug($data['title']),
            'excerpt' => ($data['excerpt'] ?? null) ?: Str::limit(strip_tags($data['body']), 160),
            'published_at' => $data['status'] === 'published' ? now() : null,
        ]);

        return redirect()
            ->route('my-articles.index')
            ->with('success', "Article \"{$article->title}\" created as {$article->status}.");
    }

    public function edit(Request $request, Article $article): View
    {
        $this->authorizeManage($request, $article);

        return view('my-articles.edit', [
            'article' => $article,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $this->authorizeManage($request, $article);

        $data = $this->validated($request);

        $article->fill([
            ...$data,
            'excerpt' => ($data['excerpt'] ?? null) ?: Str::limit(strip_tags($data['body']), 160),
        ]);

        // Keep the URL stable unless the title actually changed.
        if ($article->isDirty('title')) {
            $article->slug = $this->uniqueSlug($data['title'], $article->id);
        }

        if ($data['status'] === 'published' && $article->published_at === null) {
            $article->published_at = now();
        }

        $article->save();

        return redirect()
            ->route('my-articles.index')
            ->with('success', "Article \"{$article->title}\" updated.");
    }

    /**
     * Toggle draft <-> published without opening the edit form.
     */
    public function togglePublish(Request $request, Article $article): RedirectResponse
    {
        $this->authorizeManage($request, $article);

        if ($article->status === 'published') {
            $article->update(['status' => 'draft']);
            $message = "Article \"{$article->title}\" moved back to draft.";
        } else {
            $article->update([
                'status' => 'published',
                'published_at' => $article->published_at ?? now(),
            ]);
            $message = "Article \"{$article->title}\" published.";
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, Article $article): RedirectResponse
    {
        $this->authorizeManage($request, $article);

        $title = $article->title;
        $article->delete();

        return redirect()
            ->route('my-articles.index')
            ->with('success', "Article \"{$title}\" deleted.");
    }

    /**
     * @return array{title: string, category_id: int, excerpt: ?string, body: string, status: string}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'excerpt' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'min:20'],
            'status' => ['required', Rule::in(Article::STATUSES)],
        ]);
    }

    private function authorizeManage(Request $request, Article $article): void
    {
        abort_unless(
            $request->user()->isAdmin() || $article->user_id === $request->user()->id,
            403
        );
    }

    /**
     * Slug from the title, suffixed (-2, -3, ...) until it is unique.
     */
    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'article';
        $slug = $base;
        $suffix = 2;

        while (Article::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
