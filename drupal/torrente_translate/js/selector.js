(function (Drupal, once) {
  'use strict';
  Drupal.behaviors.torrenteLanguageSelector = {
    attach(context) {
      once('torrente-language', 'select[data-torrente-language]', context).forEach((select) => {
        // Use the current translated hostname when the provider preserves it.
        const match = Array.from(select.options).find((option) => {
          try { return new URL(option.value).hostname === window.location.hostname; }
          catch (_) { return false; }
        });
        if (match) select.value = match.value;
        select.addEventListener('change', () => {
          const selected = select.options[select.selectedIndex];
          if (!selected || !selected.value) return;
          const destination = new URL(selected.value);
          // Options come from an administrator-approved HTTPS origin allowlist.
          if (destination.protocol === 'https:') window.location.assign(destination.href);
        });
      });
    }
  };
})(Drupal, once);
