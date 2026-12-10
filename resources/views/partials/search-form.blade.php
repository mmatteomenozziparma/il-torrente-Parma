<form class="search" method="get" action="{{ route('search') }}" role="search">
    <label for="q-{{ $id ?? 'side' }}" class="visually-hidden">{{ __('Cerca') }}</label>
    <input id="q-{{ $id ?? 'side' }}" type="search" name="q" value="{{ $q ?? '' }}" maxlength="100" placeholder="{{ __('Cerca un articolo…') }}" required minlength="2">
    <button type="submit">{{ __('Cerca') }}</button>
</form>
