<section id="commenti" class="comments" aria-labelledby="commenti-titolo">
    <h2 id="commenti-titolo">{{ __('Commenti') }} ({{ $comments->count() }})</h2>

    @forelse ($comments as $c)
        <article class="comment" id="commento-{{ $c->id }}">
            <header>
                <strong>{{ $c->user->name }}</strong>
                <time datetime="{{ $c->created_at->toAtomString() }}">{{ $c->created_at->locale(config('torrente.locales.'.app()->getLocale().'.date', app()->getLocale()))->isoFormat('D MMMM YYYY, HH:mm') }}</time>
            </header>
            <p>{!! nl2br(e($c->body)) !!}</p>
        </article>
    @empty
        <p class="muted">{{ __('Nessun commento. Scrivi il primo!') }}</p>
    @endforelse

    @if ($article->isOpenForComments())
        @auth
            @if (config('torrente.require_verified_email') && ! auth()->user()->hasVerifiedEmail())
                <p class="login-cta">{{ __('Per commentare conferma prima il tuo indirizzo email.') }} <a href="{{ route('verification.notice') }}">{{ __('Invia di nuovo l’email') }}</a></p>
            @else
            <form method="post" action="{{ route('comments.store', $article->slug) }}" class="comment-form">
                @csrf
                <label for="body">{{ __('Il tuo commento') }}</label>
                <textarea id="body" name="body" rows="5" maxlength="3000" required>{{ old('body') }}</textarea>
                @error('body')<p class="error">{{ $message }}</p>@enderror
                <div class="hp" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
                <p class="small">{{ __('Il nome e il testo saranno pubblici. Leggi la') }} <a href="{{ route('privacy') }}">Privacy Policy</a>.</p>
                <button type="submit" class="button">{{ __('Pubblica il commento') }}</button>
            </form>
            @endif
        @else
            <p class="login-cta"><a class="button" href="{{ route('login', ['torna' => '/'.request()->path()]) }}">{{ __('Accedi per commentare') }}</a></p>
        @endauth
    @endif
</section>
