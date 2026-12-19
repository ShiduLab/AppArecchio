package org.shidulab.apparecchio;

import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;
import android.content.IntentFilter;
import android.media.audiofx.AudioEffect;
import android.media.audiofx.DynamicsProcessing;
import android.os.Build;
import java.util.HashMap;
import java.util.Map;
import java.util.function.Consumer;

final class PhonePlayback extends BroadcastReceiver {
    private final Context context;
    private final Consumer<String> status;
    private final Map<Integer, DynamicsProcessing> effects = new HashMap<>();
    private boolean active;
    private ListeningSession.Settings settings;
    private int balance;

    PhonePlayback(Context context, Consumer<String> status) {
        this.context = context;
        this.status = status;
    }

    boolean active() {
        return active;
    }

    void start() {
        IntentFilter filter = new IntentFilter(AudioEffect.ACTION_OPEN_AUDIO_EFFECT_CONTROL_SESSION);
        filter.addAction(AudioEffect.ACTION_CLOSE_AUDIO_EFFECT_CONTROL_SESSION);
        if (Build.VERSION.SDK_INT >= 33) context.registerReceiver(this, filter, Context.RECEIVER_EXPORTED);
        else context.registerReceiver(this, filter);
        active = true;
        status.accept("Avvia o riavvia la riproduzione in un lettore compatibile. Le chiamate non sono supportate.");
    }

    void stop() {
        if (!active) return;
        active = false;
        context.unregisterReceiver(this);
        effects.values().forEach(AudioEffect::release);
        effects.clear();
    }

    @Override public void onReceive(Context context, Intent intent) {
        int session = intent.getIntExtra(AudioEffect.EXTRA_AUDIO_SESSION, -1);
        if (!active || session <= 0) return;
        if (AudioEffect.ACTION_CLOSE_AUDIO_EFFECT_CONTROL_SESSION.equals(intent.getAction())) {
            DynamicsProcessing closed = effects.remove(session);
            if (closed != null) closed.release();
            if (effects.isEmpty()) status.accept("In attesa di un lettore compatibile.");
        } else if (settings != null && !effects.containsKey(session)) {
            DynamicsProcessing effect = null;
            try {
                DynamicsProcessing.Config config = new DynamicsProcessing.Config.Builder(
                        DynamicsProcessing.VARIANT_FAVOR_FREQUENCY_RESOLUTION,
                        2, true, settings.bands().length, false, 0, false, 0, false).build();
                effect = new DynamicsProcessing(0, session, config);
                apply(effect);
                if (effect.setEnabled(true) != AudioEffect.SUCCESS) throw new IllegalStateException();
                effects.put(session, effect);
                status.accept("Elaborazione attiva sul lettore.");
            } catch (RuntimeException error) {
                if (effect != null) effect.release();
                status.accept("Regolazione non disponibile per questo lettore.");
            }
        }
    }

    void update(ListeningSession.Settings settings, int balance) {
        this.settings = settings;
        this.balance = balance;
        effects.entrySet().removeIf(entry -> {
            try {
                apply(entry.getValue());
                return false;
            } catch (RuntimeException error) {
                entry.getValue().release();
                status.accept("Il lettore ha interrotto la regolazione.");
                return true;
            }
        });
    }

    private void apply(DynamicsProcessing effect) {
        for (int channel = 0; channel < Math.min(2, effect.getChannelCount()); channel++) {
            int attenuation = channel == 0 ? Math.max(0, balance) : Math.max(0, -balance);
            float level = 1f - attenuation / 100f;
            float gainDb = level == 0 ? -96 : (float) (20 * Math.log10(level));
            effect.setInputGainbyChannel(channel, gainDb);
        }
        int[] gains = settings.bands();
        int[] frequencies = settings.frequencies();
        for (int band = 0; band < gains.length; band++) {
            int frequency = frequencies == null ? BustaBanda.FREQUENCIES[band] : frequencies[band];
            effect.setPreEqBandAllChannelsTo(band, new DynamicsProcessing.EqBand(true, frequency, gains[band]));
        }
    }
}
