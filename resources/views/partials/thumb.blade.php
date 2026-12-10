{{-- Miniatura dell'articolo; se manca l'immagine mostra un riquadro con la categoria. --}}
@php($img = $article->image)
@php($cat = $article->categories->first())
<a class="thumb thumb--{{ $cat?->slug ?? 'generic' }} {{ $class ?? '' }}" href="{{ $article->url() }}" tabindex="-1" aria-hidden="true">
    @if ($img && $img->url())
        <img src="{{ $img->url() }}" alt="" loading="lazy" decoding="async" width="{{ $w ?? 640 }}" height="{{ $h ?? 360 }}">
    @else
        <span class="thumb__fallback">{{ $cat ? __($cat->name) : config('torrente.name') }}</span>
    @endif
    {{-- Le miniature generate hanno già il tasto play disegnato. --}}
    @if ($article->video_url && ! str_starts_with((string) $img?->path, 'media/thumbs/'))<span class="thumb__play" aria-hidden="true">▶</span>@endif
</a>
