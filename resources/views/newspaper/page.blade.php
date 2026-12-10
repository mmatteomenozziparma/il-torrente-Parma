@extends('layouts.app', ['title' => $page->title, 'description' => $page->summary])
@section('content')
<article class="article article--page" lang="{{ $page->displayLangcode() }}">
    <header class="article__head"><h1 {{ $page->liveTranslate() }}>{{ $page->title }}</h1>@include('partials.translation-note', ['node' => $page])</header>
    <div class="prose" {{ $page->liveTranslate() }}>{!! $page->body !!}</div>
</article>
@endsection
