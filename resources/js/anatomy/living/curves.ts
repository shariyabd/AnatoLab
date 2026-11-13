/**
 * Waveforms of the cardiac and respiratory cycles.
 *
 * Pure functions of a cycle phase (0..1) and a rate, shared by the physiology
 * model (which names the phase a heartbeat is in) and the effects (which turn
 * the same curve into a scale on the heart or the lungs). Neither is a sine: a
 * heart contracts fast and relaxes slowly, and a breath is an active inhale
 * followed by a passive, exponential exhale.
 */

import type { BreathDirection, CardiacPhase } from './types'

/** Resting cycle the durations below are quoted at (70 bpm). */
const REFERENCE_PERIOD_S = 60 / 70
/** Atrial systole ≈ 0.1 s and ventricular systole ≈ 0.3 s at 70 bpm. */
const ATRIAL_SYSTOLE_S = 0.1
const VENTRICULAR_SYSTOLE_S = 0.3
/** Systole never takes the whole beat, however fast the heart goes. */
const MAX_SYSTOLIC_FRACTION = 0.9

export interface CardiacTiming {
  /** Fraction of the beat spent in atrial systole (the beat starts there). */
  readonly atrial: number
  /** Fraction of the beat spent in ventricular systole, straight after. */
  readonly ventricular: number
}

/**
 * Systole shortens far less than the beat does as the rate climbs — diastole
 * absorbs most of it — so both durations scale with √period (the relation
 * Bazett's QT correction is built on), not with the period.
 */
export function cardiacTiming(heartRate: number): CardiacTiming {
  const { atrial, ventricular } = timing(heartRate)
  return { atrial, ventricular }
}

/**
 * The same, into a module-level scratch record: the model asks this ~50 times
 * per simulated second and the effects once per frame, so the hot path must
 * not allocate. Read the fields immediately; the next call overwrites them.
 */
const SCRATCH = { atrial: 0, ventricular: 0 }

function timing(heartRate: number): { atrial: number; ventricular: number } {
  const rate = Math.max(20, Math.min(240, heartRate))
  const period = 60 / rate
  const factor = Math.sqrt(period / REFERENCE_PERIOD_S)
  let atrial = (ATRIAL_SYSTOLE_S * factor) / period
  let ventricular = (VENTRICULAR_SYSTOLE_S * factor) / period
  const total = atrial + ventricular
  if (total > MAX_SYSTOLIC_FRACTION) {
    atrial *= MAX_SYSTOLIC_FRACTION / total
    ventricular *= MAX_SYSTOLIC_FRACTION / total
  }
  SCRATCH.atrial = atrial
  SCRATCH.ventricular = ventricular
  return SCRATCH
}

export function cardiacPhaseAt(phase: number, heartRate: number): CardiacPhase {
  const { atrial, ventricular } = timing(heartRate)
  const p = wrap01(phase)
  if (p < atrial) return 'atrialSystole'
  if (p < atrial + ventricular) return 'ventricularSystole'
  return 'diastole'
}

/**
 * How contracted the heart is, roughly -0.15..1: atrial kick (small), a fast
 * ventricular squeeze peaking a third of the way into systole and a slower
 * relaxation, then a slight overshoot during rapid early-diastolic filling.
 */
export function cardiacContraction(phase: number, heartRate: number): number {
  const { atrial, ventricular } = timing(heartRate)
  const p = wrap01(phase)

  if (p < atrial) {
    const s = Math.sin(Math.PI * (p / atrial))
    return 0.22 * s * s
  }

  if (p < atrial + ventricular) {
    const w = (p - atrial) / ventricular
    const peak = 0.3
    return w < peak ? smooth(w / peak) : 1 - smooth((w - peak) / (1 - peak))
  }

  const diastole = 1 - atrial - ventricular
  const w = diastole > 0 ? (p - atrial - ventricular) / diastole : 1
  return -0.15 * Math.sin(Math.PI * Math.min(1, w / 0.35))
}

/** Inspiratory fraction of the cycle: I:E ≈ 1:1.5 at rest, nearer 1:1.2 when panting. */
export function inspiratoryFraction(respiratoryRate: number): number {
  const t = Math.min(1, Math.max(0, (respiratoryRate - 12) / 28))
  return 0.4 + 0.05 * t
}

/** Lung inflation 0..1: an eased active inhale, then an exponential passive exhale. */
export function breathInflation(phase: number, respiratoryRate: number): number {
  const inhale = inspiratoryFraction(respiratoryRate)
  const p = wrap01(phase)
  if (p < inhale) return smooth(p / inhale)
  const w = (p - inhale) / (1 - inhale)
  const floor = Math.exp(-4)
  return (Math.exp(-4 * w) - floor) / (1 - floor)
}

export function breathDirectionAt(phase: number, respiratoryRate: number): BreathDirection {
  return wrap01(phase) < inspiratoryFraction(respiratoryRate) ? 'inhale' : 'exhale'
}

export function smooth(x: number): number {
  const t = Math.min(1, Math.max(0, x))
  return t * t * (3 - 2 * t)
}

export function wrap01(x: number): number {
  const r = x - Math.floor(x)
  return r >= 1 ? 0 : r
}
