# Il Torrente – Kit operativo privacy Drupal

**14 dicembre 2026 – ambiente locale DDEV, Drupal 10/11 da verificare.**

Il kit non è una certificazione e non è stato eseguito sull'installazione di Il Torrente. PHP e Bash sono stati verificati sintatticamente; il bootstrap, i moduli e i comportamenti effettivi richiedono test sul sito. Non usarlo in produzione. Non pubblica bozze, non modifica account, non installa moduli né cambia permessi esistenti.

## Avvio

Estrarre la cartella `torrente-drupal-privacy` nella radice del progetto Drupal (dove si trova `.ddev/config.yaml`). Se si usa Windows, aprire il terminale Ubuntu/WSL nella stessa cartella. Occorrono DDEV già avviato e Drush installato nel progetto (`vendor/bin/drush`).

```bash
bash torrente-drupal-privacy/run.sh audit
```

La modalità audit rileva versione, moduli abilitati, ruoli/permessi, stato dei file privati, presenza di CMP, API e moderazione, pagine esistenti. Composer audit controlla le dipendenze; un errore o un risultato negativo non equivale a verifica positiva. I risultati restano in `~/torrente-privacy-evidenze/` fuori dalla repository. Non includono contenuti, credenziali o valori dei cookie intenzionalmente. Rivedere i report prima di condividerli.

## Preparazione locale (opzionale)

```bash
bash torrente-drupal-privacy/run.sh prepare
```

Digitare `LOCALE` solo dopo aver verificato il progetto. Crea un dump DB locale prima di modificare. Tenta di creare le tre pagine mancanti come NON pubblicate (se il tipo `page`, il formato `plain_text` e il workflow lo consentono), i relativi link footer DISABILITATI se il menu esiste, cinque ruoli vuoti senza privilegi. Non modifica pagine già trovate per titolo o alias; i link e i ruoli esistenti non vengono sovrascritti. Se una pagina ha un titolo o un alias diverso, verificarlo prima dell'esecuzione per evitare duplicati. In presenza di moderazione specifica sul tipo `page`, si arresta per evitare transizioni non controllate. I ruoli vuoti non sono operativi: attribuire permessi solo dopo il collaudo del workflow. Non utilizzare l'account anonimo per lavorare sulle bozze; un amministratore autorizzato deve assegnare il responsabile editoriale.

## Backup DB locale (opzionale)

```bash
bash torrente-drupal-privacy/run.sh backup
```

Crea un dump compresso, ne verifica l'integrità gzip, non effettua restore. Conservare su dispositivo protetto/cifrato. Non caricare dump in chat, Drive o GitHub senza autorizzazione. Il dump non contiene una copia dei file e del codice: completare con file pubblici e privati, codice/config, chiavi protette separatamente. Ripristinare SOLO in ambiente isolato e distinto, con dati fittizi o autorizzati; verificare integrità, ruoli, file, workflow, RPO/RTO e cancellazioni da riapplicare. Non sostituire il DB di lavoro per una prova.

## Checklist di collaudo da completare

| Controllo | Evidenza | Esito iniziale |
|---|---|---|
| Versione Drupal e moduli | audit.json | Non eseguito |
| Vulnerabilità dipendenze | composer-audit.json e stato | Non eseguito |
| Ruoli e accessi | prove con account fittizi; bozze, revisioni, media, API, cache | Non eseguito |
| Privacy e cookie | verifica titolare, finalità, servizi, conservazione; approvazione | Da validare |
| Footer | verifica link dopo pubblicazione approvata, da anonimo e mobile | Non eseguito |
| CMP | inventario servizi, modalità opt-in, rifiuto, revoca | Non eseguito |
| File | prova negata via URL diretto/API per utenti non autorizzati | Non eseguito |
| Backup | dump, file e configurazione, storage protetto | Non eseguito |
| Ripristino | ambiente isolato, verifica funzionale e tempi | Non eseguito |

Per la CMP verificare prima se è già presente un modulo come Klaro. Non installarne un secondo automaticamente. Controllare compatibilità, avvisi sicurezza e documentazione; configurare i servizi effettivi, non categorie fittizie. Il consenso deve essere preventivo quando richiesto: controllare rete/storage su sessione pulita, rifiuto, scelta granulare, revoca, ricarica e navigazione, mobile, cache e video. Il semplice click su play non dimostra sempre consenso valido. Non pubblicare informazioni incomplete. Per i ruoli seguire TOR-06.02, per i test TOR-06.07, per le pagine TOR-06.09.

Riferimenti: https://www.drupal.org/project/klaro ; https://www.drupal.org/docs/8/core/modules/file/overview ; https://docs.ddev.com/en/stable/users/usage/database-management/ ; https://api.drupal.org/api/drupal/core%21modules%21node%21node.permissions.yml/11.x .

## Nota sul repository

La radice di questa repository contiene il progetto Laravel sorgente e i componenti per la migrazione Drupal. Copiare esclusivamente questa cartella nel progetto Drupal DDEV effettivo, non l'intera repository Laravel. La documentazione tecnica replicabile è nella sottocartella docs. I master aziendali, le approvazioni e le evidenze rimangono nel Drive ad accesso riservato. Non pubblicare dati aziendali riservati in questa repository pubblica.


## Traduzione automatica da menu (14/12/2026)
Originali in italiano; nessuna duplicazione dei nodi. Modulo `drupal/torrente_translate` predisposto per proxy commerciale GTranslate, disattivato per default. Il cambio lingua deve aprire direttamente la pagina tradotta. Prima dell'attivazione: censire provider, ruoli e DPA ove applicabile, trasferimenti, retention/cache, tracciamenti, diritti sulle opere, DNS e TLS. Tradurre esclusivamente pagine pubbliche autorizzate; escludere account, form, commenti, sessioni, bozze, API, fonti e file privati anche lato proxy (il blocco Drupal non è un firewall). Verificare assenza di chiamate preventive dal menu originale, consenso ove richiesto, ritorno italiano, persistenza lingua, accessibilità, cache e propagazione rettifiche. Non dichiarare attivo o conforme prima del collaudo. Guida: `drupal/torrente_translate/README.md`.
