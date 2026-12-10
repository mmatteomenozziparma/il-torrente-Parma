# Portare Il Torrente su Drupal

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

## Passi

1. Su Drupal 10.3+ o 11 installa i moduli contrib `migrate_plus`, `migrate_tools` e `migrate_file` (`composer require drupal/migrate_plus drupal/migrate_tools drupal/migrate_file`).
2. Crea i campi sul tipo **article**: `field_category` e `field_tags` (riferimento a termini), `field_image` (riferimento a media image), `field_document` (riferimento a media document), `field_video` e `field_source` (link), `field_byline` (testo semplice).
3. Copia `drupal/torrente_migrate` in `web/modules/custom/` e abilitalo (`drush en torrente_migrate`).
4. Copia i file esportati in `private://torrente/` (oppure cambia `urls` e `data_fetcher_plugin: http` nel gruppo per leggere l'API live).
5. Lancia `drush migrate:import --group=torrente` e controlla con `drush migrate:status --group=torrente`.

I commenti e gli utenti non sono inclusi di proposito: contengono dati personali e vanno migrati solo dopo aver deciso con chi gestisce la privacy come informare gli iscritti.
