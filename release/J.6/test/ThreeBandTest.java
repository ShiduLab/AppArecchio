package org.shidulab.apparecchio;

final class ThreeBandTest {
    public static void main(String[] args) {
        int[] flat = new int[10];
        for (int rate : new int[]{16000, 44100, 48000}) {
            double[] tones = {50, 900, 6000};
            for (int i = 0; i < tones.length; i++) {
                double base = measure(rate, tones[i], new int[3], flat);
                int[] controls = new int[3];
                controls[i] = -100;
                check(measure(rate, tones[i], controls, flat) < base * .25, "band mute " + i);
                controls[i] = 100;
                check(measure(rate, tones[i], controls, flat) > base * 2, "band boost " + i);
            }
            int[] eq = flat.clone();
            eq[5] = 12;
            check(measure(rate, 1000, new int[3], eq) > measure(rate, 1000, new int[3], flat) * 3,
                    "EQ operates with all three controls reset");
            check(measure(rate, 1000, new int[]{-100, -100, -100}, eq) == 0, "all bands muted");
        }
        System.out.println("ThreeBandTest passed");
    }

    private static double measure(int rate, double hz, int[] controls, int[] eq) {
        BustaBanda dsp = new BustaBanda(rate);
        dsp.configure(eq, null, null, 0, 0, false, false, false, 0, controls);
        short[] samples = new short[rate];
        for (int i = 0; i < rate; i++) samples[i] = (short) (1200 * Math.sin(2 * Math.PI * hz * i / rate));
        dsp.process(samples, samples.length);
        double energy = 0;
        for (int i = rate / 2; i < rate; i++) energy += (double) samples[i] * samples[i];
        return Math.sqrt(energy / (rate / 2));
    }

    private static void check(boolean passed, String label) {
        if (!passed) throw new AssertionError(label);
    }
}
