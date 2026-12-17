# TOR-06.05 — Backup e ambienti
Separare DDEV/Docker/WSL2 o macOS, staging e produzione; usare dati sintetici. Non esporre tunnel o strumenti locali; segreti separati. Versionare codice, composer.lock e config verificata, non dump, credenziali, file utenti o fonti.
Backup completo: DB, file pubblici e privati, config, codice e lock; segreti protetti separatamente. Cifratura e copia separata. Frequenza giornaliera e rotazione 30 giorni sono proposte da approvare, non tempi obbligatori. RPO/RTO da definire. Lo script esporta solo DB e verifica gzip, non effettua restore.
Ripristino esclusivamente in ambiente isolato; verificare integrità, account, ruoli, file, consenso e workflow. Riapplicare cancellazioni successive allo snapshot. Registrare esito e tempi osservati. Retention per account, revisioni, log, form, file orfani, cache, ricerca, backup e fornitori; tutela archivio editoriale, eccezioni motivate.
Registro riservato: ID, data, ambiente, componenti, cifratura, scadenza, esito backup/restore, RPO/RTO, responsabile.
Fonte: https://docs.ddev.com/en/stable/users/usage/database-management/
