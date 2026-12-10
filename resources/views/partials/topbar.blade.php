<div class="topbar">
    <div class="wrap topbar__inner">
        <a class="topbar__back" href="{{ route('landing') }}">← {{ __('I giornali del gruppo') }}</a>
        <div class="topbar__right">
            @include('partials.lang-switch')
            @auth
                <span class="topbar__user">👤 {{ auth()->user()->name }}</span>
                <form method="post" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="linklike">{{ __('Esci') }}</button>
                </form>
            @else
                <a href="{{ route('login') }}">👤 {{ __('Accedi') }}</a>
                <a href="{{ route('register') }}">{{ __('Registrati') }}</a>
            @endauth
        </div>
    </div>
</div>
