@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1 class="h3 mb-4">Dashboard</h1>

    <div class="row mb-4">
        <div class="col-md mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="h3 mb-0">{{ $totalArticles }}</div>
                    <div class="text-muted">Total articles</div>
                </div>
            </div>
        </div>
        <div class="col-md mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="h3 mb-0">{{ $publishedArticles }}</div>
                    <div class="text-muted">Published</div>
                </div>
            </div>
        </div>
        <div class="col-md mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="h3 mb-0">{{ $scheduledArticles }}</div>
                    <div class="text-muted">Scheduled</div>
                </div>
            </div>
        </div>
        <div class="col-md mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="h3 mb-0">{{ $draftArticles }}</div>
                    <div class="text-muted">Drafts</div>
                </div>
            </div>
        </div>
        <div class="col-md mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="h3 mb-0">{{ $totalCategories }}</div>
                    <div class="text-muted">Categories</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Latest articles</div>
        <ul class="list-group list-group-flush">
            @forelse ($latestArticles as $article)
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span>
                        {{ $article->title }}
                        <small class="text-muted">— {{ $article->author->name }}, {{ $article->category->name }}</small>
                    </span>
                    <span class="badge {{ match ($article->publicationState()) { 'published' => 'bg-success', 'scheduled' => 'bg-warning text-dark', default => 'bg-secondary' } }}">{{ $article->publicationState() }}</span>
                </li>
            @empty
                <li class="list-group-item text-muted">No articles yet.</li>
            @endforelse
        </ul>
    </div>

    <div class="mt-3">
        <a href="{{ route('my-articles.create') }}" class="btn btn-primary">New article</a>
        <a href="{{ route('my-articles.index') }}" class="btn btn-outline-secondary">Manage articles</a>
        @if (auth()->user()->isAdmin())
            <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Manage categories</a>
        @endif
    </div>
@endsection
