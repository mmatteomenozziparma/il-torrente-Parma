@php
    $locale = app()->getLocale();
    $dir = config("torrente.locales.$locale.dir", 'ltr');
    $pageTitle = isset($title) ? $title.' · '.config('torrente.name') : config('torrente.name').' · '.__(config('torrente.tagline'));
    $pageDescription = $description ?? __(config('torrente.tagline'));
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($pageDescription), 160) }}">
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    <meta property="og:site_name" content="{{ config('torrente.name') }}">
    <meta property="og:title" content="{{ $title ?? config('torrente.name') }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($pageDescription), 200) }}">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:url" content="{{ $canonical ?? url()->current() }}">
    @isset($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endisset
    <link rel="alternate" type="application/rss+xml" title="{{ config('torrente.name') }}" href="{{ route('feed') }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/torrente.css') }}?v={{ filemtime(public_path('css/torrente.css')) }}">
    <script src="{{ asset('js/torrente.js') }}?v={{ filemtime(public_path('js/torrente.js')) }}" defer></script>
    @stack('head')
</head>
<body class="@yield('body-class')">
<a class="skip-link" href="#contenuto">{{ __('Vai al contenuto') }}</a>

@include('partials.topbar')

@unless(View::hasSection('no-masthead'))
<header class="masthead">
    <div class="wrap masthead__inner">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand__logo" aria-hidden="true">T</span>
            <span class="brand__text">
                <span class="brand__name">{{ config('torrente.name') }}</span>
                <span class="brand__tagline">{{ __(config('torrente.tagline')) }}</span>
            </span>
        </a>
        <nav class="mainnav" aria-label="{{ __('Sezioni del giornale') }}">
            <a href="{{ route('home') }}" @class(['is-active' => request()->routeIs('home')])>{{ __('Home') }}</a>
            @foreach (\App\Models\Term::categories()->get() as $cat)
                <a href="{{ $cat->url() }}" @class(['is-active' => request()->is('categoria/'.$cat->slug)])>{{ __($cat->name) }}</a>
            @endforeach
            <a href="{{ route('about') }}" @class(['is-active' => request()->routeIs('about')])>{{ __('Chi siamo') }}</a>
        </nav>
    </div>
</header>
@endunless

<main id="contenuto" class="@yield('main-class', 'wrap main')">
    @if (session('status'))
        <p class="flash" role="status">{{ session('status') }}</p>
    @endif
    @if (app()->getLocale() !== 'it')
        {{-- Traduzione dal vivo dei testi rimasti in italiano (vedi public/js/torrente.js). --}}
        <div class="live-tr" data-live-banner role="status" hidden
             data-ask="{{ __('Alcuni testi di questa pagina sono ancora in italiano.') }}"
             data-working="{{ __('Traduzione in corso…') }}"
             data-done="{{ __('Pagina tradotta dal traduttore integrato nel browser, senza inviare il testo a terzi.') }}"
             data-unsupported="{{ __('Il tuo browser non sa tradurre la pagina da solo: usa la funzione “Traduci” del browser oppure Chrome o Edge aggiornati.') }}">
            <span data-live-text></span>
            <button type="button" class="button button--small" hidden>{{ __('Traduci ora') }}</button>
        </div>
    @endif
    @yield('content')
</main>

@include('partials.footer')
</body>
</html>
