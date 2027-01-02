@extends('layouts.app')

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <h1 class="h3 mb-1">Latest articles</h1>
            <p class="text-muted mb-4">
                @if ($search)
                    Results for &ldquo;{{ $search }}&rdquo;
                    <a href="{{ route('home') }}" class="ms-2">clear search</a>
                @elseif ($activeCategory)
                    Category: {{ $categories->firstWhere('slug', $activeCategory)?->name ?? $activeCategory }}
                    <a href="{{ route('home') }}" class="ms-2">show all</a>
                @elseif ($activeTag)
                    Tag: {{ $tags->firstWhere('slug', $activeTag)?->name ?? $activeTag }}
                    <a href="{{ route('home') }}" class="ms-2">show all</a>
                @else
                    Notes and tutorials on Laravel, PHP and web development.
                @endif
            </p>

            @forelse ($articles as $article)
                <article class="card mb-3">
                    @if ($article->coverUrl())
                        <a href="{{ route('articles.show', $article->slug) }}">
                            <img src="{{ $article->coverUrl() }}" alt="" class="card-img-top" style="max-height: 240px; object-fit: cover">
                        </a>
                    @endif
                    <div class="card-body">
                        <h2 class="h5 card-title">
                            <a href="{{ route('articles.show', $article->slug) }}" class="text-decoration-none text-dark">
                                {{ $article->title }}
                            </a>
                        </h2>
                        <p class="card-text text-muted">{{ $article->excerpt }}</p>
                        <p class="card-text">
                            <small class="text-muted">
                                <a href="{{ route('authors.show', $article->author) }}">{{ $article->author->name }}</a> &middot;
                                {{ $article->published_at->format('d M Y') }} &middot;
                                {{ $article->readingTimeMinutes() }} min read &middot;
                                {{ $article->comments_count }} {{ \Illuminate\Support\Str::plural('comment', $article->comments_count) }} &middot;
                                {{ $article->liked_by_count }} {{ \Illuminate\Support\Str::plural('like', $article->liked_by_count) }} &middot;
                                <a href="{{ route('home', ['category' => $article->category->slug]) }}">{{ $article->category->name }}</a>
                            </small>
                        </p>
                        @if ($article->tags->isNotEmpty())
                            <p class="card-text">
                                @foreach ($article->tags as $tag)
                                    <a href="{{ route('home', ['tag' => $tag->slug]) }}"
                                       class="badge bg-light text-dark border text-decoration-none">#{{ $tag->name }}</a>
                                @endforeach
                            </p>
                        @endif
                    </div>
                </article>
            @empty
                <div class="alert alert-info">No articles found. Try a different search, category or tag.</div>
            @endforelse

            {{ $articles->links() }}
        </div>

        <div class="col-lg-4">
            <form method="GET" action="{{ route('home') }}" class="card mb-3">
                <div class="card-body">
                    <label for="search" class="form-label">Search articles</label>
                    <div class="input-group">
                        <input type="search" id="search" name="search" value="{{ $search }}" class="form-control" placeholder="e.g. Eloquent">
                        <button type="submit" class="btn btn-dark">Search</button>
                    </div>
                </div>
            </form>

            <div class="card">
                <div class="card-header">Categories</div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="{{ route('home') }}" class="text-decoration-none">All articles</a>
                        <span class="badge bg-secondary rounded-pill">{{ $categories->sum('published_articles_count') }}</span>
                    </li>
                    @foreach ($categories as $category)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <a href="{{ route('home', ['category' => $category->slug]) }}" class="text-decoration-none">{{ $category->name }}</a>
                            <span class="badge bg-secondary rounded-pill">{{ $category->published_articles_count }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            @if ($tags->isNotEmpty())
                <div class="card mt-3">
                    <div class="card-header">Tags</div>
                    <div class="card-body">
                        @foreach ($tags as $tag)
                            <a href="{{ route('home', ['tag' => $tag->slug]) }}"
                               class="badge {{ $activeTag === $tag->slug ? 'bg-dark' : 'bg-light text-dark border' }} text-decoration-none mb-1">
                                #{{ $tag->name }} ({{ $tag->published_articles_count }})
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
