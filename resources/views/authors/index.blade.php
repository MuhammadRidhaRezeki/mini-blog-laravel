@extends('layouts.app')

@section('title', 'Authors')

@section('content')
    <h1 class="h3 mb-1">Authors</h1>
    <p class="text-muted mb-4">Everyone with a published article on Mini Blog, most prolific first.</p>

    <div class="row">
        @forelse ($authors as $author)
            <div class="col-md-6 col-lg-4 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <span class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center me-3"
                                  style="width: 48px; height: 48px; font-weight: 600">{{ $author->initials() }}</span>
                            <div>
                                <h2 class="h6 card-title mb-0">
                                    <a href="{{ route('authors.show', $author) }}" class="text-decoration-none text-dark">{{ $author->name }}</a>
                                </h2>
                                <small class="text-muted text-capitalize">{{ $author->role }} &middot; since {{ $author->created_at->format('M Y') }}</small>
                            </div>
                        </div>
                        <p class="card-text mb-1">
                            <strong>{{ $author->published_articles_count }}</strong>
                            {{ \Illuminate\Support\Str::plural('article', $author->published_articles_count) }} &middot;
                            <strong>{{ $author->comments_received_count }}</strong>
                            {{ \Illuminate\Support\Str::plural('comment', $author->comments_received_count) }} received
                        </p>
                        @if ($author->latest_published_at)
                            <p class="card-text"><small class="text-muted">Latest article {{ \Illuminate\Support\Carbon::parse($author->latest_published_at)->format('d M Y') }}</small></p>
                        @endif
                        <a href="{{ route('authors.show', $author) }}" class="btn btn-sm btn-outline-dark">View profile</a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-info">No published articles yet, so there are no public author profiles.</div>
            </div>
        @endforelse
    </div>
@endsection
