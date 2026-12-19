package org.shidulab.apparecchio;

import android.content.Context;
import android.content.Intent;
import android.media.AudioFormat;
import android.net.ConnectivityManager;
import android.net.NetworkCapabilities;
import android.os.Build;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.os.ParcelFileDescriptor;
import android.speech.RecognitionListener;
import android.speech.RecognizerIntent;
import android.speech.SpeechRecognizer;
import com.google.android.gms.tasks.Tasks;
import com.google.mlkit.common.model.DownloadConditions;
import com.google.mlkit.nl.translate.TranslateLanguage;
import com.google.mlkit.nl.translate.Translation;
import com.google.mlkit.nl.translate.Translator;
import com.google.mlkit.nl.translate.TranslatorOptions;
import java.io.IOException;
import java.nio.ByteBuffer;
import java.nio.ByteOrder;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.concurrent.CompletableFuture;
import java.util.concurrent.ExecutionException;
import java.util.concurrent.Semaphore;
import java.util.concurrent.TimeUnit;
import java.util.concurrent.TimeoutException;
import java.util.function.Consumer;
import java.io.OutputStream;

final class DeviceLanguage implements AutoCloseable {
    enum LiveMode { OFFLINE, ONLINE }

    record Transcript(String text, String language) {}

    private static final Map<String, String> TAGS = Map.of(
        "it", "it-IT", "en", "en-US", "ar", "ar-SA", "cmn", "zh-CN", "es", "es-ES");
    private static final Semaphore SPEECH = new Semaphore(1, true);
    private final Context context;
    private final Consumer<String> status;
    private final Handler main = new Handler(Looper.getMainLooper());
    private final Map<String, Translator> translators = new HashMap<>();
    private volatile boolean closed;

    DeviceLanguage(Context context, Consumer<String> status) {
        this.context = context.getApplicationContext();
        this.status = status;
    }

    static void check(Context context, String code) throws IOException {
        if (AscSpeech.supports(code)) return;
        if (Build.VERSION.SDK_INT < 33 || !SpeechRecognizer.isOnDeviceRecognitionAvailable(context)) {
            throw new IOException("Serve il riconoscimento vocale sul dispositivo con Android 13 o successivo.");
        }
    }

    Transcript transcribe(short[] samples, String code) throws Exception {
        if (AscSpeech.supports(code)) {
            return transcribe(code, output -> writePcm(output, samples), ignored -> {});
        }
        return recognize(code, output -> writePcm(output, samples), ignored -> {}, 20, false);
    }

    interface AudioSource { void write(OutputStream output) throws IOException, InterruptedException; }

    Transcript transcribe(String code, AudioSource source, Consumer<Transcript> interim) throws Exception {
        if (AscSpeech.supports(code)) {
            var pcm = new java.io.ByteArrayOutputStream();
            source.write(pcm);
            if (closed || Thread.currentThread().isInterrupted()) throw new InterruptedException();
            byte[] audio = pcm.toByteArray();
            try {
                report("Trascrizione offline ASC in corso");
                Transcript transcript = AscSpeech.transcribe(context, audio, code);
                if (closed || Thread.currentThread().isInterrupted()) throw new InterruptedException();
                return transcript;
            } catch (IOException offlineError) {
                if (!canUseAndroidFallback(code)) throw offlineError;
                report("Riconoscimento Android. L’audio può essere inviato per la trascrizione.");
                return recognize(code, output -> output.write(audio), interim, 17, true, true);
            }
        }
        return recognize(code, source, interim, 17, true);
    }

    static void checkLive(Context context, String code, LiveMode mode) throws IOException {
        if (mode == LiveMode.OFFLINE) {
            check(context, code);
            return;
        }
        if (Build.VERSION.SDK_INT < 33 || !SpeechRecognizer.isRecognitionAvailable(context)) {
            throw new IOException("Riconoscimento Android non disponibile.");
        }
        if (code.equals("auto") && Build.VERSION.SDK_INT < 34) {
            throw new IOException("Per rilevare la lingua online serve Android 14 o successivo.");
        }
        if (!hasValidatedNetwork(context)) {
            throw new IOException("Trascrizione online: connessione Internet non disponibile.");
        }
    }

    Transcript transcribeLive(String code, LiveMode mode, AudioSource source,
            Consumer<Transcript> interim) throws Exception {
        checkLive(context, code, mode);
        if (mode == LiveMode.ONLINE) {
            report("Trascrizione online Android in corso");
            return recognize(code, source, interim, 17, true, true);
        }
        if (!AscSpeech.supports(code)) return recognize(code, source, interim, 17, true);
        var pcm = new java.io.ByteArrayOutputStream();
        source.write(pcm);
        if (closed || Thread.currentThread().isInterrupted()) throw new InterruptedException();
        report("Trascrizione offline ASC in corso");
        return AscSpeech.transcribe(context, pcm.toByteArray(), code, interim);
    }

    private boolean canUseAndroidFallback(String code) {
        if (Build.VERSION.SDK_INT < 33 || !SpeechRecognizer.isRecognitionAvailable(context)) return false;
        if (code.equals("auto") && Build.VERSION.SDK_INT < 34) return false;
        return hasValidatedNetwork(context);
    }

    private static boolean hasValidatedNetwork(Context context) {
        var connectivity = context.getSystemService(ConnectivityManager.class);
        if (connectivity == null) return false;
        var network = connectivity.getActiveNetwork();
        if (network == null) return false;
        var capabilities = connectivity.getNetworkCapabilities(network);
        return capabilities != null && capabilities.hasCapability(NetworkCapabilities.NET_CAPABILITY_VALIDATED);
    }

    private Transcript recognize(String code, AudioSource source, Consumer<Transcript> interim,
            int timeout, boolean live) throws Exception {
        return recognize(code, source, interim, timeout, live, false);
    }

    private Transcript recognize(String code, AudioSource source, Consumer<Transcript> interim,
            int timeout, boolean live, boolean systemFallback) throws Exception {
        SPEECH.acquire();
        Recognition call = new Recognition(code, source, interim, live, systemFallback);
        try {
            if (closed) throw new InterruptedException();
            main.post(call::start);
            return call.result.get(timeout, TimeUnit.SECONDS);
        } catch (ExecutionException e) {
            if (e.getCause() instanceof IOException error) throw error;
            throw new IOException("Riconoscimento vocale non disponibile.", e);
        } catch (TimeoutException e) {
            return call.recoverOrThrow(new IOException("Il riconoscimento vocale non ha risposto.", e));
        } finally {
            call.result.cancel(false);
            Thread audio = call.audioThread;
            if (audio != null) audio.interrupt();
            main.post(call::dispose);
            SPEECH.release();
        }
    }

    void prepareTranslation(String code) throws IOException, InterruptedException {
        String source = TranslateLanguage.fromLanguageTag(code.equals("cmn") ? "zh" : code);
        if (source != null && !TranslateLanguage.ITALIAN.equals(source)) readyTranslator(source);
    }

    String translate(Transcript transcript) throws IOException, InterruptedException {
        String tag = transcript.language();
        if (tag.isBlank() || tag.equals("und") || tag.equals("auto")) {
            boolean arabic = transcript.text().codePoints().anyMatch(cp ->
                    Character.isLetter(cp) && Character.UnicodeScript.of(cp) == Character.UnicodeScript.ARABIC);
            if (!arabic) throw new IOException("Lingua non rilevata. Seleziona la lingua del parlato.");
            tag = "ar";
        }
        String source = TranslateLanguage.fromLanguageTag(tag);
        if (source == null) throw new IOException("Lingua non supportata per la traduzione.");
        if (TranslateLanguage.ITALIAN.equals(source)) return transcript.text();
        Translator translator = readyTranslator(source);
        try {
            String result = Tasks.await(translator.translate(transcript.text()), 20, TimeUnit.SECONDS);
            if (result.isBlank()) throw new IOException("Traduzione italiana vuota.");
            return result;
        } catch (ExecutionException | TimeoutException error) {
            throw new IOException("Traduzione italiana non riuscita per questa frase.", error);
        }
    }

    private Translator readyTranslator(String source) throws IOException, InterruptedException {
        Translator translator;
        synchronized (translators) {
            if (closed) throw new InterruptedException();
            translator = translators.computeIfAbsent(source, language -> Translation.getClient(
                new TranslatorOptions.Builder().setSourceLanguage(language)
                    .setTargetLanguage(TranslateLanguage.ITALIAN).build()));
        }
        var download = translator.downloadModelIfNeeded(new DownloadConditions.Builder().build());
        if (!download.isComplete()) report("Preparazione dei modelli per la traduzione italiana");
        try {
            Tasks.await(download, 2, TimeUnit.MINUTES);
        } catch (ExecutionException | TimeoutException error) {
            throw new IOException("Modelli di traduzione non disponibili. Serve Internet per il primo download.", error);
        }
        return translator;
    }

    private void report(String message) {
        main.post(() -> {
            if (!closed) status.accept(message);
        });
    }

    @Override public void close() {
        closed = true;
        synchronized (translators) {
            for (Translator translator : translators.values()) translator.close();
            translators.clear();
        }
    }

    private final class Recognition implements RecognitionListener {
        private final CompletableFuture<Transcript> result = new CompletableFuture<>();
        private final LiveTranscript transcript = new LiveTranscript();
        private final String code;
        private final AudioSource source;
        private final Consumer<Transcript> interim;
        private final boolean live;
        private final boolean systemFallback;
        private volatile Transcript latest;
        private String language;
        private SpeechRecognizer recognizer;
        private ParcelFileDescriptor reader;
        private ParcelFileDescriptor writer;
        private volatile Thread audioThread;
        private final Runnable finishAfterAudio = () -> {
            if (!result.isDone()) {
                recover(new IOException("Il riconoscitore non ha chiuso il segmento audio."));
            }
        };

        Recognition(String code, AudioSource source, Consumer<Transcript> interim, boolean live,
                boolean systemFallback) {
            this.code = code;
            this.source = source;
            this.interim = interim;
            this.live = live;
            this.systemFallback = systemFallback;
            language = TAGS.getOrDefault(code, "");
        }

        void start() {
            if (closed || result.isDone()) return;
            if (Build.VERSION.SDK_INT < 33) {
                result.completeExceptionally(new IOException("Serve Android 13 o successivo."));
                return;
            }
            try {
                if (!systemFallback) check(context, code);
                ParcelFileDescriptor[] pipe = ParcelFileDescriptor.createPipe();
                reader = pipe[0];
                writer = pipe[1];
                Intent request = new Intent(RecognizerIntent.ACTION_RECOGNIZE_SPEECH)
                    .putExtra(RecognizerIntent.EXTRA_LANGUAGE_MODEL, RecognizerIntent.LANGUAGE_MODEL_FREE_FORM)
                    .putExtra(RecognizerIntent.EXTRA_PARTIAL_RESULTS, true)
                    .putExtra(RecognizerIntent.EXTRA_PREFER_OFFLINE, !systemFallback)
                    .putExtra(RecognizerIntent.EXTRA_AUDIO_SOURCE, reader)
                    .putExtra(RecognizerIntent.EXTRA_AUDIO_SOURCE_CHANNEL_COUNT, 1)
                    .putExtra(RecognizerIntent.EXTRA_AUDIO_SOURCE_ENCODING, AudioFormat.ENCODING_PCM_16BIT)
                    .putExtra(RecognizerIntent.EXTRA_AUDIO_SOURCE_SAMPLING_RATE, 16000)
                    .putExtra(RecognizerIntent.EXTRA_SEGMENTED_SESSION, RecognizerIntent.EXTRA_AUDIO_SOURCE);
                if (code.equals("auto") && Build.VERSION.SDK_INT >= 34) {
                    var allowed = new ArrayList<>(TAGS.values());
                    request.putExtra(RecognizerIntent.EXTRA_ENABLE_LANGUAGE_SWITCH, RecognizerIntent.LANGUAGE_SWITCH_BALANCED)
                        .putStringArrayListExtra(RecognizerIntent.EXTRA_LANGUAGE_SWITCH_ALLOWED_LANGUAGES, allowed)
                        .putStringArrayListExtra(RecognizerIntent.EXTRA_LANGUAGE_DETECTION_ALLOWED_LANGUAGES, allowed);
                } else {
                    request.putExtra(RecognizerIntent.EXTRA_LANGUAGE, language);
                }
                recognizer = systemFallback ? SpeechRecognizer.createSpeechRecognizer(context)
                    : SpeechRecognizer.createOnDeviceSpeechRecognizer(context);
                recognizer.setRecognitionListener(this);
                recognizer.startListening(request);
                ParcelFileDescriptor output = writer;
                audioThread = new Thread(() -> writeAudio(output), "Audio del riconoscimento");
                audioThread.start();
            } catch (Exception e) {
                result.completeExceptionally(e);
            }
        }

        private void writeAudio(ParcelFileDescriptor output) {
            try (var stream = new ParcelFileDescriptor.AutoCloseOutputStream(output)) {
                source.write(stream);
            } catch (InterruptedException e) {
                Thread.currentThread().interrupt();
            } catch (IOException e) {
                if (!result.isDone()) main.post(() -> recover(
                    new IOException("Il riconoscitore Android non ha accettato l’audio.", e)));
                return;
            }
            if (live && !result.isDone()) main.postDelayed(finishAfterAudio, 1600);
        }

        private String phrase(Bundle data) {
            var values = data.getStringArrayList(SpeechRecognizer.RESULTS_RECOGNITION);
            return values == null || values.isEmpty() ? "" : values.get(0).trim();
        }

        private void publish(String text) {
            if (text.isBlank()) return;
            Transcript update = new Transcript(text, language);
            if (update.equals(latest)) return;
            latest = update;
            interim.accept(update);
        }

        private void finish(String ending) {
            result.complete(new Transcript(transcript.finish(ending), language));
        }

        private Transcript recoverOrThrow(IOException error) throws IOException {
            Transcript partial = latest;
            if (live && partial != null) return partial;
            throw error;
        }

        private void recover(IOException error) {
            try {
                result.complete(recoverOrThrow(error));
            } catch (IOException cause) {
                result.completeExceptionally(cause);
            }
        }

        void dispose() {
            main.removeCallbacks(finishAfterAudio);
            if (audioThread != null) audioThread.interrupt();
            if (recognizer != null) {
                recognizer.cancel();
                recognizer.destroy();
            }
            closePipe(reader);
            closePipe(writer);
        }

        private void closePipe(ParcelFileDescriptor pipe) {
            if (pipe == null) return;
            try { pipe.close(); } catch (IOException ignored) { }
        }

        @Override public void onLanguageDetection(Bundle details) {
            if (Build.VERSION.SDK_INT < 34) return;
            String detected = details.getString(SpeechRecognizer.DETECTED_LANGUAGE);
            if (code.equals("auto") && detected != null) language = detected;
        }
        @Override public void onSegmentResults(Bundle results) {
            if (result.isDone()) return;
            publish(transcript.segment(phrase(results)));
        }
        @Override public void onEndOfSegmentedSession() { finish(""); }
        @Override public void onResults(Bundle results) {
            if (!result.isDone()) finish(phrase(results));
        }
        @Override public void onError(int error) {
            if (result.isDone()) return;
            if (error == SpeechRecognizer.ERROR_NO_MATCH || error == SpeechRecognizer.ERROR_SPEECH_TIMEOUT) {
                finish("");
            } else if (error == SpeechRecognizer.ERROR_LANGUAGE_UNAVAILABLE) {
                prepareSpeechModels();
                result.completeExceptionally(new IOException("Preparazione della lingua di riconoscimento."));
            } else if (error == SpeechRecognizer.ERROR_LANGUAGE_NOT_SUPPORTED) {
                result.completeExceptionally(new IOException("Lingua non supportata dal riconoscitore Android."));
            } else {
                recover(new IOException("Problema tecnico del riconoscitore Android."));
            }
        }

        private void prepareSpeechModels() {
            if (Build.VERSION.SDK_INT < 33) return;
            var request = new Intent(RecognizerIntent.ACTION_RECOGNIZE_SPEECH)
                .putExtra(RecognizerIntent.EXTRA_LANGUAGE_MODEL, RecognizerIntent.LANGUAGE_MODEL_FREE_FORM);
            try {
                for (String tag : code.equals("auto") ? TAGS.values() : List.of(language)) {
                    recognizer.triggerModelDownload(new Intent(request)
                        .putExtra(RecognizerIntent.EXTRA_LANGUAGE, tag));
                }
            } catch (RuntimeException ignored) { }
        }

        @Override public void onReadyForSpeech(Bundle params) {}
        @Override public void onBeginningOfSpeech() {}
        @Override public void onRmsChanged(float rms) {}
        @Override public void onBufferReceived(byte[] data) {}
        @Override public void onEndOfSpeech() {}
        @Override public void onPartialResults(Bundle results) {
            if (result.isDone()) return;
            publish(transcript.partial(phrase(results)));
        }
        @Override public void onEvent(int event, Bundle params) {}
    }

    static void writePcm(OutputStream output, short[] samples) throws IOException {
        var pcm = ByteBuffer.allocate(samples.length * 2).order(ByteOrder.LITTLE_ENDIAN);
        pcm.asShortBuffer().put(samples);
        output.write(pcm.array());
    }
}
