@extends('layouts.app')

@section('title', $article->title)

@section('content')
    <article>
        <h1 class="h2">{{ $article->title }}</h1>
        <p class="text-muted">
            By {{ $article->author->name }} &middot;
            {{ $article->published_at->format('d M Y') }} &middot;
            {{ $article->readingTimeMinutes() }} min read &middot;
            <a href="{{ route('home', ['category' => $article->category->slug]) }}">{{ $article->category->name }}</a>
        </p>

        <div class="card mb-4">
            <div class="card-body">
                {!! nl2br(e($article->body)) !!}
            </div>
        </div>
    </article>

    @if ($related->isNotEmpty())
        <h2 class="h5 mb-3">More in {{ $article->category->name }}</h2>
        <div class="row">
            @foreach ($related as $item)
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="h6 card-title">
                                <a href="{{ route('articles.show', $item->slug) }}" class="text-decoration-none text-dark">{{ $item->title }}</a>
                            </h3>
                            <p class="card-text text-muted small">{{ $item->excerpt }}</p>
                            <p class="card-text"><small class="text-muted">{{ $item->published_at->format('d M Y') }}</small></p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <a href="{{ route('home') }}">&larr; Back to all articles</a>
@endsection
