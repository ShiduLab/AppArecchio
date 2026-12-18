package org.shidulab.apparecchio;

/** Native port of the MiDiaFlow crossover and fader gain law. */
final class ThreeBand {
    static final int COUNT = 3;
    static final int LIMIT = 100; // Tenths of a fader unit.
    private final Crossover bass, aboveBass, mid, treble;
    private final double[] gains = {1, 1, 1};
    private final double[] targets = {1, 1, 1};
    private final double smoothing;
    private boolean configured;

    ThreeBand(int rate) {
        bass = new Crossover(rate, 250, false);
        aboveBass = new Crossover(rate, 250, true);
        mid = new Crossover(rate, 2500, false);
        treble = new Crossover(rate, 2500, true);
        smoothing = -Math.expm1(-1.0 / (rate * .012));
    }

    void configure(int[] controls) {
        for (int i = 0; i < COUNT; i++) {
            double value = Math.max(-LIMIT, Math.min(LIMIT, controls[i])) / 10.0;
            targets[i] = value <= 0 ? Math.pow(1 + value / 10, 2) : Math.pow(10, value / 20);
            if (!configured) gains[i] = targets[i];
        }
        configured = true;
    }

    double filter(double input) {
        for (int i = 0; i < COUNT; i++) gains[i] += (targets[i] - gains[i]) * smoothing;
        double upper = aboveBass.filter(input);
        return bass.filter(input) * gains[0] + mid.filter(upper) * gains[1]
                + treble.filter(upper) * gains[2];
    }

    private static final class Crossover {
        private final double b0, b1, a1, a2;
        private final Section first = new Section();
        private final Section second = new Section();

        Crossover(int rate, int hz, boolean highPass) {
            double omega = 2 * Math.PI * Math.min(hz, rate * .45) / rate;
            double cosine = Math.cos(omega);
            // Web Audio expresses low-pass and high-pass Q in decibels.
            double alpha = Math.sin(omega) / (2 * Math.pow(10, .707 / 20));
            double a0 = 1 + alpha;
            b0 = (1 + (highPass ? cosine : -cosine)) / (2 * a0);
            b1 = (highPass ? -2 : 2) * b0;
            a1 = -2 * cosine / a0;
            a2 = (1 - alpha) / a0;
        }

        double filter(double input) {
            return second.filter(first.filter(input));
        }

        private final class Section {
            private double s1, s2;

            double filter(double input) {
                double output = b0 * input + s1;
                s1 = b1 * input - a1 * output + s2;
                s2 = b0 * input - a2 * output;
                return output;
            }
        }
    }
}
