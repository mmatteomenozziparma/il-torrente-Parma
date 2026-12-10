@extends('layouts.app', ['title' => __('Conferma la tua email')])
@section('content')
<section class="login">
    <h1>{{ __('Conferma la tua email') }}</h1>
    <p>{{ __('Per commentare devi confermare il tuo indirizzo email. Apri il link che ti abbiamo inviato a') }} <strong>{{ auth()->user()->email }}</strong>.</p>
    <form method="post" action="{{ route('verification.send') }}" class="auth-form">
        @csrf
        <button type="submit" class="button">{{ __('Invia di nuovo l’email') }}</button>
    </form>
</section>
@endsection
