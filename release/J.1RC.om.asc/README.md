# Apparecchio J.1RC.om.asc

ASC sta per Arabo, Spagnolo e Cinese mandarino. Questa variante ha un identificativo Android proprio e si può installare accanto a J.1RC.om.

Ambiente Live usa Whisper con un modello multilingue incluso nell’APK per arabo, spagnolo, mandarino, italiano e rilevamento automatico della lingua. Il modello trascrive i campioni prelevati dall’ascolto di Apparecchio e funziona in modalità aereo. La traduzione italiana usa i modelli ML Kit già previsti da Apparecchio e può richiedere rete al primo uso.

In Ambiente LIVE, il selettore **Offline ASC / Online Android** mantiene il motore scelto per l’intera sessione. Offline ASC usa il modello incluso. Online Android richiede Android 13 o successivo e una connessione Internet. Il rilevamento automatico online richiede Android 14 o successivo. In modalità online l’audio può essere inviato al servizio di riconoscimento Android. Le due app conservano i profili nei rispettivi archivi.

## Compilazione

Occorrono JDK 21, Android SDK Platform 35, Gradle 8.9, NDK r27c e CMake 3.22 con Ninja. La build ASC è per dispositivi Android ARM64.

Scaricare [whisper.cpp 1.7.6](https://github.com/ggml-org/whisper.cpp/tree/v1.7.6) e il [modello multilingue quantizzato](https://huggingface.co/ggerganov/whisper.cpp/blob/5359861c739e955e79d9a303bcbc70fb988958b1/ggml-base-q5_1.bin). Da questa cartella compilare il motore e poi l’APK.

```powershell
./BuildNative.ps1 -CMakeBin <cmake-bin> -NdkRoot <ndk> -WhisperSource <sorgente-whisper> -Model <modello-bin>
gradle "-PocchioService=https://www.shidulab.org/AppArecchio-Connect/" assembleRelease
```
