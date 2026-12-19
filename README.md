# AppArecchio Tattico

## Versioni e manuale

**AppArecchio J.6.1 · Collaudo del 19 dicembre 2026** · [Scarica APK di collaudo](https://www.shidulab.org/SofficiWare-ShiduLab/AppArecchio-J.6.1-collaudo.apk) · [Sorgenti e compilazione](release/J.6.1) · [Novità nella scheda](https://www.shidulab.org/SofficiWare-ShiduLab/AppArecchio-Tattico.html#j61-collaudo) · [Manuale aggiornato](https://www.shidulab.org/SofficiWare-ShiduLab/Manuale-AppArecchio.html#j61-trascrizione).

La trascrizione in tempo reale ha priorità sulla traduzione: il testo originale è mostrato progressivamente anche offline. ASC precarica il modello, elabora segmenti adattivi e mostra i risultati parziali. Il rilevamento automatico applica il contesto audio ridotto anche alla prima identificazione della lingua. La traduzione viene accodata e avviata quando il riconoscimento è libero; se già avviata può ancora utilizzare risorse di sistema.

**Test software su Samsung SM-A155F, Android 15, con audio PCM sintetico:** primo testo italiano J.6 5,31 s, J.6.1 2,14 s (circa −60%); modalità automatica J.6.1: italiano 2,70 s e arabo 4,12 s. Non sono misure di latenza microfono-cuffie né garanzie per qualsiasi voce o lingua. Rimangono da verificare accuratezza nel parlato reale e completamento della traduzione differita. Preferire cuffie cablate per minimizzare il ritardo d'ascolto.

La J.6 resta stabile; la J.6.1 è una variante Android di collaudo con identificativo separato.

**Ultima Versione Stabile · AppArecchio J.6** · [Scarica l’APK](https://www.shidulab.org/SofficiWare-ShiduLab/AppArecchio-J.6-Trascrizione.apk) · [Sorgenti e compilazione](release/J.6) · [Manuale](https://www.shidulab.org/SofficiWare-ShiduLab/Manuale-AppArecchio.html#traduzione)

[Archivio della prima J.6](https://www.shidulab.org/SofficiWare-ShiduLab/AppArecchio-J.6.apk)

**Apparecchio J.1RC.om.asc** · Trascrizione offline inclusa per arabo, spagnolo e cinese mandarino · [APK firmato](https://www.shidulab.org/SofficiWare-ShiduLab/Apparecchio-J.1RC.om.asc.apk) · [Sorgenti e compilazione](release/J.1RC.om.asc)

**J.1RC.om · Versione ufficiale** · [APK firmato](downloads/AppArecchio-J.1RC.om.apk) · [Sorgenti e compilazione](release/J.1RC.om) · [Pagina ShiduLab](https://www.shidulab.org/SofficiWare-ShiduLab/AppArecchio-Tattico.html)

BustaBanda aggiunge Bassi, Medi e Alti sotto il titolo e agisce prima dell’equalizzatore a dieci bande. Reset azzera i tre fader. L’app usa il favicon del Botolo come icona Android.

**J.1.RC** · [Scarica l’APK](https://github.com/ShiduLab/AppArecchio/raw/J.1.RC/downloads/AppArecchio-J.1.RC.apk) · [Versione su GitHub](https://github.com/ShiduLab/AppArecchio/tree/J.1.RC) · [Sorgenti e compilazione](release/J.1.RC) · [Schermata interattiva](https://www.shidulab.org/SofficiWare-ShiduLab/Manuale-AppArecchio.html#mappa)

**J.1.12 · Versione precedente** · [Scarica l’APK](downloads/AppArecchio-J.1.12.apk) · [Pagina di AppArecchio su ShiduLab](https://www.shidulab.org/SofficiWare-ShiduLab/AppArecchio-Tattico.html)

### Novità della J.1.RC

In **Comunica**, **Stanze J IRC** apre la creazione e l’accesso nel browser. Il creatore può usare Kick e Ban dal menu sul partecipante. Il pannello J IRC Operator richiede credenziali configurate sul server. [Sorgenti del servizio e pubblicazione](servizio-jirc/Pubblicazione.md).

Sotto **Guadagno**, il cursore **Boost volume** aggiunge fino a +24 dB. Gli inviti aprono il browser predefinito. In **Comunica** puoi creare una nuova stanza Internet anche quando ne hai già una aperta. Il link e lo stato della connessione compaiono sotto i comandi. Nel browser la chat comune ha i partecipanti a lato. Seleziona un nome per aprire una conversazione privata.

**Emergenza** apre la rubrica e accoda il messaggio sul telefono. Testo e ultima posizione disponibile viaggiano via SMS, il vocale via MMS. Il pulsante 112 chiede due conferme prima di aprire il tastierino. [Istruzioni](https://www.shidulab.org/SofficiWare-ShiduLab/Manuale-AppArecchio.html#emergenza).

BustaBanda esclude la frequenza selezionata con un filtro più stretto. La trascrizione LIVE passa al riconoscitore audio continuo e presenta il testo italiano senza numerazione. Gli eventi sonori si attivano con un pulsante dedicato e sono spenti all’avvio.

1. Nella J.1.RC, **Ambiente LIVE** separava **Trascrivi ambiente** e **Traduci ambiente**. L’italiano è predefinito. Puoi scegliere anche inglese, arabo standard, mandarino o spagnolo. Il pannello mostra parole provvisorie, testo confermato e segnalazioni degli eventi sonori con soglia regolabile.
2. **Dialogo, voce e file** apre i comandi di prossimità e Internet. Comprende richieste di consenso, voce, messaggi e scambio di file tra telefoni vicini. Il browser permette di entrare con un invito, leggere e scrivere in stanza.
3. **VoiceBox** conserva bozze di testo e vocali sul telefono. La posizione si condivide su richiesta e con conferma.
4. **Manuale** con schermata completa, rimandi ai controlli e cellulare TePorto per navigare su ShiduLab.

## Ascolto ambientale e versione stabile

AppArecchio è un’app Android di ShiduLab per regolare l’ascolto di voci e suoni nell’ambiente. Usa il microfono integrato del telefono e riproduce il segnale in mono nelle cuffie. L’elaborazione avviene sul dispositivo. L’ascolto ambientale di base conserva i profili nella memoria privata e non richiede accesso alla rete. Le funzioni di VoiceBox, riconoscimento online, traduzione (download iniziale dei modelli) e comunicazione hanno requisiti propri.

## BustaBanda e controlli

BustaBanda ha dieci bande parametriche, con guadagno, frequenza centrale e Q regolabili. Il modulo scorre in orizzontale anche con il telefono in verticale. Ciascuna banda si regola da meno 12 a più 6 dB. Il guadagno generale va da meno 24 a più 12 dB ed è indipendente dal volume multimediale di Android.

L’app offre tre livelli di riduzione del rumore, enfasi della voce, compressione per rendere più udibili i suoni deboli e attenuazione dei picchi improvvisi. I profili salvano localmente queste regolazioni. Un limitatore contiene i picchi digitali e la sessione si arresta quando la limitazione persiste.

## Requisiti Android

Il manifesto dichiara Android 11 o successivo, API minima 30, e target API 35. Servono il microfono integrato e cuffie riconosciute da Android. L’app prevede l’uscita jack da 3,5 mm, dispositivi USB riconosciuti come cuffie e dispositivi Bluetooth esposti da Android come A2DP o LE Audio. Il percorso Bluetooth per le chiamate SCO è escluso.

Collega le cuffie, abbassa il volume multimediale e avvia l’ascolto dall’app aperta. Android richiede il permesso del microfono e può chiedere quello delle notifiche. Il servizio in primo piano consente di continuare l’ascolto mentre si usano altre app. L’app verifica il percorso audio e richiede l’arresto se cambia.

## Limiti tecnici

Il motore elabora PCM a 48 kHz in blocchi da 5 ms. La durata di un blocco descrive soltanto l’elaborazione interna. Il ritardo effettivo dipende da acquisizione, buffer, sistema e cuffie. Alla disconnessione possono restare campioni già accodati. La riduzione del rumore può attenuare le voci deboli e il controllo dei suoni deboli può alzare il rumore di fondo.

Il limitatore digitale non misura la pressione sonora all’orecchio. AppArecchio è un’app assistenziale privo di calibrazione clinica. Non va usato come protezione dell’udito. Per le prime prove usa un volume basso.

## Sorgenti e compilazione

I sorgenti Java si trovano in `src`, le risorse Android in `res`. Per compilare su Windows servono PowerShell, JDK 21, Android SDK Platform 35 e Build Tools 35.0.0.

```powershell
.\Build.ps1 -Sdk 'C:\percorso\Android\Sdk' -Destination .\pacchetto
```

Lo script compila il progetto e genera un APK firmato con una chiave locale. Per aggiornare una build già installata occorre la stessa chiave. Conserva la chiave generata fuori dal controllo versione.

## Schermata e comandi della J.1.RC

[Apri la schermata completa con il reparto voce](https://www.shidulab.org/SofficiWare-ShiduLab/Manuale-AppArecchio.html#mappa).

## Novità della J.1.12

Dieci bande con scorrimento a dito, profili precedenti compatibili e icona Pluto su fondo nero.

## Novità della J.1.4

BustaBanda ha cinque cursori verticali. A fondo corsa il filtro sopprime la frequenza indicata. Azzera bande riporta i cursori a 0 dB. Il Botologo apre ShiduLab e il cuore apre PayPal. Icona della Home con sfondo antracite.
