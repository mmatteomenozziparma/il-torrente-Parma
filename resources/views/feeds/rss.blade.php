{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
    <title>{{ config('torrente.name') }}</title>
    <link>{{ route('home') }}</link>
    <description>{{ config('torrente.tagline') }}</description>
    <language>it-it</language>
    <atom:link href="{{ route('feed') }}" rel="self" type="application/rss+xml"/>
    @foreach ($items as $a)
    <item>
        <title>{{ $a->title }}</title>
        <link>{{ $a->url() }}</link>
        <guid isPermaLink="false">urn:uuid:{{ $a->uuid }}</guid>
        <pubDate>{{ $a->published_at?->toRssString() }}</pubDate>
        @foreach ($a->categories as $c)<category>{{ $c->name }}</category>@endforeach
        <description>{{ $a->summary }}</description>
    </item>
    @endforeach
</channel>
</rss>
