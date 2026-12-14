@extends('layouts.app', [
    'title' => $article->title,
    'description' => $article->summary,
    'ogType' => 'article',
    'ogImage' => $article->image?->url(),
    'canonical' => $article->url(),
])
@push('head')
<script type="application/ld+json">{!! json_encode([
    '@@context' => 'https://schema.org',
    '@type' => 'NewsArticle',
    'headline' => $article->title,
    'description' => $article->summary,
    'datePublished' => $article->published_at?->toAtomString(),
    'dateModified' => $article->updated_at?->toAtomString(),
    'author' => ['@type' => $article->byline && $article->byline !== 'Redazione' ? 'Person' : 'Organization', 'name' => $article->byline ?: config('torrente.publisher.name')],
    'publisher' => ['@type' => 'Organization', 'name' => config('torrente.publisher.name')],
    'image' => $article->image?->url(),
    'mainEntityOfPage' => $article->url(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush
@section('content')
@php
    $hasEasy = filled($article->easy_body);
    $easy = $hasEasy && request()->query('versione') === 'facile';
@endphp
<article class="article" lang="{{ $article->displayLangcode() }}">
    <header class="article__head">
        @include('partials.kicker', ['article' => $article])
        <h1 {{ $article->liveTranslate() }}>{{ $article->title }}</h1>
        @if ($article->summary)<p class="article__summary" {{ $article->liveTranslate() }}>{{ $article->summary }}</p>@endif
        @include('partials.meta', ['article' => $article, 'withByline' => true])
        @include('partials.translation-note', ['node' => $article])
        @if ($hasEasy)
            <nav class="reading-mode" aria-label="{{ __('Versione del testo') }}">
                <a href="{{ $article->url() }}" @if (! $easy) aria-current="page" @endif>{{ __('Versione completa') }}</a>
                <a href="{{ $article->url() }}?versione=facile" rel="nofollow" @if ($easy) aria-current="page" @endif>📖 {{ __('Facile da leggere') }}</a>
            </nav>
        @endif
    </header>

    @if ($article->youtubeId())
        @include('partials.video', ['article' => $article])
    @elseif ($article->image?->url())
        <figure class="article__image">
            <img src="{{ $article->image->url() }}" alt="{{ $article->image->alt }}" width="1280" height="720">
        </figure>
    @endif

    @if ($article->document)
        <p class="download">
            <a class="button" href="{{ $article->document->url() }}" download>📄 {{ __('Scarica l’articolo in PDF') }}</a>
        </p>
    @endif

    @if ($easy)
        <div class="prose prose--easy" {{ $article->liveTranslate() }}>
            {{-- Anche la versione facile è filtrata da App\Support\HtmlSanitizer al salvataggio. --}}
            {!! $article->easy_body !!}
        </div>
    @else
        <div class="prose" {{ $article->liveTranslate() }}>
            {{-- Il corpo è già filtrato da App\Support\HtmlSanitizer al salvataggio. --}}
            {!! $article->body !!}
        </div>
    @endif

    @if ($article->source_url)
        <p class="source"><strong>{{ __('Fonte') }}:</strong>
            <a href="{{ $article->source_url }}" rel="noopener noreferrer" target="_blank">{{ $article->source_name ?: parse_url($article->source_url, PHP_URL_HOST) }}</a></p>
    @endif

    @if ($article->tags->isNotEmpty())
        <p class="tags">@foreach ($article->tags as $t)<a href="{{ $t->url() }}">#{{ $t->name }}</a>@endforeach</p>
    @endif

    @include('partials.comments')
</article>

@if ($related->isNotEmpty())
<section class="band" aria-labelledby="correlati">
    <h2 id="correlati" class="section-title">{{ __('Leggi anche') }}</h2>
    <div class="grid3">
        @foreach ($related as $a)
            @include('partials.card', ['article' => $a])
        @endforeach
    </div>
</section>
@endif
@endsection
