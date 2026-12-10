@if ($article->categories->isNotEmpty())
    <p class="kicker">
        @foreach ($article->categories as $c)<a href="{{ $c->url() }}">{{ __($c->name) }}</a>@if (! $loop->last), @endif @endforeach
    </p>
@endif
