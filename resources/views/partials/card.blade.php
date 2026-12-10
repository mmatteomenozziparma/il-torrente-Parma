<article class="card {{ $variant ?? '' }}">
    @unless($noImage ?? false)
        @include('partials.thumb', ['article' => $article])
    @endunless
    <div class="card__body">
        @include('partials.kicker', ['article' => $article])
        <{{ $tag ?? 'h3' }} class="card__title" {{ $article->liveTranslate() }}><a href="{{ $article->url() }}">{{ $article->title }}</a></{{ $tag ?? 'h3' }}>
        @if ($showSummary ?? false)
            <p class="card__summary" {{ $article->liveTranslate() }}>{{ \Illuminate\Support\Str::limit($article->summary, 140) }}</p>
        @endif
        @include('partials.meta', ['article' => $article])
    </div>
</article>
