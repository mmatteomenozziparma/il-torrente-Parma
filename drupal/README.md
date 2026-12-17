# Portare Il Torrente su Drupal

> **Drupal 12:** usa [IMPORTA-IN-DRUPAL-12.md](IMPORTA-IN-DRUPAL-12.md). Lo script `importa-contenuti.php` non ha bisogno di Drush né di moduli aggiuntivi e importa anche traduzioni e testi facili da leggere. La procedura qui sotto (Drush + migrate_plus) vale per Drupal 11.

Il sito Laravel usa già lo stesso modello dati di Drupal, così il passaggio è una migrazione e non un rifacimento.

| Laravel (tabella) | Drupal |
|---|---|
| `nodes` con `type = article` | Nodo, tipo di contenuto **article** |
| `nodes` con `type = page` | Nodo, tipo di contenuto **page** |
| `taxonomy_terms` (`category`, `tags`) | Termini dei vocabolari **category** e **tags** |
| `media` (`image`, `document`, `video_file`) | Entità Media dei tipi **image**, **document**, **video_file** |
| `comments` | Commenti (tipo **comment**) |
| `uuid` su ogni entità | `uuid` dell'entità: resta uguale dopo la migrazione |
| `langcode` + `translation_of` | Lingua del nodo e traduzioni (modulo Content Translation) |
| `body` + `body_format = basic_html` | Campo `body` con formato testo **Basic HTML** |
| `legacy_path`, URL `/articolo/{slug}` | Alias di percorso (`path`) |

Ci sono due strade per leggere i contenuti:

1. **API live**: il sito Laravel espone `/jsonapi/...` con la stessa forma del modulo JSON:API di Drupal (`node--article`, `taxonomy_term--tags`, ecc.).
2. **File**: `php artisan torrente:export-drupal` scrive i JSON in `storage/app/drupal-export/`.

## Passi (Drupal 11)

1. Installa i moduli contrib: `composer require drush/drush drupal/migrate_plus drupal/migrate_tools`. Il modulo `migrate_file` non serve più: i file li scarica il plugin `torrente_file_import` incluso in `torrente_migrate`.
2. Su un sito installato con la recipe `standard`, aggiungi i tipi di contenuto con le recipe core: `drush recipe core/recipes/page_content_type`, poi `article_tags`, `article_comment`, `image_media_type`, `document_media_type`, `local_video_media_type`.
3. Crea il vocabolario **category** e i campi dell'articolo (`field_category`, `field_tags`, `field_image` e `field_document` come riferimenti a Media, `field_video`, `field_source`, `field_byline`): `drush php:script /percorso/drupal/prepara-campi.php`. Lo script sostituisce il campo immagine `field_image` delle recipe con un riferimento a Media.
4. Imposta `$settings['file_private_path']` in `settings.php`, esporta i contenuti con `php artisan torrente:export-drupal` e copia i JSON di `storage/app/drupal-export/` nella cartella privata, sotto `torrente/` (cioè `private://torrente/`). In alternativa cambia `urls` e `data_fetcher_plugin: http` nel gruppo per leggere l'API live.
5. Copia `drupal/torrente_migrate` in `web/modules/custom/` e abilitalo (`drush en torrente_migrate`).
6. Se i PDF hanno indirizzi locali (`APP_URL`), tieni acceso il sito Laravel (`php artisan serve`) durante l'importazione.
7. Lancia `drush migrate:import --group=torrente` e controlla con `drush migrate:status --group=torrente`.

Vengono importati solo gli originali in italiano per scelta progettuale: le traduzioni (`translation_of`) non vanno duplicate nel database. Per la visualizzazione multilingue vedere il modulo torrente_translate.

I commenti e gli utenti non sono inclusi di proposito: contengono dati personali e vanno migrati solo dopo aver deciso con chi gestisce la privacy come informare gli iscritti.


## Traduzione automatica da menu (14/12/2026)
Originali in italiano; nessuna duplicazione dei nodi. Modulo `drupal/torrente_translate` predisposto per proxy commerciale GTranslate, disattivato per default. Il cambio lingua deve aprire direttamente la pagina tradotta. Prima dell'attivazione: censire provider, ruoli e DPA ove applicabile, trasferimenti, retention/cache, tracciamenti, diritti sulle opere, DNS e TLS. Tradurre esclusivamente pagine pubbliche autorizzate; escludere account, form, commenti, sessioni, bozze, API, fonti e file privati anche lato proxy (il blocco Drupal non è un firewall). Verificare assenza di chiamate preventive dal menu originale, consenso ove richiesto, ritorno italiano, persistenza lingua, accessibilità, cache e propagazione rettifiche. Non dichiarare attivo o conforme prima del collaudo. Guida: `drupal/torrente_translate/README.md`.
