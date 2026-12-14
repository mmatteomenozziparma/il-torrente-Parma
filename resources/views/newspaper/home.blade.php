@extends('layouts.app')
@section('content')
<h1 class="visually-hidden">{{ config('torrente.name') }} – {{ __(config('torrente.tagline')) }}</h1>

@if ($hero->isNotEmpty())
<section class="hero" aria-label="{{ __('In evidenza') }}">
    @php($lead = $hero->first())
    <article class="hero__lead">
        @include('partials.thumb', ['article' => $lead, 'w' => 1280, 'h' => 720])
        <div class="hero__text">
            @include('partials.kicker', ['article' => $lead])
            <h2 {{ $lead->liveTranslate() }}><a href="{{ $lead->url() }}">{{ $lead->title }}</a></h2>
            <p {{ $lead->liveTranslate() }}>{{ \Illuminate\Support\Str::limit($lead->summary, 160) }}</p>
            @include('partials.meta', ['article' => $lead, 'withByline' => true])
        </div>
    </article>
    <div class="hero__side">
        @foreach ($hero->skip(1) as $a)
            @include('partials.card', ['article' => $a, 'variant' => 'card--compact'])
        @endforeach
    </div>
</section>
@endif

<div class="columns">
    <section class="columns__main" aria-labelledby="ultime">
        <h2 id="ultime" class="section-title">{{ __('Ultime notizie') }}</h2>
        <div class="list">
            @foreach ($latest as $a)
                @include('partials.card', ['article' => $a, 'variant' => 'card--row', 'showSummary' => true])
            @endforeach
        </div>
    </section>

    <aside class="columns__side">
        <section class="box box--breaking">
            <h2>🔥 {{ __('Ultim’ora') }}</h2>
            <ol class="breaking">
                @foreach ($breaking as $a)
                    <li><time datetime="{{ $a->published_at?->toAtomString() }}">{{ $a->published_at?->locale(config('torrente.locales.'.app()->getLocale().'.date', app()->getLocale()))->isoFormat('D MMM') }}</time>
                        <a href="{{ $a->url() }}" {{ $a->liveTranslate() }}>{{ $a->title }}</a></li>
                @endforeach
            </ol>
        </section>
        <section class="box">
            <h2>{{ __('Cerca nel giornale') }}</h2>
            @include('partials.search-form')
            <p class="small">{{ __('Chi scrive queste pagine:') }} <a href="{{ route('about') }}">{{ __('la redazione') }}</a>.</p>
        </section>
        <section class="box">
            <h2># Hashtag</h2>
            <p class="tags">
                @foreach ($tags as $t)<a href="{{ $t->url() }}">#{{ $t->name }}</a>@endforeach
            </p>
        </section>
    </aside>
</div>

@foreach (['street-tutor', 'sicurezza'] as $slug)
    @if ($sections[$slug]['term'] && $sections[$slug]['items']->isNotEmpty())
    <section class="band" aria-labelledby="sez-{{ $slug }}">
        <header class="band__head">
            <h2 id="sez-{{ $slug }}" class="section-title">{{ __($sections[$slug]['term']->name) }}</h2>
            <a href="{{ $sections[$slug]['term']->url() }}">{{ __('Tutto su') }} {{ __($sections[$slug]['term']->name) }} →</a>
        </header>
        <div class="grid4">
            @foreach ($sections[$slug]['items'] as $a)
                @include('partials.card', ['article' => $a])
            @endforeach
        </div>
    </section>
    @endif
@endforeach

<section class="grid3 band">
    @foreach (['eventi', 'territorio', 'lavoro'] as $slug)
        @if ($sections[$slug]['term'])
        <div class="minilist">
            <h2 class="section-title">{{ __($sections[$slug]['term']->name) }}</h2>
            <ul>
                @foreach ($sections[$slug]['items'] as $a)
                    <li><a href="{{ $a->url() }}" {{ $a->liveTranslate() }}>{{ $a->title }}</a></li>
                @endforeach
            </ul>
            <a class="more" href="{{ $sections[$slug]['term']->url() }}">{{ __('Tutte') }} →</a>
        </div>
        @endif
    @endforeach
</section>

@if ($videos->isNotEmpty())
<section class="band band--dark" aria-labelledby="webtv">
    <header class="band__head">
        <h2 id="webtv" class="section-title">▶ Web TV</h2>
        <a href="{{ route('category.show', 'web-tv') }}">{{ __('Tutti i video') }} →</a>
    </header>
    <div class="grid4">
        @foreach ($videos as $a)
            @include('partials.card', ['article' => $a, 'variant' => 'card--dark'])
        @endforeach
    </div>
</section>
@endif
@endsection
