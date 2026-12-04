@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1 class="h3 mb-4">Dashboard</h1>

    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="h3 mb-0">{{ $totalArticles }}</div>
                    <div class="text-muted">Total articles</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="h3 mb-0">{{ $publishedArticles }}</div>
                    <div class="text-muted">Published</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="h3 mb-0">{{ $draftArticles }}</div>
                    <div class="text-muted">Drafts</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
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
                    <span class="badge {{ $article->status === 'published' ? 'bg-success' : 'bg-secondary' }}">{{ $article->status }}</span>
                </li>
            @empty
                <li class="list-group-item text-muted">No articles yet.</li>
            @endforelse
        </ul>
    </div>

    <p class="text-muted mt-3">Article CRUD (create, edit, publish, delete) lands in slice 2.</p>
@endsection
