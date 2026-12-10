@extends('layouts.app', ['title' => $mode === 'register' ? __('Registrati') : __('Accedi')])
@section('content')
<section class="login">
    <h1>{{ $mode === 'register' ? __('Registrati') : __('Accedi') }}</h1>
    <p>{{ __('Entra per commentare gli articoli de') }} <strong>{{ config('torrente.name') }}</strong>. {{ __('Scegli come accedere:') }}</p>
    @error('social')<p class="error" role="alert">{{ $message }}</p>@enderror

    @if (empty($providers) && ! $emailLogin)
        <p class="muted">{{ __('L’accesso dei lettori non è ancora attivo.') }}</p>
    @endif

    @if (! empty($providers))
        <div class="login__providers">
            @foreach ($providers as $key => $label)
                <a class="button button--{{ $key }}" href="{{ route('social.redirect', $key) }}">{{ __('Continua con') }} {{ $label }}</a>
            @endforeach
        </div>
        <p class="small">{{ __('Con questi servizi l’account viene creato al primo accesso e non riceviamo mai la tua password.') }}</p>
    @endif

    @if ($emailLogin)
        @if (! empty($providers))<p class="login__or"><span>{{ __('oppure con la tua email') }}</span></p>@endif

        @if ($mode === 'register')
            <form method="post" action="{{ route('register.email') }}" class="auth-form">
                @csrf
                <label for="name">{{ __('Nome visibile nei commenti') }}</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required minlength="2" maxlength="80" autocomplete="name">
                @error('name')<p class="error">{{ $message }}</p>@enderror

                <label for="email">{{ __('Email') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email">
                @error('email')<p class="error">{{ $message }}</p>@enderror

                <label for="password">{{ __('Password (almeno 10 caratteri, con lettere e numeri)') }}</label>
                <input id="password" name="password" type="password" required minlength="10" maxlength="200" autocomplete="new-password">
                @error('password')<p class="error">{{ $message }}</p>@enderror

                <label for="password_confirmation">{{ __('Ripeti la password') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="10" maxlength="200" autocomplete="new-password">

                <label class="check"><input type="checkbox" name="privacy" value="1" required @checked(old('privacy'))>
                    <span>{{ __('Ho letto l’informativa sulla privacy') }} (<a href="{{ route('privacy') }}">Privacy Policy</a>)</span></label>
                @error('privacy')<p class="error">{{ $message }}</p>@enderror

                <div class="hp" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
                <button type="submit" class="button">{{ __('Crea l’account') }}</button>
                <p class="small">{{ __('Hai già un account?') }} <a href="{{ route('login') }}">{{ __('Accedi') }}</a></p>
            </form>
        @else
            <form method="post" action="{{ route('login.email') }}" class="auth-form">
                @csrf
                <label for="email">{{ __('Email') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email">
                @error('email')<p class="error" role="alert">{{ $message }}</p>@enderror

                <label for="password">{{ __('Password') }}</label>
                <input id="password" name="password" type="password" required maxlength="200" autocomplete="current-password">

                <label class="check"><input type="checkbox" name="ricordami" value="1"> <span>{{ __('Ricordami su questo dispositivo') }}</span></label>
                <button type="submit" class="button">{{ __('Accedi') }}</button>
                <p class="small"><a href="{{ route('password.request') }}">{{ __('Password dimenticata?') }}</a> · {{ __('Non hai un account?') }} <a href="{{ route('register') }}">{{ __('Registrati') }}</a></p>
            </form>
        @endif
    @endif
    <p class="small">{{ __('Dettagli sul trattamento dei dati nella') }} <a href="{{ route('privacy') }}">Privacy Policy</a>.</p>
</section>
@endsection
