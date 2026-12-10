@extends('layouts.app', ['title' => __('Password dimenticata')])
@section('content')
<section class="login">
    <h1>{{ __('Password dimenticata') }}</h1>
    <p>{{ __('Inserisci l’email con cui ti sei registrato: ti invieremo un link per sceglierne una nuova.') }}</p>
    <form method="post" action="{{ route('password.email') }}" class="auth-form">
        @csrf
        <label for="email">{{ __('Email') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email">
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <button type="submit" class="button">{{ __('Invia il link') }}</button>
        <p class="small"><a href="{{ route('login') }}">{{ __('Torna all’accesso') }}</a></p>
    </form>
</section>
@endsection
