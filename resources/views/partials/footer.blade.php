@php($pub = config('torrente.publisher'))
<footer class="footer">
    <div class="wrap footer__grid">
        <section>
            <h2>{{ __('Contatti') }}</h2>
            <p><strong>{{ $pub['name'] }}</strong><br>{{ $pub['address'] }}<br>
                ✉️ <a href="mailto:{{ $pub['email'] }}">{{ $pub['email'] }}</a></p>
            <p><a href="{{ route('about') }}">{{ __('Chi siamo – Redazione') }}</a><br>
                <a href="mailto:{{ $pub['email'] }}?subject=Segnalazione%20-%20Il%20Torrente">{{ __('Segnala una notizia') }}</a></p>
        </section>
        <section>
            <h2>{{ __('Privacy') }}</h2>
            <p><a href="{{ route('privacy') }}">Privacy Policy</a><br><a href="{{ route('cookies') }}">Cookie Policy</a></p>
            <p class="small">{{ __('Per esercitare i tuoi diritti sui dati personali scrivi a') }} <a href="mailto:{{ $pub['email'] }}">{{ $pub['email'] }}</a>.</p>
        </section>
        <section>
            <h2>{{ __('Lingua') }} / Language</h2>
            @include('partials.lang-switch')
            <h2 class="footer__h2-spaced">{{ config('torrente.name') }}</h2>
            <p class="footer__links">
                <a href="{{ route('home') }}">{{ __('Home del giornale') }}</a>
                @foreach (\App\Models\Term::categories()->get() as $cat)
                    <a href="{{ $cat->url() }}">{{ __($cat->name) }}</a>
                @endforeach
                <a href="{{ route('feed') }}">RSS</a>
            </p>
        </section>
    </div>
    <p class="footer__copy">© {{ now()->year }} {{ $pub['name'] }} · {{ $pub['address'] }} · {{ __('Tutti i diritti riservati') }}</p>
</footer>
