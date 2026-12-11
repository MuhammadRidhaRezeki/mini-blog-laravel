<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Category management — admins only.
 *
 * A category that still has articles cannot be deleted (the foreign
 * key is restrictOnDelete); the controller checks first so the user
 * gets a readable message instead of a database error.
 */
class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('categories.index', [
            'categories' => Category::withCount('articles')->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $data = $this->validated($request);

        $category = Category::create([
            ...$data,
            'slug' => $this->uniqueSlug($data['name']),
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', "Category \"{$category->name}\" created.");
    }

    public function edit(Request $request, Category $category): View
    {
        $this->authorizeAdmin($request);

        return view('categories.edit', ['category' => $category]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $data = $this->validated($request);

        $category->fill($data);

        if ($category->isDirty('name')) {
            $category->slug = $this->uniqueSlug($data['name'], $category->id);
        }

        $category->save();

        return redirect()
            ->route('categories.index')
            ->with('success', "Category \"{$category->name}\" updated.");
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $this->authorizeAdmin($request);

        if ($category->articles()->exists()) {
            return back()->with(
                'error',
                "Category \"{$category->name}\" still has articles and cannot be deleted. Move them first."
            );
        }

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('success', "Category \"{$name}\" deleted.");
    }

    /**
     * @return array{name: string, description: ?string}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), 403);
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $suffix = 2;

        while (Category::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
