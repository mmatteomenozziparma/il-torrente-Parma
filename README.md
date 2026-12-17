# Il Torrente

Il giornale online de **Il Torrente** (notizie da Parma, Reggio Emilia e provincia), ricostruito in **PHP 8.6 / Laravel 13** a partire dal prototipo su WordPress.com (`prova3055.wordpress.com`).

## Cosa c'è

- **Landing "I nostri giornali"** (`/`) con la scheda de Il Torrente, le testate in arrivo e il video "Il Torrente in 60 secondi".
- **Home del giornale** (`/giornale`): apertura con articolo principale, ultime notizie, Ultim'ora, ricerca, hashtag, sezioni Street Tutor, Sicurezza, Eventi, Territorio, Lavoro e Web TV.
- **32 articoli** importati dal sito WordPress, con miniature, sezioni, hashtag, fonti e video YouTube. I due articoli di Francesco Lavagetto (*Il Bianco e il Nero*, *I sindaci dell'ignoto*) hanno anche il **PDF scaricabile**.
- **Pagine** Chi siamo – Redazione, Privacy Policy e Cookie Policy (le ultime due adattate alla nuova piattaforma: vanno riviste prima della pubblicazione).
- **Footer** con contatti, privacy, sezioni del giornale e **menu lingue a tendina** (8 lingue dell'interfaccia, arabo da destra a sinistra), che funziona anche senza JavaScript.
- **Commenti** per i lettori con **accesso tramite Google o GitHub** (nessuna password da custodire), moderazione del primo commento, anti-spam e limiti di frequenza.
- **Pannello della redazione** su `/admin` (Filament) per articoli, pagine, sezioni/hashtag, immagini e PDF, commenti e utenti, con **verifica in due passaggi obbligatoria**.
- **Video YouTube "a due clic"**: il player viene caricato da `youtube-nocookie.com` solo quando il lettore preme play.
- **RSS** (`/feed`), **sitemap** (`/sitemap.xml`), dati strutturati `NewsArticle` e **redirect 301** dai vecchi indirizzi WordPress.

## Pronto per Drupal

Il modello dati ricalca quello di Drupal: nodi `article`/`page`, vocabolari `category`/`tags`, entità media, UUID stabili su ogni entità, `langcode` e traduzioni, corpo in formato `basic_html`. Il sito espone le stesse risorse del modulo JSON:API di Drupal su `/jsonapi/...`, e `php artisan torrente:export-drupal` produce i file per il modulo di migrazione incluso in [`drupal/`](drupal/README.md).

## Avvio in locale

Requisiti: PHP 8.6+ con le estensioni `intl`, `pdo_sqlite`, `zip`, `gd`, e Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed          # crea il database e importa i contenuti
php artisan storage:link
php artisan filament:assets
php artisan torrente:create-admin tu@esempio.it   # chiede la password
php artisan serve
```

Il sito è su http://localhost:8000 e il pannello su http://localhost:8000/admin.

## Comandi utili

| Comando | A cosa serve |
|---|---|
| `php artisan torrente:create-admin EMAIL [--role=editor]` | Crea un utente della redazione (password robusta obbligatoria) |
| `php artisan torrente:fetch-media` | Scarica in locale le miniature ancora ospitate su WordPress |
| `php artisan torrente:import-wordpress` | Riallinea gli articoli dal sito WordPress.com (serve `WORDPRESS_TOKEN` finché il sito è privato) |
| `php artisan torrente:export-drupal` | Esporta tutto in JSON per la migrazione a Drupal |
| `php artisan test` | Esegue i test |

## Struttura

- `app/Models` – `Node`, `Term`, `Media`, `Comment`, `User`
- `app/Http/Controllers` – sito pubblico, commenti, login social, JSON:API
- `app/Filament` – pannello della redazione
- `app/Support/HtmlSanitizer.php` – filtro HTML applicato a ogni salvataggio
- `database/content` – contenuti esportati da WordPress (JSON + HTML)
- `resources/views`, `public/css/torrente.css`, `public/js/torrente.js` – grafica (nessun build front-end necessario)
- `drupal/` – modulo di migrazione per Drupal 10.3/11

Deploy e sicurezza: vedi [DEPLOY.md](DEPLOY.md) e [SECURITY.md](SECURITY.md). Backup dei database Drupal: [docs/BACKUP-DATABASE.md](docs/BACKUP-DATABASE.md). Regole su `main` e controlli che bloccano il merge: [docs/REGOLE-REPOSITORY.md](docs/REGOLE-REPOSITORY.md).

**Hosting solo FTP (FileZilla, senza terminale):** `scripts/build-ftp.sh https://indirizzo-sandbox` crea uno zip pronto con vendor, database SQLite popolato e `.env` di produzione; la guida passo passo è in [FTP.md](FTP.md).
