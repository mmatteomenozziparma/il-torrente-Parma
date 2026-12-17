# Portare tutti i contenuti in Drupal 12

Questa guida porta nel Drupal 12 di DDEV tutto quello che oggi c'è nel sito Laravel:

- 32 articoli, con sezione, hashtag, miniatura, firma, fonte, video YouTube e PDF allegato
- 3 pagine: Chi siamo, Privacy Policy, Cookie Policy
- 6 sezioni e 9 hashtag
- miniature, 2 PDF e il video di 60 secondi
- la versione facile da leggere di ogni articolo
- le traduzioni in 11 lingue (inglese, francese, tedesco, spagnolo, cinese, giapponese, arabo, rumeno, albanese, serbo cirillico e latino)

Gli indirizzi restano quelli del sito Laravel: `/articolo/...`, `/categoria/...`, `/tag/...`, `/giornale/chi-siamo`, `/privacy-policy`, `/cookie-policy`. Le traduzioni hanno davanti la lingua, per esempio `/en/articolo/...`.

Non serve Drush: lo script parla direttamente con Drupal.

## Cosa ti serve

- Il progetto Drupal 12 di DDEV in `~/torrente-with-drupal` (quello con le cartelle `.ddev` e `web`), già installato: devi poter entrare come amministratore.
- Il terminale di Ubuntu (WSL).

## I comandi, uno per volta

Copia un comando, incollalo nel terminale con il tasto destro del mouse e premi Invio. Aspetta che finisca prima di passare al successivo.

1. Entra nella cartella del progetto Drupal:

       cd ~/torrente-with-drupal

2. Accendi Drupal (se è già acceso non succede niente):

       ddev start

3. Scarica i contenuti de Il Torrente dentro il progetto, nella cartella `torrente-sorgente`:

       git clone https://github.com/mmatteomenozziparma/il-torrente-parma.git torrente-sorgente

   Se ti dice che la cartella esiste già, aggiornala invece con:

       git -C torrente-sorgente pull

4. Porta i contenuti in Drupal (ci vuole circa un minuto):

       ddev exec php torrente-sorgente/drupal/importa-contenuti.php

   Alla fine deve comparire la scritta `== Fatto`. Se compare `ERRORE`, copia tutto quello che vedi sullo schermo e mandalo.

5. Apri il sito nel browser:

       ddev launch

## Cosa fa lo script

Prepara Drupal solo dove manca qualcosa, poi importa i contenuti:

| Cosa | In Drupal |
|---|---|
| Lingue | Italiano come lingua principale (senza prefisso), più le 11 lingue delle traduzioni |
| Tipi di contenuto | **Articolo** e **Pagina** |
| Campi dell'articolo | Testo con sommario, Sezione, Hashtag, Immagine, Firma, Video, Fonte, Documento PDF, Versione facile da leggere |
| Vocabolari | **Sezioni** (category) e **Hashtag** (tags) |
| Media | Immagine, Documento, Video (le recipe di Drupal core) |
| Menu principale | Una voce per ogni sezione e Chi siamo |
| Elenco completo | Tutti gli articoli in anteprima su `/node` |
| Aspetto | Tema **Il Torrente** come tema del sito, con il selettore della lingua in testata |
| Prima pagina da portale | Notizia principale grande con quattro notizie accanto, flusso «Ultime notizie», colonna con Video, Sezioni (con il numero di articoli) e Hashtag, poi una fascia per ogni sezione (modulo `torrente_portale`) |
| Barre e blocchi | Barra «Ultim'ora» sotto il menu; nelle altre pagine «Ultime notizie» nella colonna di destra; sotto ogni articolo «Potrebbe interessarti» con notizie della stessa sezione |
| Pagina articolo | Sezione, firma e data in alto, sommario, immagine, testo, riquadri per video, PDF e fonte, versione facile da leggere apribile, hashtag |
| Data e ora | Fuso orario di Roma, date nel formato 02/12/2026 - 09:12 |

I file finiscono in `web/sites/default/files/torrente/`.

## Si può rilanciare

Sì. Ogni contenuto ha un codice fisso, quindi rilanciando lo script i contenuti vengono aggiornati e non duplicati. Attenzione: se nel frattempo hai corretto a mano in Drupal un articolo importato, il rilancio rimette il testo del repository.

Opzioni (si aggiungono in fondo al comando del passo 4):

- `--senza-traduzioni` importa solo l'italiano e non aggiunge lingue
- `--senza-tema` non tocca l'aspetto del sito (niente tema, niente prima pagina da portale)

Tema e modulo vengono copiati in `web/themes/custom/il_torrente` e `web/modules/custom/torrente_portale`. Rilanciando lo script si aggiornano da soli; se li hai modificati a mano in Drupal, lo script li lascia come sono e te lo dice.

## Se qualcosa non va

- **«Non trovo Drupal»**: non sei nella cartella giusta. Rifai il passo 1.
- **«Il sito Drupal non è ancora installato»**: apri il sito con `ddev launch` e completa l'installazione, poi rilancia il passo 4.
- **Il sito ha ancora l'aspetto di prima**: in Aspetto scegli Il Torrente come predefinito, oppure lancia `ddev exec php torrente-sorgente/drupal/importa-contenuti.php` di nuovo.
- **Vuoi tornare al tema precedente**: in Aspetto, sul tema precedente, premi «Imposta come predefinito».

## Cosa non viene importato

- Commenti e utenti: contengono dati personali (vedi `torrente-drupal-privacy/`). Oggi i commenti sono zero.
- Le immagini originali del vecchio WordPress: il sito Laravel usa al loro posto le miniature generate, che vengono importate.
- I video YouTube restano link (campo Video): per vederli incorporati nella pagina serve il tipo di media «Video remoto», da decidere a parte.
