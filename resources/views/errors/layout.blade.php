@extends('layouts.app', ['title' => $code])
@section('content')
<section class="error-page">
    <p class="eyebrow">{{ __('Errore') }} {{ $code }}</p>
    <h1>{{ $message }}</h1>
    <p><a class="button" href="{{ route('home') }}">{{ __('Torna alla home del giornale') }}</a></p>
</section>
@endsection
