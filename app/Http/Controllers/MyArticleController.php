<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Article management for logged-in users.
 *
 * Authors manage only their own articles; admins manage every article.
 * Publishing is a status change, never a separate copy: a published
 * article gets `published_at` stamped the first time it goes live, and
 * unpublishing keeps that timestamp so re-publishing restores the
 * original publish date. The form's optional publish date schedules
 * an article: status published with a future `published_at` stays
 * hidden from every public page until that moment, then goes live
 * on its own.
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
            ->with(['author', 'category', 'tags'])
            ->latest();

        // The filter speaks in visible states: 'published' means live
        // now, 'scheduled' means published with a future date.
        match ($request->string('status')->toString()) {
            'published' => $query->published(),
            'scheduled' => $query->scheduled(),
            'draft' => $query->draft(),
            default => null,
        };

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
        $tagNames = $data['tags'];
        $cover = $data['cover_image'] ?? null;
        $publishAt = $data['publish_at'] ?? null;
        unset($data['tags'], $data['cover_image'], $data['remove_cover'], $data['publish_at']);

        $article = $request->user()->articles()->create([
            ...$data,
            'slug' => $this->uniqueSlug($data['title']),
            'excerpt' => ($data['excerpt'] ?? null) ?: Str::limit(strip_tags($data['body']), 160),
            // A future publish date schedules the article; no date
            // publishes immediately. Drafts ignore the date entirely.
            'published_at' => $data['status'] === 'published' ? ($publishAt ?? now()) : null,
            // Stored under covers/ on the public disk; the column
            // keeps only the relative path.
            'cover_image' => $cover?->store('covers', 'public'),
        ]);

        $article->tags()->sync(Tag::idsForNames($tagNames));

        return redirect()
            ->route('my-articles.index')
            ->with('success', $article->isScheduled()
                ? "Article \"{$article->title}\" scheduled for {$article->published_at->format('d M Y H:i')}."
                : "Article \"{$article->title}\" created as {$article->status}.");
    }

    public function edit(Request $request, Article $article): View
    {
        $this->authorizeManage($request, $article);

        $article->load('tags');

        return view('my-articles.edit', [
            'article' => $article,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $this->authorizeManage($request, $article);

        $data = $this->validated($request);
        $tagNames = $data['tags'];
        $cover = $data['cover_image'] ?? null;
        $removeCover = (bool) ($data['remove_cover'] ?? false);
        $publishAt = $data['publish_at'] ?? null;
        unset($data['tags'], $data['cover_image'], $data['remove_cover'], $data['publish_at']);

        $article->fill([
            ...$data,
            'excerpt' => ($data['excerpt'] ?? null) ?: Str::limit(strip_tags($data['body']), 160),
        ]);

        // Keep the URL stable unless the title actually changed.
        if ($article->isDirty('title')) {
            $article->slug = $this->uniqueSlug($data['title'], $article->id);
        }

        if ($data['status'] === 'published') {
            if ($publishAt !== null) {
                // An explicit date wins: future schedules (or
                // reschedules), past publishes with that date.
                $article->published_at = $publishAt;
            } elseif ($article->published_at === null || $article->isScheduled()) {
                // Clearing the date on a scheduled article publishes
                // it now; a live article keeps its original date.
                $article->published_at = now();
            }
        }

        // A new upload replaces the old cover (old file deleted, no
        // orphans); the remove checkbox clears it without a new file.
        // No file and no checkbox leaves the current cover untouched.
        if ($cover !== null || $removeCover) {
            if ($article->cover_image) {
                Storage::disk('public')->delete($article->cover_image);
            }
            $article->cover_image = $cover?->store('covers', 'public');
        }

        $article->save();

        // Syncing an empty list detaches every tag, so clearing the
        // field in the form really does remove them all.
        $article->tags()->sync(Tag::idsForNames($tagNames));

        return redirect()
            ->route('my-articles.index')
            ->with('success', "Article \"{$article->title}\" updated.");
    }

    /**
     * Toggle draft <-> published without opening the edit form.
     * A scheduled article's button publishes it immediately instead
     * of unpublishing it (use the edit form to move it to draft).
     */
    public function togglePublish(Request $request, Article $article): RedirectResponse
    {
        $this->authorizeManage($request, $article);

        if ($article->isScheduled()) {
            $article->update(['published_at' => now()]);
            $message = "Article \"{$article->title}\" published now (was scheduled for later).";
        } elseif ($article->status === 'published') {
            $article->update(['status' => 'draft']);
            $message = "Article \"{$article->title}\" moved back to draft.";
        } else {
            $article->update([
                'status' => 'published',
                // Keep the original date when re-publishing a live
                // article; a leftover future date must not silently
                // re-schedule it, so that case publishes now.
                'published_at' => $article->published_at?->isPast() ? $article->published_at : now(),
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
     * The tag field arrives as one comma-separated string and leaves
     * here as a clean list of names (see Tag::parseNames), so store()
     * and update() only have to sync it.
     *
     * @return array{title: string, category_id: int, excerpt: ?string, body: string, status: string, publish_at: ?string, tags: list<string>, cover_image: ?\Illuminate\Http\UploadedFile, remove_cover: ?bool}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'excerpt' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'min:20'],
            'status' => ['required', Rule::in(Article::STATUSES)],
            // Optional publish moment (datetime-local in the form).
            // Future + published = scheduled; ignored for drafts.
            'publish_at' => ['nullable', 'date'],
            'tags' => ['nullable', 'string', 'max:500'],
            // Cover is optional; when present it must be a real image
            // type and at most 2 MB. remove_cover only matters on edit.
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_cover' => ['nullable', 'boolean'],
        ]);

        $tagNames = Tag::parseNames($data['tags'] ?? null);

        if (count($tagNames) > Tag::MAX_PER_ARTICLE) {
            throw ValidationException::withMessages([
                'tags' => 'An article may have at most '.Tag::MAX_PER_ARTICLE.' tags.',
            ]);
        }

        foreach ($tagNames as $name) {
            if (mb_strlen($name) > Tag::MAX_NAME_LENGTH) {
                throw ValidationException::withMessages([
                    'tags' => 'Each tag may be at most '.Tag::MAX_NAME_LENGTH." characters: \"{$name}\".",
                ]);
            }
        }

        $data['tags'] = $tagNames;

        return $data;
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
