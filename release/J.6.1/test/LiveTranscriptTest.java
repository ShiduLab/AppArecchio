package org.shidulab.apparecchio;

public final class LiveTranscriptTest {
    public static void main(String[] args) {
        var text = new LiveTranscript();
        text.partial("questa frase deve rimanere visibile per intero");
        text.partial("questa frase");
        expect("questa frase deve rimanere visibile per intero", text.finish("questa frase"));
        text = new LiveTranscript();
        text.segment("Ci vediamo domani");
        text.partial("alle quattro davanti alla scuola");
        expect("Ci vediamo domani alle quattro davanti alla scuola", text.finish(""));
        text = new LiveTranscript();
        text.segment("sì");
        text.segment("sì");
        expect("sì sì", text.finish(""));
        text = new LiveTranscript();
        text.segment("Ci vediamo domani");
        text.partial("alle quattro");
        expect("Ci vediamo domani alle quattro.", text.finish("Ci vediamo domani alle quattro."));
        text = new LiveTranscript();
        text.segment("Ci vediamo domani");
        expect("Ci vediamo domani alle quattro", text.finish("alle quattro"));
        System.out.println("LiveTranscriptTest OK");
    }

    private static void expect(String expected, String actual) {
        if (!expected.equals(actual)) throw new AssertionError(expected + " != " + actual);
    }
}
