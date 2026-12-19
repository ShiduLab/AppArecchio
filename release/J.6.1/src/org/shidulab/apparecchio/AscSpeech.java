package org.shidulab.apparecchio;

import android.content.Context;
import android.os.SystemClock;
import android.util.Log;
import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.util.Set;
import java.util.function.Consumer;

final class AscSpeech {
    private static final Set<String> LANGUAGES = Set.of("ar", "es", "cmn", "it", "auto");
    private static boolean loaded;

    static boolean supports(String code) {
        return LANGUAGES.contains(code);
    }

    static synchronized DeviceLanguage.Transcript transcribe(Context context, byte[] pcm, String code) throws IOException {
        return transcribe(context, pcm, code, ignored -> {});
    }

    static synchronized DeviceLanguage.Transcript transcribe(Context context, byte[] pcm, String code,
            Consumer<DeviceLanguage.Transcript> interim) throws IOException {
        String language = code.equals("cmn") ? "zh" : code;
        if (pcm.length == 0) return new DeviceLanguage.Transcript("", language);
        try {
            prepare(context);
            long start = SystemClock.elapsedRealtime();
            Consumer<byte[]> partial = payload -> {
                if (Thread.currentThread().isInterrupted()) return;
                String decoded = new String(payload, StandardCharsets.UTF_8);
                int separator = decoded.indexOf('\n');
                if (separator >= 0 && !decoded.substring(separator + 1).isBlank())
                    interim.accept(new DeviceLanguage.Transcript(decoded.substring(separator + 1).trim(),
                        decoded.substring(0, separator)));
            };
            byte[] result = decode(pcm, language, partial);
            Log.i("AscSpeech", code + ": " + pcm.length / 32 + " ms audio, "
                + (SystemClock.elapsedRealtime() - start) + " ms calcolo, "
                + (result == null ? "errore" : result.length + " byte di testo"));
            if (result == null) throw new IOException("Trascrizione offline ASC non riuscita.");
            String decoded = new String(result, StandardCharsets.UTF_8);
            int separator = decoded.indexOf('\n');
            if (separator < 0) throw new IOException("Risposta del riconoscitore ASC non valida.");
            return new DeviceLanguage.Transcript(decoded.substring(separator + 1).trim(),
                decoded.substring(0, separator));
        } catch (LinkageError error) {
            throw new IOException("Motore vocale ASC non disponibile su questo dispositivo.", error);
        }
    }

    static synchronized void prepare(Context context) throws IOException {
        if (loaded) return;
        long start = SystemClock.elapsedRealtime();
        try {
            System.loadLibrary("apparecchio_asc");
            try (var model = context.getAssets().openFd("asc/ggml-base-q5_1.bin")) {
                if (!initialize(model.getParcelFileDescriptor().getFd(), model.getStartOffset(), model.getLength()))
                    throw new IOException("Impossibile inizializzare il modello vocale ASC.");
            }
            loaded = true;
            Log.i("AscSpeech", "Modello caricato in " + (SystemClock.elapsedRealtime() - start) + " ms");
        } catch (LinkageError error) {
            throw new IOException("Motore vocale ASC non disponibile su questo dispositivo.", error);
        }
    }

    private static native boolean initialize(int fd, long offset, long length);
    private static native byte[] decode(byte[] pcm, String language, Consumer<byte[]> partial);
}
