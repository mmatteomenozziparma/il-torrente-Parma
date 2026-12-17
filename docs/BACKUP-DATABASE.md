# Backup e ripristino dei database Drupal

Vale per i due Drupal di lavoro: quello sul **Mac** (`Desktop/il-torrente-Parma/drupal-sito`, database SQLite in `dati/drupal.sqlite`) e quello in **WSL** sul PC Windows (`~/torrente-with-drupal`).

Lo script è `scripts/backup-drupal.php`. Legge il database da `web/sites/default/settings.php`, come Drupal, e funziona con SQLite, MySQL/MariaDB e PostgreSQL. Salva anche i file caricati (immagini, PDF) e la cartella privata.

## Cosa controlla ogni backup

1. Copia il database con l'API di backup di SQLite (copia coerente anche a sito acceso), oppure con `mysqldump --single-transaction` / `pg_dump`.
2. Sulla copia lancia `PRAGMA integrity_check` e confronta il numero di righe di nodi, utenti, termini, media, file e alias con l'originale (per MySQL: dump completo e tabelle presenti).
3. Comprime e verifica che il file compresso restituisca esattamente la copia.
4. Archivia i file caricati e rilegge l'archivio.
5. Scrive `SHA256SUMS`. Senza questo file il backup **non** è valido: se un controllo fallisce la cartella diventa `...-NON-VALIDO` e lo script esce con errore.
6. Tiene gli ultimi 30 backup validi (`--tieni=N` per cambiare).

## Mac

- **Automatico**: `Avvia Drupal.command` fa un backup prima di accendere Drupal e un altro quando lo spegni con **Ctrl+C**.
- **A mano**: doppio clic su `Backup database.command`.
- I backup vanno in `~/Backup/il-torrente-drupal/`, fuori dalla cartella del progetto.

## WSL (PC Windows)

Nel terminale Ubuntu, dalla cartella del repository:

```bash
php scripts/backup-drupal.php ~/torrente-with-drupal ~/backup/torrente-drupal
```

Per avere una copia anche fuori da WSL (se WSL si rompe si perde tutto il suo disco), aggiungi una seconda destinazione su Windows:

```bash
php scripts/backup-drupal.php ~/torrente-with-drupal /mnt/c/Users/<utente-windows>/Backup/torrente-drupal
```

Backup automatico ogni giorno alle 13 (funziona quando WSL è acceso):

```bash
(crontab -l 2>/dev/null; echo "0 13 * * * php $HOME/il-torrente-parma/scripts/backup-drupal.php $HOME/torrente-with-drupal $HOME/backup/torrente-drupal >> $HOME/backup/torrente-drupal.log 2>&1") | crontab -
```

Se il cron di WSL non parte, attivalo con `sudo service cron start` (oppure `systemd=true` in `/etc/wsl.conf`).

## Ripristino (SQLite)

1. Spegni Drupal.
2. Controlla il backup: `cd <cartella-backup> && shasum -a 256 -c SHA256SUMS` (in Linux: `sha256sum -c SHA256SUMS`).
3. Metti da parte il database attuale: `mv dati/drupal.sqlite dati/drupal.sqlite.prima-del-ripristino` e cancella eventuali `drupal.sqlite-wal` e `drupal.sqlite-shm`.
4. `gunzip -c <cartella-backup>/database.sqlite.gz > dati/drupal.sqlite`
5. Se servono anche i file: `tar -xzf <cartella-backup>/file.tar.gz -C /tmp/ripristino` e copia `files/` in `web/sites/default/` e `privato/` accanto a `web/`.
6. Riaccendi Drupal e svuota la cache (`vendor/bin/drush cr`).

MySQL: `gunzip -c database.sql.gz | mysql -u <utente> -p <database>`. PostgreSQL: `pg_restore -c -d <database> database.pgdump`.

## Prova di ripristino

Una volta al mese ripristina l'ultimo backup in una copia del sito (non sopra quello vero) e apri la home: un backup mai provato non è un backup.

## Copia fuori dal computer

I backup restano sullo stesso disco del sito. Copia ogni tanto `~/Backup/il-torrente-drupal` su un disco esterno o su un cloud privato. Il database contiene dati personali (utenti, email): non metterlo in cartelle condivise o nel repository.
