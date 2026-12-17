# TOR-06.02 — Ruoli, permessi e workflow
Matrice proposta, non configurazione verificata.
| Ruolo | Accesso consentito | Esclusioni principali |
|---|---|---|
| Anonimo | Contenuti pubblicati | Bozze, profili e file privati |
| Lettore | Profilo proprio e contenuti autorizzati | CMS e dati altrui |
| Giornalista | Bozze proprie, media autorizzati | Pubblicazione, utenti e ruoli |
| Redattore | Revisione assegnata | Configurazione e pubblicazione non autorizzata |
| Direttore | Approvazione, pubblicazione, rettifica | Amministrazione tecnica |
| Moderatore | Commenti e segnalazioni assegnati | Fonti riservate, pubblicazione |
| Editore | Propria testata | Dati altre testate |
| IT | Configurazione e assistenza motivata | Accesso non necessario ai dati |
| Privacy | Istruttoria diritti ed evidenze | Privilegi amministrativi automatici |
Configurare /admin/people/permissions e workflow se attivo. Permessi cumulativi: provare tutte le combinazioni, evitare bypass node access, administer permissions/users e formati HTML senza filtri. Test negativi su URL, revisioni, media, Views, API, cache e transizioni. Per testate diverse verificare isolamento reale; i soli ruoli non bastano. Registro assegnazioni (riservato): ID, testata, ruolo, approvazione, data, MFA, scadenza, revoca, evidenza. Ruoli creati dallo script sono vuoti.
Fonte: https://www.drupal.org/docs/administering-a-drupal-site/security-in-drupal/secure-configuration-for-site-builders
