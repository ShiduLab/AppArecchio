# AppArecchio J.1RC.om

[APK firmato](../../downloads/AppArecchio-J.1RC.om.apk)

Per compilare servono JDK 21, Android SDK Platform 35 e Gradle 8.9.

```powershell
gradle "-PocchioService=https://www.shidulab.org/AppArecchio-Connect/" assembleRelease
```

Il segnale del microfono passa attraverso BustaBanda e l'equalizzatore a dieci bande prima di arrivare alle cuffie. Il Reset di BustaBanda azzera i tre fader. L'icona Android usa il favicon del Botolo.

Compilazione, firma e test automatici verificati. La prova su telefono resta da eseguire.
