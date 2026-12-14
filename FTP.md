# Il Torrente su una sandbox FTP (FileZilla)

Questa guida serve a mettere online Il Torrente su un hosting PHP condiviso
dove hai solo l'accesso FTP: niente terminale sul server e niente Docker.
Il pacchetto `il-torrente-parma-ftp.zip` contiene già tutto quello che serve:
- il codice;
- le librerie PHP (`vendor/`);
- il database SQLite con articoli, pagine, miniature, PDF e video;
- un file `.env` di produzione con una chiave nuova.

## Cosa serve sull'hosting

- **PHP 8.3 o più recente**, con queste estensioni (quasi sempre già attive):
  - `pdo_sqlite`, `mbstring`, `openssl` e `intl`;
  - `fileinfo`, `tokenizer`, `ctype`, `dom` e `xml`.
- **Apache con `mod_rewrite`**, cioè la maggior parte degli hosting condivisi.
  Su un hosting nginx serve per forza il metodo A descritto più sotto.
- Un dominio o sottodominio per la sandbox, meglio se in **https**.

## 1. Prepara la cartella sul Mac

1. Sulla Scrivania crea la cartella **il torrente parma**.
2. Fai doppio clic su `il-torrente-parma-ftp.zip` e sposta la cartella
   `il-torrente-parma` che esce dallo zip dentro **il torrente parma**.
   Il risultato è `~/Desktop/il torrente parma/il-torrente-parma/`.
3. Apri VS Code, scegli **File › Apri cartella…** e seleziona
   `il torrente parma/il-torrente-parma`.
4. I file che iniziano con il punto (`.env`, `.htaccess`) nel Finder non si
   vedono, ma in VS Code sì. Nel Finder li mostri con `Cmd + Maiusc + .`.

### Se vuoi anche il codice sorgente da GitHub (facoltativo)

Questo passaggio serve solo per lavorare sul codice, non per pubblicare il
sito. Nel Terminale del Mac:

```bash
cd ~/Desktop/"il torrente parma"
git clone https://github.com/mmatteomenozziparma/il-torrente-Parma.git sorgente
code sorgente
```

Per rigenerare lo zip dal sorgente servono PHP 8.3 e Composer
(`brew install php composer`). Poi lancia
`scripts/build-ftp.sh https://indirizzo-della-sandbox`.

## 2. Imposta l'indirizzo della sandbox

Apri `.env` in VS Code e cambia solo queste righe:

```dotenv
APP_URL=https://indirizzo-della-sandbox.it   # l'indirizzo vero, senza / finale
SESSION_SECURE_COOKIE=true                   # false solo se la sandbox è in http
```

Non toccare `APP_KEY`, perché serve a cifrare sessioni e cookie. Non
condividere mai il file `.env`.

## 3. Carica con FileZilla

In FileZilla apri **File › Gestore siti › Nuovo sito** e inserisci i dati che
ti ha dato l'hosting:
- host;
- utente e password;
- protocollo **SFTP** se disponibile, altrimenti *FTP con TLS esplicito*.

Il pannello di sinistra è il Mac, quello di destra il server. Scegli uno dei
due metodi.

### Metodo A, consigliato: document root su `public/`

Usalo se il pannello dell'hosting ti permette di scegliere la cartella del
dominio (la "document root").

1. A destra crea una cartella `il-torrente-parma` **fuori** da `public_html`
   o `www`, per esempio accanto a loro.
2. Trascina dentro **tutto il contenuto** di `il-torrente-parma` dal Mac.
3. Nel pannello dell'hosting imposta la document root del dominio su
   `.../il-torrente-parma/public`.

In questo modo codice, `.env` e database non sono mai raggiungibili dal
browser.

### Metodo B: tutto dentro `public_html`

Usalo se la document root non si può cambiare.

1. Apri `public_html` (o `www`, `htdocs`) a destra.
2. Trascina dentro **il contenuto** di `il-torrente-parma`, non la cartella
   stessa. Devono arrivare anche `.htaccess` e `.env`: in FileZilla attiva
   **Server › Forza la visualizzazione dei file nascosti**.

Il file `.htaccess` nella cartella principale manda ogni richiesta dentro
`public/` e blocca `.env`, il database e i file di sistema.

Il caricamento richiede qualche minuto, perché `vendor/` contiene migliaia di
piccoli file. Se FileZilla segnala errori, riprova solo i trasferimenti falliti
dalla scheda **Trasferimenti non riusciti**.

## 4. Permessi delle cartelle

In FileZilla fai clic destro sulla cartella e scegli **Permessi file…**. Metti
**775** (con "Applica alle sottocartelle") su:

- `storage/`
- `bootstrap/cache/`
- `database/`, insieme al file `database/database.sqlite` con **664**
- `public/files/`, dove finiscono i file caricati dal pannello admin

Se l'hosting esegue PHP con il tuo stesso utente, cosa frequente, spesso basta
755/644. Se vedi un errore 500, prova prima con questi permessi.

## 5. Controlli

Apri l'indirizzo della sandbox e verifica che:

- `/` mostri la pagina "I giornali del gruppo";
- `/giornale` mostri la home del giornale con le miniature;
- `/articolo/il-bianco-e-il-nero` mostri un articolo con il PDF scaricabile;
- `/.env` e `/database/database.sqlite` diano **403 o 404**, mai il contenuto;
- `/admin` apra l'accesso della redazione.

## 6. Primo accesso alla redazione

Email e password dell'amministratore sono nel file
`CREDENZIALI-ADMIN.txt`, consegnato **a parte** e non dentro lo zip.

1. Vai su `/admin` e accedi.
2. Attiva la verifica in due passaggi con un'app (Google Authenticator, Authy,
   1Password…). Salva i codici di recupero.
3. Dal profilo cambia la password e, se vuoi, l'email.

## Traduzione automatica nelle lingue del menu

Quando un lettore sceglie una lingua dal menu, il sito traduce subito
l'interfaccia (menu, pulsanti, messaggi) e mostra gli articoli in quella lingua.

**Già tradotto nello zip.** I 32 articoli, la pagina Chi siamo e le descrizioni
delle categorie sono già tradotti in inglese, francese, tedesco, spagnolo,
cinese, giapponese, arabo, rumeno, albanese e serbo (in alfabeto cirillico e in
alfabeto latino). Funziona in qualsiasi browser, anche sui telefoni,
senza chiavi né configurazione. In cima a ogni articolo tradotto compare
l'avviso "Traduzione automatica dall'italiano. Il testo originale fa fede".
Privacy e Cookie policy restano in italiano, perché sono testi legali.

**Versione facile da leggere.** Sotto il titolo di ogni articolo con un testo
vero ci sono due pulsanti: **Versione completa** e **📖 Facile da leggere**. La
versione facile usa frasi brevi, parole comuni e caratteri più grandi. Nello zip
c'è per 21 articoli, in tutte le 12 lingue. Gli 11 articoli di esempio non
l'hanno, quindi il pulsante non compare. In redazione la trovi nel campo
"Versione facile da leggere" sotto il testo dell'articolo: se lo lasci vuoto,
il pulsante non viene mostrato.

Se in redazione modifichi un articolo in italiano, la vecchia traduzione non
viene più mostrata: chi legge in un'altra lingua vede il testo aggiornato,
tradotto come descritto qui sotto.

Per gli articoli che scriverete da ora in poi ci sono due livelli, e il primo
funziona appena carichi lo zip.

**1. Senza configurare niente: il traduttore del browser.**
- I testi ancora in italiano vengono tradotti dal vivo dal traduttore
  integrato nel browser del lettore (Chrome ed Edge recenti, su computer).
- Tutto avviene sul dispositivo del lettore: nessun servizio esterno, nessuna
  chiave, nessun dato inviato a terzi.
- La prima volta per una lingua il browser scarica il suo modello, quindi il
  lettore preme **Traduci ora**. Dalla volta successiva la traduzione parte da
  sola.
- Con Safari, Firefox e sui telefoni un avviso invita a usare la funzione
  "Traduci" del browser.

**2. Facoltativo, con una chiave DeepL API Free (gratuita).**
- Le traduzioni vengono fatte sul server, valgono per tutti i browser, sono
  di qualità migliore e restano salvate.
- Registrati su https://www.deepl.com/pro-api, scegli **DeepL API Free** e
  copia la chiave (finisce con `:fx`).
- Nel `.env` scrivi `DEEPL_API_KEY=la-tua-chiave` e ricarica il file via FTP.

Da quel momento:
- ogni articolo salvato in redazione viene tradotto in tutte le lingue
  (anche la versione facile, se c'è); albanese e serbo non sono offerti da
  DeepL, quindi per i nuovi articoli in queste due lingue resta il traduttore
  del browser;
- i contenuti mancanti si traducono alla prima visita;
- il pulsante **Traduci i contenuti mancanti** in redazione traduce tutto
  l'archivio.

Il piano gratuito copre 500.000 caratteri al mese. Gli articoli di oggi sono
già tradotti nello zip, quindi la chiave serve solo per quelli nuovi. Nomi come Lavagetto, Street Tutor e
Oltretorrente non vengono tradotti.

## Accesso dei lettori per commentare

Nel pacchetto l'accesso con **email e password** è già attivo. I pulsanti
Google, GitHub, Apple, Microsoft e Disqus compaiono da soli appena inserisci
nel `.env` le chiavi del servizio e ricarichi il file via FTP.

Per ogni servizio crea un'"app" nella sua console per sviluppatori e indica
come indirizzo di ritorno (redirect o callback URL)
`https://indirizzo-della-sandbox.it/auth/<servizio>/callback`.

| Servizio | Dove si crea l'app | Righe del `.env` |
|---|---|---|
| Google | Google Cloud Console › API e servizi › Credenziali › ID client OAuth (applicazione web) | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` |
| GitHub | GitHub › Settings › Developer settings › OAuth Apps | `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET` |
| Microsoft | portale Azure › Microsoft Entra ID › Registrazioni app (account di qualsiasi organizzazione e account personali), poi Certificati e segreti | `MICROSOFT_CLIENT_ID`, `MICROSOFT_CLIENT_SECRET` |
| Disqus | disqus.com/api/applications › Register new application (permessi "Read" ed "Email") | `DISQUS_CLIENT_ID` (API Key), `DISQUS_CLIENT_SECRET` (API Secret) |
| Apple | developer.apple.com (account a pagamento) › Identifiers › Services ID con "Sign in with Apple", e una chiave in Keys | `APPLE_CLIENT_ID` (Services ID), `APPLE_TEAM_ID`, `APPLE_KEY_ID` |

**Apple: passaggi in più.**
1. Scarica la chiave `AuthKey_XXXX.p8`.
2. Caricala via FTP in `storage/app/private/apple-authkey.p8`, dove dal browser
   non è raggiungibile. Il `.env` punta già lì.
3. Apple accetta solo siti in **https** e vuole il dominio registrato nel
   Services ID.

**Email.** Senza posta configurata (`MAIL_MAILER=log`), le email di conferma
e di recupero password non partono ma finiscono in `storage/logs/`. Per questo
nel pacchetto la conferma dell'indirizzo è disattivata
(`TORRENTE_REQUIRE_VERIFIED_EMAIL=false`), mentre il primo commento di ogni
lettore resta comunque in moderazione. Quando hai i dati SMTP dell'hosting:
1. Compila `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`,
   `MAIL_PASSWORD` e `MAIL_FROM_ADDRESS`.
2. Metti `TORRENTE_REQUIRE_VERIFIED_EMAIL=true`.

Il campo "Disqus" qui è un **accesso con l'account Disqus**. I commenti restano
sul sito: non usiamo il widget dei commenti di Disqus, che caricherebbe
tracciamento di terze parti.

## Aggiornare il sito più avanti

- **Solo i testi:** si fa dal pannello `/admin`, senza FTP.
- **Codice nuovo:**
  1. Rigenera lo zip.
  2. Carica tutto **tranne** `.env`, `database/database.sqlite`,
     `public/files/` e `storage/`, così tieni contenuti, utenti e file
     caricati.
  3. Se l'aggiornamento cambia la struttura del database, lo diremo
     esplicitamente nelle note di rilascio.
- **Backup:** scarica ogni tanto via FileZilla `database/database.sqlite` e
  `public/files/`.

## Problemi frequenti

| Sintomo | Causa probabile | Cosa fare |
|---|---|---|
| Errore 500 su tutte le pagine | permessi o versione PHP | controlla il punto 4 e che PHP sia 8.3 o più recente (pannello hosting) |
| "could not find driver" | manca `pdo_sqlite` | attivala nel pannello PHP dell'hosting |
| Login che non resta attivo | `SESSION_SECURE_COOKIE=true` su un sito in http | metti `false` oppure attiva https |
| Pagine senza stile, link a `/public/...` | `APP_URL` sbagliato | correggi `APP_URL` nel `.env` e ricaricalo |
| Si vede l'elenco dei file o il codice | `.htaccess` non caricato o `mod_rewrite` assente | carica `.htaccess` (file nascosti attivi) oppure usa il metodo A |

Per vedere l'errore preciso, scarica via FTP l'ultimo file in `storage/logs/`.
