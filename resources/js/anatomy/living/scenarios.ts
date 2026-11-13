/**
 * Scenario targets for the physiology model.
 *
 * Each scenario is a set of steady-state targets a healthy adult (70 kg,
 * resting) converges to; the model approaches them through first-order lags,
 * so switching scenario is a smooth transition, never a jump. Values are the
 * usual textbook figures (Guyton & Hall; ACSM exercise tables): rest 70 bpm,
 * 14 breaths/min, 118/76 mmHg, SpO₂ 98 %; a hard run near 160 bpm and 35
 * breaths/min with systolic pressure rising and diastolic barely moving; sleep
 * slows everything and nocturnal ADH cuts urine output.
 *
 * `labelKey` is an i18n key; the library never localises.
 */

import type { ScenarioKey } from './types'

export interface ScenarioTargets {
  readonly key: ScenarioKey
  readonly labelKey: string
  /** bpm */
  readonly heartRate: number
  /** breaths/min */
  readonly respiratoryRate: number
  /** mmHg */
  readonly systolic: number
  /** mmHg */
  readonly diastolic: number
  /** % */
  readonly spo2: number
  /** mL per beat */
  readonly strokeVolume: number
  /** mL per breath */
  readonly tidalVolume: number
  /** pg/mL */
  readonly adrenaline: number
  /** pg/mL */
  readonly adh: number
  /** °C */
  readonly coreTemperature: number
  /** mL/min */
  readonly urineOutput: number
  /** 0..1 */
  readonly airwayIrritation: number
  /** Extra peripheral glucose uptake by working muscle, mg/dL per min. */
  readonly muscleGlucoseUptake: number
}

export const SCENARIOS: Readonly<Record<ScenarioKey, ScenarioTargets>> = {
  rest: {
    key: 'rest',
    labelKey: 'living.scenario.rest',
    heartRate: 70,
    respiratoryRate: 14,
    systolic: 118,
    diastolic: 76,
    spo2: 98,
    strokeVolume: 70,
    tidalVolume: 500,
    adrenaline: 40,
    adh: 2,
    coreTemperature: 37,
    urineOutput: 1,
    airwayIrritation: 0,
    muscleGlucoseUptake: 0,
  },
  walk: {
    key: 'walk',
    labelKey: 'living.scenario.walk',
    heartRate: 100,
    respiratoryRate: 18,
    systolic: 132,
    diastolic: 78,
    spo2: 98,
    strokeVolume: 88,
    tidalVolume: 1000,
    adrenaline: 90,
    adh: 2.5,
    coreTemperature: 37.3,
    urineOutput: 0.9,
    airwayIrritation: 0,
    muscleGlucoseUptake: 0.25,
  },
  run: {
    key: 'run',
    labelKey: 'living.scenario.run',
    heartRate: 160,
    respiratoryRate: 35,
    systolic: 170,
    diastolic: 78,
    spo2: 97,
    strokeVolume: 110,
    tidalVolume: 2200,
    adrenaline: 420,
    adh: 5.5,
    coreTemperature: 38.4,
    urineOutput: 0.4,
    airwayIrritation: 0,
    muscleGlucoseUptake: 0.9,
  },
  eat: {
    key: 'eat',
    labelKey: 'living.scenario.eat',
    heartRate: 76,
    respiratoryRate: 14,
    systolic: 120,
    diastolic: 75,
    spo2: 98,
    strokeVolume: 74,
    tidalVolume: 500,
    adrenaline: 45,
    adh: 2,
    coreTemperature: 37.1,
    urineOutput: 1.1,
    airwayIrritation: 0,
    muscleGlucoseUptake: 0,
  },
  sleep: {
    key: 'sleep',
    labelKey: 'living.scenario.sleep',
    heartRate: 55,
    respiratoryRate: 12,
    systolic: 106,
    diastolic: 66,
    spo2: 96,
    strokeVolume: 68,
    tidalVolume: 450,
    adrenaline: 20,
    adh: 4,
    coreTemperature: 36.6,
    urineOutput: 0.5,
    airwayIrritation: 0,
    muscleGlucoseUptake: 0,
  },
  smoking: {
    key: 'smoking',
    labelKey: 'living.scenario.smoking',
    heartRate: 88,
    respiratoryRate: 17,
    systolic: 132,
    diastolic: 86,
    spo2: 94,
    strokeVolume: 68,
    tidalVolume: 550,
    adrenaline: 110,
    adh: 2.5,
    coreTemperature: 37,
    urineOutput: 0.9,
    airwayIrritation: 0.85,
    muscleGlucoseUptake: 0,
  },
  stress: {
    key: 'stress',
    labelKey: 'living.scenario.stress',
    heartRate: 98,
    respiratoryRate: 20,
    systolic: 142,
    diastolic: 92,
    spo2: 98,
    strokeVolume: 72,
    tidalVolume: 600,
    adrenaline: 230,
    adh: 3,
    coreTemperature: 37.2,
    urineOutput: 0.9,
    airwayIrritation: 0,
    muscleGlucoseUptake: 0,
  },
  dehydrated: {
    key: 'dehydrated',
    labelKey: 'living.scenario.dehydrated',
    heartRate: 94,
    respiratoryRate: 16,
    systolic: 108,
    diastolic: 72,
    spo2: 98,
    strokeVolume: 56,
    tidalVolume: 520,
    adrenaline: 70,
    adh: 9,
    coreTemperature: 37.5,
    urineOutput: 0.3,
    airwayIrritation: 0,
    muscleGlucoseUptake: 0,
  },
}

export const SCENARIO_KEYS: readonly ScenarioKey[] = [
  'rest',
  'walk',
  'run',
  'eat',
  'sleep',
  'smoking',
  'stress',
  'dehydrated',
]

export function isScenarioKey(value: unknown): value is ScenarioKey {
  return typeof value === 'string' && (SCENARIO_KEYS as readonly string[]).includes(value)
}

/** Playback speed bounds for `setSpeed`. */
export const MIN_SPEED = 0.25
export const MAX_SPEED = 8

export function clampSpeed(speed: number): number {
  if (!Number.isFinite(speed)) return 1
  return Math.min(MAX_SPEED, Math.max(MIN_SPEED, speed))
}
