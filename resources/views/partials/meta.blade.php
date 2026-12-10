<p class="meta">
    @if ($article->byline && ($withByline ?? false))<span>{{ $article->byline }}</span> · @endif
    <time datetime="{{ $article->published_at?->toAtomString() }}">{{ $article->published_at?->locale(app()->getLocale())->isoFormat('D MMMM YYYY') }}</time>
</p>
