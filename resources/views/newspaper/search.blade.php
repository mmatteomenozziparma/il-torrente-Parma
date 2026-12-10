@extends('layouts.app', ['title' => __('Cerca nel giornale')])
@section('content')
<header class="listing__head">
    <h1>{{ __('Cerca nel giornale') }}</h1>
    @include('partials.search-form', ['id' => 'main', 'q' => $q])
</header>
@if ($results)
    <p class="muted">{{ trans_choice('{0} Nessun risultato per «:q».|{1} Un risultato per «:q».|[2,*] :count risultati per «:q».', $results->total(), ['q' => $q, 'count' => $results->total()]) }}</p>
    <div class="list">
        @foreach ($results as $a)
            @include('partials.card', ['article' => $a, 'variant' => 'card--row', 'showSummary' => true])
        @endforeach
    </div>
    {{ $results->links() }}
@endif
@endsection
