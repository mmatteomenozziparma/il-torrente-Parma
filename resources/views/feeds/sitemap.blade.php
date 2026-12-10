{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('landing') }}</loc></url>
    <url><loc>{{ route('home') }}</loc><changefreq>daily</changefreq></url>
    @foreach ($nodes as $n)
    <url><loc>{{ $n->url() }}</loc><lastmod>{{ $n->updated_at?->toAtomString() }}</lastmod></url>
    @endforeach
    @foreach ($terms as $t)
    <url><loc>{{ $t->url() }}</loc></url>
    @endforeach
</urlset>
