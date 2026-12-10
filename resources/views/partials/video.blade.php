{{-- Video YouTube "a due clic": nessuna connessione a Google finché il lettore non preme play. --}}
@php($ytId = $article->youtubeId())
@if ($ytId)
<figure class="video">
    <div class="video__frame" data-yt="{{ $ytId }}" data-title="{{ $article->title }}">
        @if ($article->image?->url())
            <img src="{{ $article->image->url() }}" alt="" loading="lazy" width="1280" height="720">
        @endif
        <button type="button" class="video__play">
            <span aria-hidden="true">▶</span> {{ __('Guarda il video') }}
        </button>
    </div>
    <figcaption class="small">
        {{ __('Premendo il pulsante il video viene caricato da YouTube (Google), che riceve il tuo indirizzo IP.') }}
        <a href="https://www.youtube.com/watch?v={{ $ytId }}" rel="noopener noreferrer" target="_blank">{{ __('Apri su YouTube') }} ↗</a>
    </figcaption>
</figure>
@endif
