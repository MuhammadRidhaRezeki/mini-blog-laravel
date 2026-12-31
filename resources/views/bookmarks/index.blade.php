@extends('layouts.app')

@section('title', 'Reading list')

@section('content')
    <h1 class="h3 mb-1">Reading list</h1>
    <p class="text-muted mb-4">
        Articles you saved, most recently saved first. Only you can see this list.
        If an article is unpublished it disappears here until it goes live again.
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
                        saved {{ \Illuminate\Support\Carbon::parse($article->pivot->created_at)->format('d M Y') }} &middot;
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
                <form method="POST" action="{{ route('articles.bookmark.destroy', $article->slug) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove from reading list</button>
                </form>
            </div>
        </article>
    @empty
        <div class="alert alert-info">
            Nothing saved yet. Open an article and choose
            &ldquo;Save to reading list&rdquo; to keep it here for later.
        </div>
    @endforelse

    {{ $articles->links() }}
@endsection
