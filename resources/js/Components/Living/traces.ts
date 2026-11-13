/**
 * The two monitor waveforms the vitals panel draws (LivingTrace.vue), as pure
 * functions of the phase 0..1 within one beat or one breath.
 *
 * The ECG shape is illustrative — a P wave, a QRS complex and a T wave at
 * textbook proportions — not a recording of any lead.
 */

export function ecgAt(p: number): number {
  const g = (centre: number, spread: number): number => Math.exp(-(((p - centre) / spread) ** 2))
  return (
    0.12 * g(0.1, 0.025) -
    0.1 * g(0.19, 0.008) +
    g(0.21, 0.011) -
    0.24 * g(0.235, 0.01) +
    0.28 * g(0.45, 0.05)
  )
}

/** An active inhale over 40 % of the cycle, then a passive exponential exhale. */
export function breathAt(p: number): number {
  if (p < 0.4) return (1 - Math.cos((Math.PI * p) / 0.4)) / 2
  return Math.exp(-(p - 0.4) * 7)
}
