{{-- Avviso sulla lingua del testo: traduzione automatica oppure originale italiano. --}}
@if ($node->isMachineTranslated())
    <p class="translation-note">🌐 {{ __('Traduzione automatica dall’italiano (DeepL). Il testo originale fa fede.') }}</p>
@elseif ($node->displayLangcode() !== app()->getLocale())
    <p class="translation-note" lang="{{ app()->getLocale() }}" data-live-note>🌐 {{ __('Questo testo non è ancora disponibile nella tua lingua: lo vedi nell’originale italiano.') }}</p>
@endif
