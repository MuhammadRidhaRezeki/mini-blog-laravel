@extends('layouts.app')

@section('title', $article->title)

@section('content')
    <article>
        <h1 class="h2">{{ $article->title }}</h1>
        <p class="text-muted">
            By <a href="{{ route('authors.show', $article->author) }}">{{ $article->author->name }}</a> &middot;
            {{ $article->published_at->format('d M Y') }} &middot;
            {{ $article->readingTimeMinutes() }} min read &middot;
            <a href="{{ route('home', ['category' => $article->category->slug]) }}">{{ $article->category->name }}</a>
        </p>
        @if ($article->tags->isNotEmpty())
            <p>
                @foreach ($article->tags as $tag)
                    <a href="{{ route('home', ['tag' => $tag->slug]) }}"
                       class="badge bg-light text-dark border text-decoration-none">#{{ $tag->name }}</a>
                @endforeach
            </p>
        @endif

        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            @auth
                @if (auth()->user()->hasLiked($article))
                    <form method="POST" action="{{ route('articles.like.destroy', $article->slug) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-dark">
                            Liked ({{ $article->liked_by_count }}) — unlike
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('articles.like.store', $article->slug) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-dark">
                            Like ({{ $article->liked_by_count }})
                        </button>
                    </form>
                @endif

                @if (auth()->user()->hasBookmarked($article))
                    <form method="POST" action="{{ route('articles.bookmark.destroy', $article->slug) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-dark">Saved to reading list — remove</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('articles.bookmark.store', $article->slug) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-dark">Save to reading list</button>
                    </form>
                @endif
            @else
                <span class="text-muted small">
                    {{ $article->liked_by_count }} {{ \Illuminate\Support\Str::plural('like', $article->liked_by_count) }} —
                    <a href="{{ route('login') }}">log in</a> to like this article.
                </span>
            @endauth
        </div>

        @if ($article->coverUrl())
            <img src="{{ $article->coverUrl() }}" alt="" class="img-fluid rounded mb-4 w-100" style="max-height: 420px; object-fit: cover">
        @endif

        <div class="card mb-4">
            <div class="card-body article-body">
                {!! $article->bodyHtml() !!}
            </div>
        </div>
    </article>

    <section id="comments" class="mb-4">
        <h2 class="h5 mb-3">
            Comments ({{ $article->comments->count() }})
        </h2>

        @forelse ($article->comments as $comment)
            <div class="card mb-2">
                <div class="card-body py-2">
                    <p class="mb-1">
                        <strong>{{ $comment->author->name }}</strong>
                        <small class="text-muted">&middot; {{ $comment->created_at->format('d M Y, H:i') }}</small>
                    </p>
                    <p class="mb-1">{!! nl2br(e($comment->body)) !!}</p>
                    @auth
                        @if ($comment->canBeDeletedBy(auth()->user()))
                            <form method="POST" action="{{ route('comments.destroy', $comment) }}"
                                  onsubmit="return confirm('Delete this comment?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        @endif
                    @endauth
                </div>
            </div>
        @empty
            <p class="text-muted">No comments yet. Be the first to share your thoughts.</p>
        @endforelse

        @auth
            <form method="POST" action="{{ route('articles.comments.store', $article->slug) }}" class="card mt-3">
                <div class="card-body">
                    @csrf
                    <label for="comment-body" class="form-label">Leave a comment as {{ auth()->user()->name }}</label>
                    <textarea id="comment-body" name="body" rows="3" maxlength="2000"
                              class="form-control @error('body') is-invalid @enderror"
                              placeholder="What did you think of this article?">{{ old('body') }}</textarea>
                    @error('body')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <button type="submit" class="btn btn-dark mt-2">Post comment</button>
                </div>
            </form>
        @else
            <p class="mt-3">
                <a href="{{ route('login') }}">Log in</a> to join the discussion,
                or <a href="{{ route('register') }}">register</a> for an account.
            </p>
        @endauth
    </section>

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
