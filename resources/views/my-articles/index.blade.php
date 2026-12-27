@extends('layouts.app')

@section('title', 'My articles')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">{{ auth()->user()->isAdmin() ? 'All articles' : 'My articles' }}</h1>
        <a href="{{ route('my-articles.create') }}" class="btn btn-primary">New article</a>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-6">
            <input type="search" name="search" class="form-control" placeholder="Search title or body…"
                   value="{{ $search }}">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach (['draft', 'scheduled', 'published'] as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-outline-secondary w-100">Filter</button>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        @if (auth()->user()->isAdmin())
                            <th>Author</th>
                        @endif
                        <th>Status</th>
                        <th>Updated</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($articles as $article)
                        <tr>
                            <td>
                                {{ $article->title }}
                                @if ($article->isPublished())
                                    <a href="{{ route('articles.show', $article) }}" class="small">view</a>
                                @endif
                            </td>
                            <td>{{ $article->category->name }}</td>
                            @if (auth()->user()->isAdmin())
                                <td>{{ $article->author->name }}</td>
                            @endif
                            <td>
                                <span class="badge {{ match ($article->publicationState()) { 'published' => 'bg-success', 'scheduled' => 'bg-warning text-dark', default => 'bg-secondary' } }}">
                                    {{ $article->publicationState() }}
                                </span>
                                @if ($article->isScheduled())
                                    <div class="small text-muted">goes live {{ $article->published_at->format('d M Y H:i') }}</div>
                                @endif
                            </td>
                            <td class="text-muted small">{{ $article->updated_at->diffForHumans() }}</td>
                            <td class="text-end text-nowrap">
                                <form method="POST" action="{{ route('my-articles.toggle-publish', $article) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-{{ $article->isPublished() ? 'secondary' : 'success' }}">
                                        {{ $article->isScheduled() ? 'Publish now' : ($article->isPublished() ? 'Unpublish' : 'Publish') }}
                                    </button>
                                </form>
                                <a href="{{ route('my-articles.edit', $article) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form method="POST" action="{{ route('my-articles.destroy', $article) }}" class="d-inline"
                                      onsubmit="return confirm('Delete this article permanently?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-muted">No articles match. Write your first one!</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $articles->links() }}</div>
@endsection
