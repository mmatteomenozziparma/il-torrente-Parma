{{-- Menu lingue a tendina: funziona senza JavaScript (details/summary + form POST). --}}
<details class="langs">
    <summary>🌐 {{ __('Lingua') }} / Language <span class="langs__current">{{ strtoupper(app()->getLocale()) }}</span></summary>
    <form method="post" action="{{ route('locale.update') }}" class="langs__menu">
        @csrf
        @foreach (config('torrente.locales') as $code => $l)
            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" dir="{{ $l['dir'] }}"
                    @if (app()->getLocale() === $code) aria-current="true" @endif>{{ $l['label'] }}</button>
        @endforeach
    </form>
</details>
