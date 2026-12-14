# TOR-06.01 — Audit e inventario Drupal
Bozza tecnica replicabile. Nessun controllo reale attestato.
## Rilevazione
Dalla radice del progetto Drupal locale: `ddev describe`, `ddev drush status`, `ddev drush pm:list --status=enabled`, `ddev composer show "drupal/*"`, `ddev composer audit`. Usare lo script audit; conservare gli esiti fuori Git. Non condividere output con segreti.
| Istanza | Versione core/PHP/DB | Ambiente | Commit | Hosting e paese | Referente | Data |
|---|---|---|---|---|---|---|
| da rilevare | | | | | | |
| Modulo/tema/libreria | Versione | Attivo | Finalità/dati | Destinatari/ruolo | Retention | Evidenza/azione |
|---|---|---|---|---|---|---|
| da rilevare | | | | | | |
Censire account, contenuti, revisioni, media, form, commenti, log, ricerca, cookie, player, newsletter, API, IA e podcast. Collegare ROPA e fornitori riservati. Bloccare il rilascio finché i rischi critici non sono risolti.
Fonte: https://www.drupal.org/docs/administering-a-drupal-site/checklist-for-launching-a-site
