package org.shidulab.apparecchio;

import android.app.Activity;
import android.app.Dialog;
import android.content.ClipData;
import android.content.ClipboardManager;
import android.content.Context;
import android.graphics.Color;
import android.graphics.Typeface;
import android.graphics.drawable.ColorDrawable;
import android.graphics.drawable.GradientDrawable;
import android.text.Spannable;
import android.text.TextUtils;
import android.view.Gravity;
import android.view.WindowManager;

import android.view.View;
import android.widget.*;
import java.util.HashMap;

final class TranslationPanel implements AutoCloseable {
    private final Activity activity;
    private static final int PAPER = 0xff18231d;
    private static final int BRAZIL_GREEN = 0xff009c3b;
    private static final int BRAZIL_YELLOW = 0xffffdf00;
    private static final int INK = 0xffb7d1c4;
    private final Button live;
    private final Dialog notebook;
    private final Spinner language, recognitionMode;
    private final TextView status, panelStatus;
    private final EditText transcript;
    private final TextView interim;
    private final Switch speech, remote;
    private final ToggleButton events;
    private final SeekBar eventThreshold;
    private final SeekBar ambient, translated;
    private final HashMap<Integer, Object> untranslated = new HashMap<>();
    private final String[] codes = {"it", "en", "ar", "cmn", "es", "auto"};
    private boolean translating;

    private AmbientTranslation translation, remoteTranslation;
    private final TextView remoteTranscript;
    private ListeningSession attached;
    private ItalianVoice voice;

    TranslationPanel(Activity activity, LinearLayout panel) {
        this.activity = activity;
        TextView title = new TextView(activity);
        title.setText("AMBIENTE LIVE");
        title.setTextSize(22);
        title.setAccessibilityHeading(true);
        panel.addView(title);
        Button open = new Button(activity);
        open.setText("Trascrizione");
        open.setOnClickListener(v -> openNotebook());
        panel.addView(open);
        panelStatus = new TextView(activity);
        panel.addView(panelStatus);

        notebook = new Dialog(activity);
        notebook.requestWindowFeature(android.view.Window.FEATURE_NO_TITLE);
        LinearLayout paper = new LinearLayout(activity);
        paper.setOrientation(LinearLayout.VERTICAL);
        paper.setPadding(dp(16), dp(8), dp(16), dp(12));
        paper.setFocusableInTouchMode(true);
        paper.setBackground(shape(PAPER, 14, 0xff286040));
        notebook.setContentView(paper);
        notebook.setOnDismissListener(dialog -> close());
        addRings(paper);
        TextView heading = new TextView(activity);
        heading.setText("Trascrizione");
        heading.setTypeface(Typeface.MONOSPACE, Typeface.BOLD);
        heading.setTextSize(21);
        heading.setTextColor(INK);
        heading.setAccessibilityHeading(true);
        paper.addView(heading);
        language = new Spinner(new android.view.ContextThemeWrapper(activity, android.R.style.Theme_Material));
        String[] languages = {"Italiano", "Inglese", "Arabo standard", "Mandarino", "Spagnolo", "Rileva automaticamente"};
        Context controls = new android.view.ContextThemeWrapper(activity,
                android.R.style.Theme_Material);
        ArrayAdapter<String> adapter = notebookChoices(controls, languages);
        adapter.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item);
        language.setAdapter(adapter);
        language.setContentDescription("Lingua sorgente");
        paper.addView(language);
        recognitionMode = new Spinner(controls);
        var modes = notebookChoices(controls, new String[]{"Offline ASC", "Online Android"});
        modes.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item);
        recognitionMode.setAdapter(modes);
        recognitionMode.setContentDescription("Modalità di trascrizione");
        var preferences = activity.getPreferences(Activity.MODE_PRIVATE);
        language.setSelection(Math.max(0, Math.min(codes.length - 1,
                preferences.getInt("liveSourceLanguage", codes.length - 1))));
        language.setOnItemSelectedListener(new AdapterView.OnItemSelectedListener() {
            @Override public void onItemSelected(AdapterView<?> parent, View view, int position, long id) {
                preferences.edit().putInt("liveSourceLanguage", position).apply();
            }
            @Override public void onNothingSelected(AdapterView<?> parent) {}
        });
        recognitionMode.setSelection(preferences.getBoolean("liveRecognitionOnline", false) ? 1 : 0);
        recognitionMode.setOnItemSelectedListener(new AdapterView.OnItemSelectedListener() {
            @Override public void onItemSelected(AdapterView<?> parent, View view, int position, long id) {
                preferences.edit().putBoolean("liveRecognitionOnline", position == 1).apply();
            }
            @Override public void onNothingSelected(AdapterView<?> parent) {}
        });
        paper.addView(recognitionMode);
        status = new TextView(controls);
        status.setTextColor(INK);
        status.setAccessibilityLiveRegion(View.ACCESSIBILITY_LIVE_REGION_POLITE);
        paper.addView(status);
        transcript = new EditText(controls);
        transcript.setTextColor(INK);
        transcript.setHighlightColor(0xff275a39);
        transcript.setTextSize(16);
        transcript.setTypeface(Typeface.MONOSPACE);
        transcript.setGravity(Gravity.TOP | Gravity.START);
        transcript.setTextDirection(View.TEXT_DIRECTION_FIRST_STRONG);
        transcript.setInputType(android.text.InputType.TYPE_CLASS_TEXT
                | android.text.InputType.TYPE_TEXT_FLAG_MULTI_LINE);
        transcript.setBackground(shape(0xff101813, 5, 0xff315940));
        transcript.setPadding(dp(10), dp(8), dp(10), dp(8));
        transcript.setVerticalScrollBarEnabled(true);
        transcript.setContentDescription("Originale e traduzione italiana");
        paper.addView(transcript, new LinearLayout.LayoutParams(-1, 0, 1));
        interim = new TextView(controls);
        interim.setTextColor(INK);
        interim.setTextSize(16);
        interim.setTypeface(Typeface.MONOSPACE);
        interim.setMaxLines(3);
        interim.setVisibility(View.GONE);
        interim.setTextDirection(View.TEXT_DIRECTION_FIRST_STRONG);
        paper.addView(interim);
        var actions = new LinearLayout(controls);
        actions.setGravity(Gravity.END);
        paper.addView(actions);
        live = new Button(controls);
        live.setAllCaps(false);
        live.setTextColor(INK);
        live.setBackgroundTintList(android.content.res.ColorStateList.valueOf(0xff1a472c));
        live.setText("Avvia");
        live.setOnClickListener(v -> { if (translation == null) start(); else close(); });
        actions.addView(live);
        var copy = new Button(controls);
        copy.setAllCaps(false);
        copy.setTextColor(INK);
        copy.setBackgroundTintList(android.content.res.ColorStateList.valueOf(0xff1a472c));
        copy.setText("Copia tutto");
        copy.setOnClickListener(v -> {
            ClipboardManager clipboard = activity.getSystemService(ClipboardManager.class);
            if (clipboard != null && transcript.length() > 0) clipboard.setPrimaryClip(
                    ClipData.newPlainText("Trascrizione", transcript.getText().toString()));
        });
        actions.addView(copy);
        var done = new Button(controls);
        done.setAllCaps(false);
        done.setTextColor(INK);
        done.setBackgroundTintList(android.content.res.ColorStateList.valueOf(0xff1a472c));
        done.setText("Chiudi");
        done.setOnClickListener(v -> notebook.dismiss());
        actions.addView(done);
        paper.requestFocus();

        events = new ToggleButton(activity);
        events.setTextOff("Attiva eventi sonori");
        events.setTextOn("Disattiva eventi sonori");
        events.setChecked(false);
        panel.addView(events);
        var thresholdLabel = new TextView(activity);
        thresholdLabel.setText("Soglia eventi sonori · 55%");
        thresholdLabel.setVisibility(View.GONE);
        panel.addView(thresholdLabel);
        eventThreshold = new SeekBar(activity);
        eventThreshold.setMin(30);
        eventThreshold.setMax(95);
        eventThreshold.setProgress(55);
        eventThreshold.setContentDescription("Soglia di attendibilità degli eventi sonori");
        eventThreshold.setVisibility(View.GONE);
        panel.addView(eventThreshold);
        eventThreshold.setOnSeekBarChangeListener(new SeekBar.OnSeekBarChangeListener() {
            public void onProgressChanged(SeekBar bar, int value, boolean user) {
                thresholdLabel.setText("Soglia eventi sonori · " + value + "%");
                eventOptions();
            }
            public void onStartTrackingTouch(SeekBar bar) {}
            public void onStopTrackingTouch(SeekBar bar) {}
        });
        events.setOnCheckedChangeListener((button, checked) -> {
            int visibility = checked ? View.VISIBLE : View.GONE;
            thresholdLabel.setVisibility(visibility);
            eventThreshold.setVisibility(visibility);
            eventOptions();
        });
        speech = control(panel, "Riproduci voce sintetica italiana", false);
        speech.setOnCheckedChangeListener((button, enabled) -> {
            if (!enabled) {
                if (voice != null) voice.close();
                voice = null;
                if (attached != null) attached.mix().clear();
            } else if (translation != null && translating && voice == null) {
                voice = new ItalianVoice(activity);
            }
        });
        remote = control(panel,"Traduci anche la voce del dialogo",false);
        remoteTranscript = new TextView(activity);
        remoteTranscript.setTextDirection(View.TEXT_DIRECTION_FIRST_STRONG);
        panel.addView(remoteTranscript);
        remote.setOnCheckedChangeListener((button,on)->updateRemote());
        ambient = volume(panel, "Mix ambiente", 100);
        translated = volume(panel, "Mix italiano", 35);
    }

    private ArrayAdapter<String> notebookChoices(Context context, String[] choices) {
        return new ArrayAdapter<>(context, android.R.layout.simple_spinner_item, choices) {
            @Override public View getView(int position, View recycled, android.view.ViewGroup parent) {
                TextView text = (TextView) super.getView(position, recycled, parent);
                text.setTextColor(INK);
                return text;
            }

            @Override public View getDropDownView(int position, View recycled, android.view.ViewGroup parent) {
                TextView text = (TextView) super.getDropDownView(position, recycled, parent);
                text.setTextColor(INK);
                text.setBackgroundColor(PAPER);
                return text;
            }
        };
    }

    private int dp(int value) {
        return Math.round(value * activity.getResources().getDisplayMetrics().density);
    }

    private GradientDrawable shape(int color, int radius, int stroke) {
        var background = new GradientDrawable();
        background.setColor(color);
        background.setCornerRadius(dp(radius));
        background.setStroke(dp(1), stroke);
        return background;
    }

    private void addRings(LinearLayout paper) {
        LinearLayout row = new LinearLayout(activity);
        row.setGravity(Gravity.CENTER);
        row.setImportantForAccessibility(View.IMPORTANT_FOR_ACCESSIBILITY_NO_HIDE_DESCENDANTS);
        paper.addView(row, new LinearLayout.LayoutParams(-1, dp(22)));
        for (int i = 0; i < 5; i++) {
            View ring = new View(activity);
            ring.setBackground(shape(BRAZIL_GREEN, 8, BRAZIL_YELLOW));
            var size = new LinearLayout.LayoutParams(dp(9), dp(17));
            size.setMargins(dp(10), 0, dp(10), 0);
            row.addView(ring, size);
        }
    }

    private void openNotebook() {
        notebook.show();
        var window = notebook.getWindow();
        if (window != null) {
            var screen = activity.getWindowManager().getCurrentWindowMetrics().getBounds();
            window.setBackgroundDrawable(new ColorDrawable(Color.TRANSPARENT));
            window.setLayout(Math.min(screen.width() - dp(28), dp(520)),
                    Math.min((int) (screen.height() * .78), dp(700)));
            window.setSoftInputMode(WindowManager.LayoutParams.SOFT_INPUT_ADJUST_RESIZE
                    | WindowManager.LayoutParams.SOFT_INPUT_STATE_ALWAYS_HIDDEN);
        }
        if (translation == null) start();
    }

    void destroy() {
        if (notebook.isShowing()) notebook.dismiss();
        else close();
    }

    private Switch control(LinearLayout panel, String label, boolean enabled) {
        Switch control = new Switch(activity);
        control.setText(label);
        control.setChecked(enabled);
        panel.addView(control);
        return control;
    }

    private SeekBar volume(LinearLayout panel, String label, int value) {
        TextView text = new TextView(activity);
        text.setText(label);
        panel.addView(text);
        SeekBar slider = new SeekBar(activity);
        slider.setMax(100);
        slider.setProgress(value);
        slider.setContentDescription(label);
        slider.setOnSeekBarChangeListener(new SeekBar.OnSeekBarChangeListener() {
            public void onProgressChanged(SeekBar bar, int v, boolean user) { setVolume(); }
            public void onStartTrackingTouch(SeekBar bar) {}
            public void onStopTrackingTouch(SeekBar bar) {}
        });
        panel.addView(slider);
        return slider;
    }

    private void setVolume() {
        if (attached != null) attached.mix().volume(ambient.getProgress()/100f, translated.getProgress()/100f);
    }

    private void eventOptions() {
        if (translation != null) {
            translation.eventOptions(events.isChecked(), eventThreshold.getProgress() / 100f);
        }
    }

    private void start() {
        String code = codes[language.getSelectedItemPosition()];
        var mode = recognitionMode.getSelectedItemPosition() == 1
            ? DeviceLanguage.LiveMode.ONLINE : DeviceLanguage.LiveMode.OFFLINE;
        try { DeviceLanguage.checkLive(activity, code, mode); }
        catch (java.io.IOException error) { showStatus(error.getMessage()); return; }
        attached = ListeningService.currentSession();
        if (attached == null) { showStatus("Attiva prima Ascolta con le cuffie."); return; }
        translating = !code.equals("it");
        for (Object anchor : untranslated.values()) transcript.getText().removeSpan(anchor);
        untranslated.clear();
        if (translating && speech.isChecked()) voice = new ItalianVoice(activity);
        translation = new AmbientTranslation(activity, code, this::show, this::showStatus,
            true, translating, events.isChecked(), eventThreshold.getProgress() / 100f, mode);
        attached.translation(translation);
        updateRemote();
        setVolume();
        language.setEnabled(false);
        recognitionMode.setEnabled(false);
        live.setText("Ferma");
        showStatus(mode == DeviceLanguage.LiveMode.ONLINE
            ? "In ascolto · online. L’audio può essere inviato al servizio Android."
            : "In ascolto · offline");
    }

    private void show(AmbientTranslation.Segment entry) {
        if (entry.event()) {
            showStatus(entry.original());
            return;
        }
        if (entry.original().isBlank()) return;
        if (entry.provisional()) {
            interim.setText(entry.original());
            interim.setVisibility(View.VISIBLE);
            return;
        }
        // A late translation for an older entry must not erase the active partial.
        if (entry.italian().isEmpty()) {
            interim.setText("");
            interim.setVisibility(View.GONE);
        }
        appendSpeech(entry);
        ListeningSession target = attached;
        if (!entry.provisional() && speech.isChecked() && voice != null && !entry.italian().isEmpty()
                && !voice.speak(entry.italian(), pcm -> activity.runOnUiThread(() -> {
                    if (target != attached || !speech.isChecked()) return;
                    if (pcm != null) target.mix().play(pcm);
                    else showStatus("Voce italiana non disponibile");
                }))) showStatus("Voce italiana occupata o non installata");
    }

    private void appendSpeech(AmbientTranslation.Segment entry) {
        var text = transcript.getText();
        boolean translate = translating && !entry.spokenItalian();
        if (entry.italian().isEmpty()) {
            if (text.length() != 0) text.append("\n\n");
            boolean follow = !transcript.hasFocus() ||
                (transcript.getSelectionStart() == transcript.getSelectionEnd()
                    && transcript.getSelectionEnd() >= text.length() - 2);
            text.append(android.text.BidiFormatter.getInstance().unicodeWrap(entry.original()));
            if (follow) transcript.setSelection(text.length());
            if (translate) {
                Object anchor = new Object();
                int end = text.length();
                text.setSpan(anchor, end, end, Spannable.SPAN_MARK_MARK);
                untranslated.put(entry.number(), anchor);
            }
            return;
        }
        Object anchor = untranslated.remove(entry.number());
        int position = anchor == null ? -1 : text.getSpanStart(anchor);
        if (anchor != null) text.removeSpan(anchor);
        if (position < 0 || text.length() == 0) {
            if (text.length() != 0) text.append("\n\n");
            text.append("Italiano: ").append(entry.italian());
        } else {
            text.insert(position, "\nItaliano: " + entry.italian());
        }
    }

    private void showStatus(String message) {
        if (message == null || TextUtils.equals(message, status.getText())) return;
        status.setText(message);
        panelStatus.setText(message);
    }

    void remoteAudio(short[] pcm) {
        if (remoteTranslation != null) remoteTranslation.capture(pcm,pcm.length);
    }

    private void updateRemote() {
        if (remoteTranslation != null) remoteTranslation.close();
        remoteTranslation = null;
        if (remote.isChecked() && translation != null && translating) {
            remoteTranslation = new AmbientTranslation(activity,codes[language.getSelectedItemPosition()],entry->{
                remoteTranscript.setText("COMUNICAZIONE REMOTA\nOriginale\n"+entry.original()+
                    (entry.italian().isBlank() ? "" : "\nItaliano\n" + entry.italian()));
                if (voice != null && speech.isChecked() && !entry.italian().isBlank()) {
                    ListeningSession target=attached;
                    voice.speak(entry.italian(),pcm->activity.runOnUiThread(()->{
                        if(pcm!=null&&target==attached&&remote.isChecked()&&speech.isChecked())target.mix().play(pcm);
                    }));
                }
            },status::setText);
        }
    }

    void listeningChanged(boolean busy) {
        if (!busy && translation != null) close();
    }

    @Override public void close() {
        if (attached != null) {
            attached.translation(null);
            attached.mix().clear();
            attached.mix().volume(1, .35f);
        }
        if (translation != null) translation.close();
        translation = null;
        updateRemote();
        if (voice != null) voice.close();
        voice = null;
        attached = null;
        language.setEnabled(true);
        recognitionMode.setEnabled(true);
        live.setText("Avvia");
        interim.setText("");
        interim.setVisibility(View.GONE);
        showStatus("Ambiente LIVE fermo");
    }
}

