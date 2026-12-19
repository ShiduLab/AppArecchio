package org.shidulab.apparecchio;

import java.util.ArrayList;
import java.util.List;
import java.util.Locale;

final class LiveTranscript {
    private final List<String> committed = new ArrayList<>();
    private String provisional = "";

    String partial(String phrase) {
        provisional = fuller(provisional, phrase);
        return preview();
    }

    String segment(String phrase) {
        if (!phrase.isBlank()) {
            committed.add(fuller(provisional, phrase));
            provisional = "";
        }
        return preview();
    }

    String preview() {
        return join(String.join(" ", committed), provisional);
    }

    String finish(String phrase) {
        if (phrase.isBlank()) return preview();
        String prefix = String.join(" ", committed);
        if (prefix.isEmpty()) return fuller(provisional, phrase);
        String key = key(phrase);
        String prefixKey = key(prefix);
        if (key.equals(prefixKey) || key.startsWith(prefixKey + " ")) {
            return fuller(preview(), phrase);
        }
        return join(prefix, fuller(provisional, phrase));
    }

    private static String fuller(String earlier, String later) {
        if (later.isBlank() || count(earlier) > count(later)) return earlier;
        return later;
    }

    private static int count(String phrase) {
        return phrase.isBlank() ? 0 : phrase.split("\\s+").length;
    }

    private static String key(String phrase) {
        return phrase.toLowerCase(Locale.ROOT).replaceAll("[\\p{Punct}\\p{P}]", "")
            .replaceAll("\\s+", " ").trim();
    }

    private static String join(String first, String second) {
        if (first.isBlank()) return second;
        return second.isBlank() ? first : first + " " + second;
    }
}
