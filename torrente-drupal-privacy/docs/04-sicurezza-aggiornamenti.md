# TOR-06.04 — Sicurezza e aggiornamenti
Baseline da verificare: core supportato, HTTPS, trusted_host_patterns, webroot separata, segreti fuori Git, privilegi minimi, errori dettagliati disattivati in produzione, niente servizi DB o debug esposti. Controllare /admin/reports/status.
File privati fuori webroot e accesso applicativo verificato: test anonimo e ruoli non autorizzati via URL, API, derivati, cache e backup. Limitare upload e formati HTML. Non mettere fonti o liberatorie nello storage pubblico.
Aggiornamenti: controllare avvisi Drupal e composer audit; backup, ramo dedicato, aggiornamento in staging secondo versione, verificare lockfile, aggiornamenti DB e cache, test, approvazione release. Rollback coordinato codice/DB/config. Nessuna esecuzione attestata.
Registro riservato: ID, componente, versione, gravità, data, responsabile, azione, retest. Log senza password, token o corpi form; incidenti al titolare, valutazione artt. 33–34 GDPR.
Fonti: https://www.drupal.org/docs/updating-drupal ; https://www.drupal.org/docs/getting-started/installing-drupal/trusted-host-settings
