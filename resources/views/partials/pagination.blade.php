@if ($paginator->hasPages())
<nav class="pager" aria-label="{{ __('Pagine') }}">
    @if ($paginator->onFirstPage())
        <span class="pager__off">← {{ __('Più recenti') }}</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev">← {{ __('Più recenti') }}</a>
    @endif
    <span>{{ __('Pagina') }} {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Meno recenti') }} →</a>
    @else
        <span class="pager__off">{{ __('Meno recenti') }} →</span>
    @endif
</nav>
@endif
