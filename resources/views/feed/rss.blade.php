{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/">
    <channel>
        <title>{{ config('app.name', 'Mini Blog') }}</title>
        <link>{{ route('home') }}</link>
        <description>Latest published articles from {{ config('app.name', 'Mini Blog') }}.</description>
        <language>{{ str_replace('_', '-', app()->getLocale()) }}</language>
        <atom:link href="{{ route('feed.rss') }}" rel="self" type="application/rss+xml" />
        @if ($articles->isNotEmpty())
            <lastBuildDate>{{ $articles->first()->published_at->toRssString() }}</lastBuildDate>
        @endif
        @foreach ($articles as $article)
            <item>
                <title>{{ $article->title }}</title>
                <link>{{ route('articles.show', $article) }}</link>
                <guid isPermaLink="true">{{ route('articles.show', $article) }}</guid>
                <description>{{ $article->excerpt }}</description>
                @if ($article->category)
                    <category>{{ $article->category->name }}</category>
                @endif
                @foreach ($article->tags as $tag)
                    <category>{{ $tag->name }}</category>
                @endforeach
                @if ($article->author)
                    <dc:creator>{{ $article->author->name }}</dc:creator>
                @endif
                <pubDate>{{ $article->published_at->toRssString() }}</pubDate>
            </item>
        @endforeach
    </channel>
</rss>
