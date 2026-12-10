# Sicurezza

## Segnalare una vulnerabilità

Scrivi a **info@consorziomrwolf.com** con oggetto «Sicurezza – Il Torrente». Non aprire issue pubbliche per problemi di sicurezza. Rispondiamo entro 5 giorni lavorativi.

## Misure adottate

- **Segreti fuori dal codice**: solo variabili d'ambiente; `.env` è escluso da git e da Docker; la CI cerca segreti committati per errore (gitleaks).
- **Dipendenze**: `composer audit` in CI e a ogni deploy, aggiornamenti settimanali con Dependabot.
- **Header HTTP**: Content-Security-Policy stretta sul sito pubblico (nessuno script inline o esterno), HSTS in produzione, `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`.
- **Contenuti**: il corpo di articoli e pagine passa da un filtro HTML con lista bianca (come il formato *Basic HTML* di Drupal) a ogni salvataggio; i commenti sono testo semplice ed escapati.
- **Accessi**: lettori solo tramite OAuth (Google/GitHub), senza password locali; redazione con password robuste e **2FA obbligatoria** su `/admin`; ruoli non assegnabili in massa; un utente non può cambiare il proprio ruolo.
- **Abusi**: limiti di frequenza su commenti, ricerca, login social e API; campo trappola anti-bot; moderazione del primo commento.
- **Sessioni**: cookie cifrati, `HttpOnly`, `SameSite=Lax`, `Secure` in produzione, rigenerati al login; protezione CSRF su tutti i moduli.
- **Privacy**: nessun cookie di terze parti finché il lettore non avvia un video; YouTube in modalità `youtube-nocookie`.
- **Upload**: solo JPEG/PNG/WebP, PDF e MP4, con dimensione massima e nome file generato dal server.
