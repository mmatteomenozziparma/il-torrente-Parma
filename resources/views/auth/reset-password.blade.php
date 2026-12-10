@extends('layouts.app', ['title' => __('Nuova password')])
@section('content')
<section class="login">
    <h1>{{ __('Nuova password') }}</h1>
    <form method="post" action="{{ route('password.update') }}" class="auth-form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">{{ __('Email') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required maxlength="190" autocomplete="email">
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <label for="password">{{ __('Password (almeno 10 caratteri, con lettere e numeri)') }}</label>
        <input id="password" name="password" type="password" required minlength="10" maxlength="200" autocomplete="new-password">
        @error('password')<p class="error">{{ $message }}</p>@enderror
        <label for="password_confirmation">{{ __('Ripeti la password') }}</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="10" maxlength="200" autocomplete="new-password">
        <button type="submit" class="button">{{ __('Salva la nuova password') }}</button>
    </form>
</section>
@endsection
