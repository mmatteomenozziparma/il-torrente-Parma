@extends('layouts.app', ['title' => __('I nostri giornali'), 'description' => __('Le testate del gruppo in un unico posto. Scegli il giornale che vuoi leggere.')])
@section('no-masthead', true)
@section('main-class', 'landing')
@section('content')
<section class="landing__hero">
    <div class="wrap">
        <p class="eyebrow">WolfPress · {{ __('Informazione') }}</p>
        <h1>{{ __('I nostri giornali') }}</h1>
        <p class="lead">{{ __('Le testate del gruppo in un unico posto. Scegli il giornale che vuoi leggere.') }}</p>
    </div>
</section>
<div class="wrap landing__grid">
    <article class="paper paper--live">
        <span class="brand__logo" aria-hidden="true">T</span>
        <h2><a href="{{ route('home') }}">{{ config('torrente.name') }}</a></h2>
        <p>{{ __('Notizie da Parma, Reggio Emilia e provincia: cronaca, sicurezza, eventi, territorio, lavoro e Web TV.') }}</p>
        <p><strong><a href="{{ route('home') }}">{{ __('Leggi Il Torrente') }} →</a></strong></p>
    </article>
    @foreach ([1, 2] as $i)
    <article class="paper paper--soon">
        <p class="eyebrow">{{ __('Prossimamente') }}</p>
        <h2>{{ __('Nuova testata') }}</h2>
        <p>{{ __('Un nuovo giornale del gruppo è in arrivo.') }}</p>
    </article>
    @endforeach
</div>
<div class="wrap landing__video">
    <h2>{{ config('torrente.name') }} {{ __('in 60 secondi') }}</h2>
    <video controls preload="none" poster="{{ asset('media/video/il-torrente-60s-poster.jpg') }}" width="1280" height="720">
        <source src="{{ asset('media/video/il-torrente-60s.mp4') }}" type="video/mp4">
        <a href="{{ asset('media/video/il-torrente-60s.mp4') }}">{{ __('Scarica il video') }}</a>
    </video>
</div>
@endsection
