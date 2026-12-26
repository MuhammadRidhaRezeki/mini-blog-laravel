@extends('layouts.app')

@section('title', $author->name)

@section('content')
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex align-items-center mb-3">
                <span class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center me-3"
                      style="width: 64px; height: 64px; font-size: 1.25rem; font-weight: 600">{{ $author->initials() }}</span>
                <div>
                    <h1 class="h3 mb-0">{{ $author->name }}</h1>
                    <p class="text-muted mb-0 text-capitalize">{{ $author->role }} &middot; writing since {{ $author->created_at->format('M Y') }}</p>
                </div>
            </div>

            <div class="row text-center">
                <div class="col-4">
                    <div class="h4 mb-0">{{ $author->published_articles_count }}</div>
                    <small class="text-muted">{{ \Illuminate\Support\Str::plural('published article', $author->published_articles_count) }}</small>
                </div>
                <div class="col-4">
                    <div class="h4 mb-0">{{ $author->comments_received_count }}</div>
                    <small class="text-muted">{{ \Illuminate\Support\Str::plural('comment', $author->comments_received_count) }} received</small>
                </div>
                <div class="col-4">
                    <div class="h4 mb-0">{{ $categories->count() }}</div>
                    <small class="text-muted">{{ \Illuminate\Support\Str::plural('category', $categories->count()) }}</small>
                </div>
            </div>

            @if ($categories->isNotEmpty())
                <p class="mt-3 mb-0">
                    <small class="text-muted me-1">Writes in:</small>
                    @foreach ($categories as $category)
                        <a href="{{ route('home', ['category' => $category->slug]) }}"
                           class="badge bg-light text-dark border text-decoration-none">
                            {{ $category->name }} ({{ $category->published_articles_count }})
                        </a>
                    @endforeach
                </p>
            @endif
        </div>
    </div>

    <h2 class="h5 mb-3">Articles by {{ $author->name }}</h2>

    @foreach ($articles as $article)
        <article class="card mb-3">
            @if ($article->coverUrl())
                <a href="{{ route('articles.show', $article->slug) }}">
                    <img src="{{ $article->coverUrl() }}" alt="" class="card-img-top" style="max-height: 240px; object-fit: cover">
                </a>
            @endif
            <div class="card-body">
                <h3 class="h5 card-title">
                    <a href="{{ route('articles.show', $article->slug) }}" class="text-decoration-none text-dark">{{ $article->title }}</a>
                </h3>
                <p class="card-text text-muted">{{ $article->excerpt }}</p>
                <p class="card-text">
                    <small class="text-muted">
                        {{ $article->published_at->format('d M Y') }} &middot;
                        {{ $article->readingTimeMinutes() }} min read &middot;
                        {{ $article->comments_count }} {{ \Illuminate\Support\Str::plural('comment', $article->comments_count) }} &middot;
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
    @endforeach

    {{ $articles->links() }}

    <a href="{{ route('authors.index') }}">&larr; All authors</a>
@endsection
