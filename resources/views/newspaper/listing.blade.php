@extends('layouts.app', ['title' => ($term->vocabulary === 'tags' ? '#' : '').__($term->name), 'description' => $term->description])
@section('content')
<header class="listing__head">
    <p class="eyebrow">{{ $term->vocabulary === 'tags' ? 'Hashtag' : __('Sezione') }}</p>
    <h1>{{ $term->vocabulary === 'tags' ? '#' : '' }}{{ __($term->name) }}</h1>
    @if ($term->description)<p class="lead">{{ __($term->description) }}</p>@endif
</header>
<div class="list">
    @forelse ($articles as $a)
        @include('partials.card', ['article' => $a, 'variant' => 'card--row', 'showSummary' => true])
    @empty
        <p class="muted">{{ __('Nessun articolo in questa sezione.') }}</p>
    @endforelse
</div>
{{ $articles->links() }}
@endsection
