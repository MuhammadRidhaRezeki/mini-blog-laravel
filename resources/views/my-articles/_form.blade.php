{{-- Shared article form. Expects $categories and optionally $article. --}}
@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="mb-3">
    <label for="title" class="form-label">Title</label>
    <input type="text" id="title" name="title" class="form-control" maxlength="200" required
           value="{{ old('title', $article->title ?? '') }}">
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="category_id" class="form-label">Category</label>
        <select id="category_id" name="category_id" class="form-select" required>
            <option value="">— choose a category —</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}"
                    @selected((int) old('category_id', $article->category_id ?? 0) === $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label for="status" class="form-label">Status</label>
        <select id="status" name="status" class="form-select" required>
            @foreach (['draft', 'published'] as $status)
                <option value="{{ $status }}"
                    @selected(old('status', $article->status ?? 'draft') === $status)>
                    {{ ucfirst($status) }}
                </option>
            @endforeach
        </select>
    </div>
</div>

<div class="mb-3">
    <label for="excerpt" class="form-label">Excerpt <span class="text-muted">(optional — generated from the body when empty)</span></label>
    <textarea id="excerpt" name="excerpt" class="form-control" rows="2" maxlength="255">{{ old('excerpt', $article->excerpt ?? '') }}</textarea>
</div>

<div class="mb-3">
    <label for="tags" class="form-label">Tags <span class="text-muted">(optional, comma-separated, at most 10)</span></label>
    <input type="text" id="tags" name="tags" class="form-control" maxlength="500"
           placeholder="e.g. Laravel, Eloquent, Tutorial"
           value="{{ old('tags', isset($article) ? $article->tags->pluck('name')->implode(', ') : '') }}">
    <div class="form-text">New tags are created automatically; capitalisation does not create duplicates.</div>
</div>

<div class="mb-3">
    <label for="body" class="form-label">Body</label>
    <textarea id="body" name="body" class="form-control" rows="12" required>{{ old('body', $article->body ?? '') }}</textarea>
    <div class="form-text">Markdown is supported: <code>## Heading</code>, <code>**bold**</code>, <code>- list</code>, <code>[link](https://example.com)</code> and fenced code blocks. Raw HTML is stripped.</div>
</div>

<button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
<a href="{{ route('my-articles.index') }}" class="btn btn-outline-secondary">Cancel</a>
