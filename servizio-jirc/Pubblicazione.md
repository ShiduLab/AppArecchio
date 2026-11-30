# Pubblicazione delle stanze J IRC

Il pacchetto estende il servizio PHP esistente AppArecchio Connect. La pagina delle stanze si apre da Comunica in AppArecchio e funziona anche direttamente nel browser. Il codice della chat continua a usare il relay già esistente per messaggi e presenze.

## Installazione

1. Verificare la versione del relay sul server e conservare una copia di index.php, stanza-web.php, .htaccess e della cartella privata .apparecchio. La base usata per il pacchetto è la versione locale irc-live associata ad AppArecchio J.1.27.
2. Caricare in una copia di collaudo tramite HTTPS i quattro file PHP. Conservare il file .htaccess del server se contiene impostazioni aggiuntive, integrando la protezione della cartella .apparecchio e la gestione dell’autenticazione HTTP. La directory privata deve essere scrivibile da PHP e deve rispondere con 403 o 404 da web. Se si copia l’archivio, applicare alla copia le stesse protezioni dell’archivio originale.
3. Su una console privata generare un hash con PHP password_hash e PASSWORD_DEFAULT, usando la password scelta per l’account. Salvare nella cartella privata .apparecchio un file operator.php che restituisca un array PHP con le chiavi user e hash. Il valore di user è il nome scelto dal proprietario, il valore di hash è l’hash generato. Impostare permessi di lettura riservati al processo PHP. Il pannello richiede queste credenziali mediante autenticazione HTTP su HTTPS. Il nickname in stanza è jircOp.
4. Controllare quale indirizzo il server riporta in REMOTE_ADDR da due reti distinte. Il servizio si basa su quel valore e sul cookie del browser. Se Aruba riporta l’indirizzo del proxy per entrambe le reti, configurare a livello di hosting il ripristino del client dai soli proxy fidati prima della pubblicazione.
5. Provare il flusso qui sotto in staging. Dopo l’esito, caricare prima jirc.php e jirc-lobby.php, poi i due file aggiornati del relay. Lasciare in sede la cartella privata di produzione con le stanze esistenti. Conservare il backup per ripristinare i file del relay se il collaudo pubblico fallisce.
6. I sorgenti Android della versione J.1.28 sono nella cartella beta/J.1.28 del repository. Il pulsante Stanze J IRC apre la pagina del relay configurato per quella build.

## Verifica

1. Aprire index.php?action=jirc, creare due stanze e controllare Copia link, Condividi e Apri stanza. Condividi compare sui browser che offrono la condivisione nativa.
2. Aprire un invito da un secondo browser e scegliere un nickname. Il creatore compare con @. Verificare ingresso e uscita dalla lista online. Un browser chiuso scompare entro circa 30 secondi.
3. Da operatore usare il tasto destro o il pulsante con i tre puntini sul partecipante. Eseguire Kick e verificare che il partecipante possa rientrare. Eseguire Ban e verificare che quella connessione sia rifiutata solo nella stanza interessata.
4. Aprire index.php?action=jirc-operator. Verificare il rifiuto senza credenziali e l’accesso con le proprie. Entrare come jircOp e scegliere Who-is su un partecipante online. Il suo indirizzo appare nel messaggio di stato.
5. Controllare da Android l’apertura delle stanze nel browser predefinito.

Il Ban agisce sull’indirizzo visto dal server e sul cookie del browser. Su una rete condivisa può bloccare altri ospiti con lo stesso indirizzo. Cambiare sia rete sia profilo del browser può aggirare il blocco. Il nome e la presenza sono mostrati ai partecipanti. L’indirizzo Who-is è riservato a jircOp. Le stanze e i ban seguono la scadenza a 30 giorni del relay.

## Storico delle stanze

La regia mostra lo storico in sola lettura. Conserva il testo di chat comuni e private, le presenze e gli IP osservati, oltre alle azioni di moderazione successive all’attivazione. Le registrazioni non scadono quando la stanza si chiude o scade. Il passaggio alla nuova versione recupera le voci ancora disponibili nel vecchio archivio.

Il server richiede PDO SQLite. Per un aggiornamento caricare jirc-history.php prima di index.php e jirc-lobby.php. L’archivio e lo stato corrente sono nello stesso database privato .apparecchio/history.sqlite. Includere il database nelle copie di sicurezza riservate. Il file rooms.php della versione precedente resta disponibile come copia preesistente.
