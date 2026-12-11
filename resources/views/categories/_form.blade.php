{{-- Shared category form. Optionally expects $category. --}}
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
    <label for="name" class="form-label">Name</label>
    <input type="text" id="name" name="name" class="form-control" maxlength="100" required
           value="{{ old('name', $category->name ?? '') }}">
</div>

<div class="mb-3">
    <label for="description" class="form-label">Description <span class="text-muted">(optional)</span></label>
    <textarea id="description" name="description" class="form-control" rows="3" maxlength="255">{{ old('description', $category->description ?? '') }}</textarea>
</div>

<button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
<a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Cancel</a>
