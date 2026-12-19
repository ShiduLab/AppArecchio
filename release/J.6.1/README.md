# AppArecchio J.6.1 — Collaudo

19 dicembre 2026 · versionCode 41 · build Android di collaudo, package separato dalla J.6 stabile.

La trascrizione in tempo reale ha priorità sulla traduzione: il testo originale è mostrato progressivamente anche offline. ASC precarica il modello, elabora segmenti adattivi e mostra i risultati parziali. Il rilevamento automatico applica il contesto audio ridotto anche alla prima identificazione della lingua. La traduzione viene accodata e avviata quando il riconoscimento è libero; se già avviata può ancora utilizzare risorse di sistema.

**Test software su Samsung SM-A155F, Android 15, con audio PCM sintetico:** primo testo italiano J.6 5,31 s, J.6.1 2,14 s (circa −60%); modalità automatica J.6.1: italiano 2,70 s e arabo 4,12 s. Non sono misure di latenza microfono-cuffie né garanzie per qualsiasi voce o lingua. Rimangono da verificare accuratezza nel parlato reale e completamento della traduzione differita. Preferire cuffie cablate per minimizzare il ritardo d'ascolto.

[APK J.6.1 di collaudo](https://www.shidulab.org/SofficiWare-ShiduLab/AppArecchio-J.6.1-collaudo.apk) · [Scheda](https://www.shidulab.org/SofficiWare-ShiduLab/AppArecchio-Tattico.html#j61-collaudo) · [Manuale](https://www.shidulab.org/SofficiWare-ShiduLab/Manuale-AppArecchio.html#j61-trascrizione)

## Compilazione

Android ARM64, minSdk 30, targetSdk 35. JDK 21, Android SDK Platform 35, Gradle 8.9, NDK r27c, CMake 3.22/Ninja.

Il sorgente del motore usa whisper.cpp 1.7.6 e il modello multilingue ggml-base-q5_1.bin nella cartella assets/asc. Prima di ricompilare la libreria nativa, applicare **native/whisper-short-context.patch** a src/whisper.cpp di una copia di whisper.cpp 1.7.6: sposta l'impostazione di audio_ctx prima del rilevamento lingua. Non modificare la dipendenza condivisa delle precedenti versioni.

Lo script BuildNative.ps1 accetta CMakeBin, NdkRoot, WhisperSource (copia con la patch) e Model. Poi compilare con:

    gradle "-PocchioService=https://www.shidulab.org/AppArecchio-Connect/" assembleRelease

La build usa applicationIdSuffix .collaudo. Per aggiornare un'installazione esistente firmare con la medesima chiave. Nessuna chiave di firma è inclusa nel repository.

Il pacchetto non sostituisce la J.6 stabile.
