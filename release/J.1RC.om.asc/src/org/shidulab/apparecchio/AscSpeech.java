package org.shidulab.apparecchio;

import android.content.Context;
import android.os.SystemClock;
import android.util.Log;
import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.util.Set;

final class AscSpeech {
    private static final Set<String> LANGUAGES = Set.of("ar", "es", "cmn");
    private static boolean loaded;

    static boolean supports(String code) {
        return LANGUAGES.contains(code);
    }

    static synchronized String transcribe(Context context, byte[] pcm, String code) throws IOException {
        if (pcm.length == 0) return "";
        long start = SystemClock.elapsedRealtime();
        try {
            if (!loaded) {
                System.loadLibrary("apparecchio_asc");
                try (var model = context.getAssets().openFd("asc/ggml-base-q5_1.bin")) {
                    if (!initialize(model.getParcelFileDescriptor().getFd(), model.getStartOffset(),
                            model.getLength())) {
                        throw new IOException("Impossibile inizializzare il modello vocale ASC.");
                    }
                }
                loaded = true;
                Log.i("AscSpeech", "Modello caricato in " + (SystemClock.elapsedRealtime() - start) + " ms");
            }
            start = SystemClock.elapsedRealtime();
            byte[] result = decode(pcm, code.equals("cmn") ? "zh" : code);
            Log.i("AscSpeech", code + ": " + pcm.length / 32 + " ms audio, "
                + (SystemClock.elapsedRealtime() - start) + " ms calcolo, "
                + (result == null ? "errore" : result.length + " byte di testo"));
            if (result == null) throw new IOException("Trascrizione offline ASC non riuscita.");
            return new String(result, StandardCharsets.UTF_8).trim();
        } catch (LinkageError error) {
            throw new IOException("Motore vocale ASC non disponibile su questo dispositivo.", error);
        }
    }

    private static native boolean initialize(int fd, long offset, long length);
    private static native byte[] decode(byte[] pcm, String language);
}
