@extends('layouts.app', ['title' => __('Accedi')])
@section('content')
<section class="login">
    <h1>{{ __('Accedi') }}</h1>
    <p>{{ __('Entra per commentare gli articoli de') }} <strong>{{ config('torrente.name') }}</strong>. {{ __('Scegli come accedere:') }}</p>
    @error('social')<p class="error" role="alert">{{ $message }}</p>@enderror
    @if (empty($providers))
        <p class="muted">{{ __('L’accesso dei lettori non è ancora attivo.') }}</p>
    @else
        <div class="login__providers">
            @foreach ($providers as $key => $label)
                <a class="button button--{{ $key }}" href="{{ route('social.redirect', $key) }}">{{ __('Continua con') }} {{ $label }}</a>
            @endforeach
        </div>
        <p class="small">{{ __('Non hai un account? Viene creato al primo accesso, è gratis.') }}
            {{ __('Non riceviamo mai la tua password. Dettagli nella') }} <a href="{{ route('privacy') }}">Privacy Policy</a>.</p>
    @endif
</section>
@endsection
