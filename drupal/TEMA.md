# Il Torrente su Drupal 11

Il tema usa il menu principale, i blocchi e la vista frontpage di Drupal. Non importa articoli, non cambia la pagina iniziale e non modifica il tema amministrativo. Il layout riprende la grafica Laravel senza caricare i suoi script. Video, commenti e documenti seguono i formati di visualizzazione configurati nel CMS.

## Installazione con Ubuntu WSL e DDEV

Apri la cartella Drupal con .ddev/config.yaml e web/core. Verifica che Drush sia disponibile. Se hai scaricato il ramo nella cartella home di Ubuntu, esegui:

    bash ~/il-torrente-Parma/drupal/installa-tema.sh

Puoi anche scaricare lo ZIP del ramo, estrarlo e passare a bash il percorso effettivo di drupal/installa-tema.sh. Conserva la cartella il_torrente accanto allo script. Il programma mostra il comando di ripristino e si ferma se trova una copia diversa. Non serve ripetere la migrazione.

## Installazione manuale

Copia la cartella il_torrente in web/themes/custom/ del progetto Drupal. Svuota le cache in Configurazione → Sviluppo → Prestazioni e in Aspetto scegli Il Torrente come tema predefinito. In Struttura → Layout dei blocchi verifica contenuto principale, titolo, messaggi, schede e menu. Per tornare indietro seleziona il tema precedente in Aspetto.

## Controllo

1. Esegui ddev drush config:get system.theme e controlla che default sia il_torrente. Visita la home pubblica e un articolo. La testata blu scuro con la T gialla deve comparire anche su mobile.
2. Se manca la testata, verifica il progetto con ddev describe e apri il suo URL. Se la testata appare senza colori, apri F12 → Rete → CSS e ricarica. Controlla che il foglio singolo o aggregato risponda 200 o 304 e sia CSS. Con aggregazione attiva il nome del file può cambiare. Esegui ddev drush cr dopo le modifiche.
3. Per la griglia usa la vista frontpage di Drupal con elenco non formattato e contenuti in modalità Anteprima (teaser). Verifica la pagina iniziale in Configurazione → Sistema → Impostazioni di base del sito. La vista standard /node mostra i contenuti pubblicati promossi in prima pagina. Una pagina vuota può dipendere dai filtri della vista.
4. Se mancano immagini o campi, verifica Struttura → Tipi di contenuto → Articolo → Gestisci visualizzazione sia in Anteprima sia nella modalità completa. Abilita il campo immagine con il formatter per Media e verifica che le immagini siano accessibili ai visitatori. Aggiungi le sezioni in Struttura → Menu → Navigazione principale.

## Piè di pagina

Il footer riprende quello del sito WordPress: Contatti, Privacy e cookie, Lingua e sezioni del giornale, copyright. Le sezioni sono i termini del vocabolario `category`, in ordine di peso. Il menu delle lingue compare solo se il sito ha più di una lingua attiva e il rilevamento della lingua da URL. I link Privacy Policy, Cookie Policy e Chi siamo usano gli alias /privacy-policy, /cookie-policy e /giornale/chi-siamo. I blocchi messi nella regione "Piè di pagina" appaiono sotto le colonne.
