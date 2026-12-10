@extends('layouts.app', ['title' => $page->title, 'description' => $page->summary])
@section('content')
<article class="article article--page" lang="{{ $page->langcode }}">
    <header class="article__head"><h1>{{ $page->title }}</h1></header>
    <div class="prose">{!! $page->body !!}</div>
</article>
@endsection
