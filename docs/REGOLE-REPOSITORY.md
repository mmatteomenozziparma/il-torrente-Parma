# Regole della repository

Il ramo `main` è protetto da due regole (GitHub → Settings → Rules → Rulesets).

## «main: controlli obbligatori» (nessuna eccezione, nemmeno per l'amministratore)

- Niente push forzati e niente cancellazione di `main`.
- Si entra in `main` solo con una pull request.
- La PR si può unire solo se sono verdi tutti questi controlli della CI:
  - `tests`: test Laravel e stile del codice;
  - `security`: vulnerabilità note nelle dipendenze e segreti nel codice;
  - `compatibilita`: una sola versione di PHP in composer.json, Dockerfile e CI; `composer.lock` allineato; nessun conflitto di merge dimenticato; codice Drupal valido; requisiti di piattaforma;
  - `drupal-12`: moduli e tema installati davvero su un Drupal 12 pulito, con la home che risponde senza errori;
  - `dipendenze`: nessuna dipendenza nuova con vulnerabilità gravi.
- Il ramo della PR deve essere aggiornato con `main` prima del merge, così i controlli girano sul codice che finirà davvero in `main`.

## «main: revisione» (l'amministratore la può saltare solo dentro una PR)

- Serve 1 approvazione; un nuovo commit annulla l'approvazione precedente.
- Tutte le discussioni della PR devono essere risolte.
- Il proprietario della repository può unire le sue PR senza approvazione (GitHub non permette di approvare la propria PR), ma sempre con i controlli verdi e mai con push diretti.

## Se un controllo blocca il merge

Apri il controllo rosso nella PR e leggi il messaggio `Error`: dice cosa non è allineato. `bash scripts/verifica-compatibilita.sh` ripete in locale gli stessi controlli di compatibilità.

## Come si attivano

Le due regole sono in `.github/rulesets/`. Su GitHub: **Settings → Rules → Rulesets → New ruleset → Import a ruleset**, scegli `main-controlli-obbligatori.json`, poi **Create**; ripeti con `main-revisione.json`.
