/**
 * A small, deterministic model of a healthy adult in real time.
 *
 * Pure TypeScript: no three, no DOM, no clock of its own, no randomness. The
 * caller advances it with `step(dtSeconds)`; the same sequence of calls always
 * yields the same state and the same events, which is what lets the unit tests
 * pin ranges, transitions and event order exactly.
 *
 * ## Two clocks
 *
 * The heart and lungs run on the **fast clock** — simulated seconds, one per
 * real second at speed 1 — because a heartbeat has to look like a heartbeat.
 * Digestion, glucose, insulin, kidneys and temperature run on the **metabolic
 * clock**, `metabolicTimeScale` times faster (default 30), because a meal takes
 * hours and no student will watch that. Both are integrated on one fixed
 * substep (`SUBSTEP_S`), so results do not depend on the frame rate.
 *
 * ## Transitions
 *
 * Every vital approaches its scenario target through a first-order lag, with a
 * faster time constant up than down where physiology says so (heart rate rises
 * within seconds at the start of exercise and recovers over a minute). Nothing
 * ever jumps.
 *
 * ## Glucose
 *
 * A reduced Bergman minimal model: carbohydrate empties from the stomach into
 * the gut (first order), is absorbed into plasma, and is cleared by basal
 * uptake plus insulin action; insulin is secreted in proportion to the glucose
 * excess and acts through a remote compartment, which is what puts the insulin
 * peak 15–30 min after the glucose peak. Adrenaline raises hepatic output and
 * blunts secretion; working muscle takes glucose up.
 */

import { SCENARIOS } from './scenarios'
import { breathDirectionAt, breathInflation, cardiacPhaseAt, inspiratoryFraction } from './curves'
import type {
  CardiacPhase,
  DigestionPhase,
  LivingEvent,
  LivingEventCategory,
  LivingEventKey,
  LivingEventParams,
  PhysiologyOptions,
  ScenarioKey,
  VitalsSnapshot,
} from './types'

/** Fixed integration step on the fast clock, seconds. */
export const SUBSTEP_S = 0.02

/** Metabolic minutes each digestion phase lasts (the meal's timeline). */
export const DIGESTION_DURATIONS: Readonly<Record<Exclude<DigestionPhase, 'none'>, number>> = {
  chewing: 1,
  // A real swallow takes some 8 seconds; on the 30× metabolic clock that is a
  // blink, so the bolus is given 1.5 minutes (3 s on screen at 1×) to be seen
  // travelling down the oesophagus.
  swallowing: 1.5,
  stomach: 25,
  smallIntestine: 30,
  absorption: 90,
}

const DIGESTION_ORDER: readonly Exclude<DigestionPhase, 'none'>[] = [
  'chewing',
  'swallowing',
  'stomach',
  'smallIntestine',
  'absorption',
]

/** Bladder: first sensation ~150 mL, strong desire ~350 mL, working capacity 500 mL. */
export const BLADDER_FIRST_URGE_ML = 150
export const BLADDER_STRONG_URGE_ML = 350
export const BLADDER_CAPACITY_ML = 500
const BLADDER_MAX_ML = 650

const GLUCOSE_BASAL = 90
const INSULIN_BASAL = 8

/** Hysteresis thresholds for the hormone release events. */
const INSULIN_RELEASE = 25
const INSULIN_RESET = 15
const ADRENALINE_RELEASE = 150
const ADRENALINE_RESET = 100
const ADH_RELEASE = 5
const ADH_RESET = 3.5
const SWEAT_ON = 37.8
const SWEAT_OFF = 37.5
/** Irritation-seconds between two coughs (≈ 10 s at full smoking irritation). */
const COUGH_DOSE = 9

// First-order time constants, fast clock (seconds).
const TAU_HR_UP = 12
const TAU_HR_DOWN = 35
const TAU_RR = 10
const TAU_BP = 25
const TAU_SPO2_UP = 20
const TAU_SPO2_DOWN = 12
const TAU_SV = 15
const TAU_VT = 8
const TAU_ADRENALINE_UP = 8
const TAU_ADRENALINE_DOWN = 90
const TAU_IRRITATION_UP = 6
const TAU_IRRITATION_DOWN = 120
// Metabolic clock (minutes).
const TAU_TEMPERATURE = 6
const TAU_URINE = 10
const TAU_ADH = 4

// Glucose model, per metabolic minute.
const K_EMPTY = 1 / 35
const K_ABSORB = 1 / 15
const GLUCOSE_VOLUME_DL = 200
const P1 = 0.025
const P2 = 0.04
const P3 = 4.5e-5
const INSULIN_CLEARANCE = 0.12
const INSULIN_GAIN = 0.1
const HEPATIC_ADRENALINE_GAIN = 0.003
const COUNTER_REGULATION = 0.05

export class PhysiologyModel {
  readonly #timeScale: number
  readonly #heartbeatInterval: number
  readonly #breathInterval: number
  readonly #mealCarbs: number

  #scenario: ScenarioKey
  #time = 0
  #metabolic = 0
  #accumulator = 0

  #heartRate: number
  #respiratoryRate: number
  #systolic: number
  #diastolic: number
  #spo2: number
  #strokeVolume: number
  #tidalVolume: number
  #adrenaline: number
  #adh: number
  #temperature: number
  #urine: number
  #irritation: number

  #glucose = GLUCOSE_BASAL
  /** Carbohydrate being chewed or swallowed, not yet in the stomach. */
  #pendingCarbs = 0
  #insulin = INSULIN_BASAL
  #insulinAction = 0
  #stomachCarbs = 0
  #gutCarbs = 0

  #digestion: DigestionPhase = 'none'
  #digestionElapsed = 0
  #glucosePeakPending = false
  #previousGlucose = GLUCOSE_BASAL

  #bladder: number

  #beatPhase = 0
  #breathPhase = 0
  /** Starts "before" the first beat and breath, so both are announced from t = 0. */
  #cardiacPhase: CardiacPhase = 'diastole'
  #breathing: 'inhale' | 'exhale' = 'exhale'
  #announceBeat = true
  #lastBeatAnnounce = Number.NEGATIVE_INFINITY
  #lastInhaleEvent = Number.NEGATIVE_INFINITY
  #lastExhaleEvent = Number.NEGATIVE_INFINITY

  #insulinArmed = true
  #adrenalineArmed = true
  #adhArmed = true
  #sweatArmed = true
  #firstUrgeArmed = true
  #strongUrgeArmed = true
  #coughDose = 0

  #events: LivingEvent[] = []

  constructor(options: PhysiologyOptions = {}) {
    this.#timeScale = positiveOr(options.metabolicTimeScale, 30)
    this.#heartbeatInterval = positiveOr(options.heartbeatEventInterval, 10)
    this.#breathInterval = positiveOr(options.breathEventInterval, 6)
    this.#mealCarbs = positiveOr(options.mealCarbs, 60)
    this.#bladder = Math.min(BLADDER_MAX_ML, Math.max(0, options.bladderVolume ?? 120))
    if (this.#bladder >= BLADDER_FIRST_URGE_ML) this.#firstUrgeArmed = false
    if (this.#bladder >= BLADDER_STRONG_URGE_ML) this.#strongUrgeArmed = false

    const scenario = options.scenario ?? 'rest'
    const target = SCENARIOS[scenario]
    this.#scenario = scenario
    // Start *at* the targets: a body is never found at zero.
    this.#heartRate = target.heartRate
    this.#respiratoryRate = target.respiratoryRate
    this.#systolic = target.systolic
    this.#diastolic = target.diastolic
    this.#spo2 = target.spo2
    this.#strokeVolume = target.strokeVolume
    this.#tidalVolume = target.tidalVolume
    this.#adrenaline = target.adrenaline
    this.#adh = target.adh
    this.#temperature = target.coreTemperature
    this.#urine = target.urineOutput
    this.#irritation = target.airwayIrritation
    // Already-high hormones at construction are not a "release" event.
    this.#adrenalineArmed = this.#adrenaline < ADRENALINE_RELEASE
    this.#adhArmed = this.#adh < ADH_RELEASE
    this.#sweatArmed = this.#temperature < SWEAT_ON

    if (scenario === 'eat') this.startMeal()
  }

  // ---------------------------------------------------------------- control

  get scenario(): ScenarioKey {
    return this.#scenario
  }

  /**
   * Switches the targets. `eat` also starts a meal unless one is already on
   * its way; a meal in progress carries on through any later scenario.
   */
  setScenario(scenario: ScenarioKey): void {
    if (SCENARIOS[scenario] === undefined) return
    if (scenario !== this.#scenario) {
      this.#scenario = scenario
      this.#emit('living.event.scenarioChanged', 'scenario', { scenario })
      if (SCENARIOS[scenario].adrenaline >= ADRENALINE_RELEASE) {
        // The sympathetic chain fires first; the adrenal medulla answers.
        this.#emit('living.event.nerve.sympathetic', 'nerve', {
          organ: 'spinal-cord',
          target: 'adrenal-glands',
        })
      }
    }
    if (scenario === 'eat') this.startMeal()
  }

  /** Starts a meal at the chewing phase. Ignored while one is being chewed or swallowed. */
  startMeal(carbs: number = this.#mealCarbs): void {
    if (this.#digestion === 'chewing' || this.#digestion === 'swallowing') return
    if (this.#digestion === 'stomach' || this.#digestion === 'smallIntestine') {
      // Still digesting the last one: add to what is waiting in the stomach.
      this.#stomachCarbs += Math.max(0, carbs)
      return
    }
    this.#pendingCarbs = Math.max(0, carbs)
    this.#enterDigestion('chewing')
  }

  emptyBladder(): void {
    const volume = Math.round(this.#bladder)
    this.#bladder = 0
    this.#firstUrgeArmed = true
    this.#strongUrgeArmed = true
    this.#emit('living.event.bladder.emptied', 'urinary', { organ: 'urinary-bladder', volume })
  }

  /** Advances the model by `dtSeconds` of simulated (fast-clock) time. */
  step(dtSeconds: number): void {
    if (!Number.isFinite(dtSeconds) || dtSeconds <= 0) return
    this.#accumulator += dtSeconds
    while (this.#accumulator >= SUBSTEP_S) {
      this.#accumulator -= SUBSTEP_S
      this.#substep(SUBSTEP_S)
    }
  }

  /** Every event since the last drain, oldest first. */
  drainEvents(): readonly LivingEvent[] {
    if (this.#events.length === 0) return EMPTY
    const events = this.#events
    this.#events = []
    return events
  }

  // ------------------------------------------------------------- read-outs

  /** Simulated fast-clock seconds, including the part of a substep not yet integrated. */
  get time(): number {
    return this.#time + this.#accumulator
  }

  get metabolicMinutes(): number {
    return this.#metabolic
  }

  get heartRate(): number {
    return this.#heartRate
  }

  get respiratoryRate(): number {
    return this.#respiratoryRate
  }

  /** Heartbeat phase, extrapolated through the un-integrated remainder for smooth animation. */
  get beatPhase(): number {
    return wrap(this.#beatPhase + (this.#effectiveHeartRate() / 60) * this.#accumulator)
  }

  get breathPhase(): number {
    return wrap(this.#breathPhase + (this.#respiratoryRate / 60) * this.#accumulator)
  }

  /** L/min. */
  get cardiacOutput(): number {
    return (this.#heartRate * this.#strokeVolume) / 1000
  }

  get tidalVolume(): number {
    return this.#tidalVolume
  }

  get adrenaline(): number {
    return this.#adrenaline
  }

  get airwayIrritation(): number {
    return this.#irritation
  }

  get digestionPhase(): DigestionPhase {
    return this.#digestion
  }

  get digestionProgress(): number {
    if (this.#digestion === 'none') return 0
    return Math.min(1, this.#digestionElapsed / DIGESTION_DURATIONS[this.#digestion])
  }

  get bladderVolume(): number {
    return this.#bladder
  }

  get bladderFraction(): number {
    return Math.min(1.3, this.#bladder / BLADDER_CAPACITY_ML)
  }

  get urineOutput(): number {
    return this.#urine
  }

  get glucose(): number {
    return this.#glucose
  }

  get insulin(): number {
    return this.#insulin
  }

  get coreTemperature(): number {
    return this.#temperature
  }

  snapshot(): VitalsSnapshot {
    const beatPhase = this.beatPhase
    const breathPhase = this.breathPhase
    return {
      time: this.time,
      metabolicMinutes: this.#metabolic,
      scenario: this.#scenario,
      heartRate: this.#heartRate,
      respiratoryRate: this.#respiratoryRate,
      systolic: this.#systolic,
      diastolic: this.#diastolic,
      meanArterialPressure: this.#diastolic + (this.#systolic - this.#diastolic) / 3,
      spo2: this.#spo2,
      glucose: this.#glucose,
      insulin: this.#insulin,
      adrenaline: this.#adrenaline,
      adh: this.#adh,
      coreTemperature: this.#temperature,
      cardiacOutput: this.cardiacOutput,
      strokeVolume: this.#strokeVolume,
      tidalVolume: this.#tidalVolume,
      digestionPhase: this.#digestion,
      digestionProgress: this.digestionProgress,
      bladderVolume: this.#bladder,
      bladderFraction: this.bladderFraction,
      urineOutput: this.#urine,
      airwayIrritation: this.#irritation,
      beatPhase,
      cardiacPhase: cardiacPhaseAt(beatPhase, this.#effectiveHeartRate()),
      breathPhase,
      breathing: breathDirectionAt(breathPhase, this.#respiratoryRate),
    }
  }

  // ------------------------------------------------------------- internals

  #substep(h: number): void {
    const target = SCENARIOS[this.#scenario]
    const hm = (h * this.#timeScale) / 60
    const digesting = this.#digestion === 'stomach' || this.#digestion === 'smallIntestine'

    // --- fast clock: haemodynamics and breathing
    const hrTarget = target.heartRate + (digesting ? 4 : 0)
    this.#heartRate = lagAsym(this.#heartRate, hrTarget, h, TAU_HR_UP, TAU_HR_DOWN)
    this.#respiratoryRate = lag(this.#respiratoryRate, target.respiratoryRate, h, TAU_RR)
    this.#systolic = lag(this.#systolic, target.systolic, h, TAU_BP)
    this.#diastolic = lag(this.#diastolic, target.diastolic, h, TAU_BP)
    this.#spo2 = lagAsym(this.#spo2, target.spo2, h, TAU_SPO2_UP, TAU_SPO2_DOWN)
    this.#strokeVolume = lag(
      this.#strokeVolume,
      target.strokeVolume + (digesting ? 4 : 0),
      h,
      TAU_SV,
    )
    this.#tidalVolume = lag(this.#tidalVolume, target.tidalVolume, h, TAU_VT)
    this.#adrenaline = lagAsym(
      this.#adrenaline,
      target.adrenaline,
      h,
      TAU_ADRENALINE_UP,
      TAU_ADRENALINE_DOWN,
    )
    this.#irritation = lagAsym(
      this.#irritation,
      target.airwayIrritation,
      h,
      TAU_IRRITATION_UP,
      TAU_IRRITATION_DOWN,
    )

    this.#advanceBeat(h)
    this.#advanceBreath(h)
    this.#checkCough(h)

    // --- metabolic clock
    this.#temperature = lag(this.#temperature, target.coreTemperature, hm, TAU_TEMPERATURE)
    this.#adh = lag(this.#adh, target.adh, hm, TAU_ADH)
    this.#urine = lag(this.#urine, target.urineOutput, hm, TAU_URINE)
    this.#advanceDigestion(hm)
    this.#advanceGlucose(hm, target.muscleGlucoseUptake)
    this.#advanceBladder(hm)

    this.#time += h
    this.#metabolic += hm

    this.#checkThresholds()
  }

  /** Heart rate including respiratory sinus arrhythmia: faster on the in-breath, at rest only. */
  #effectiveHeartRate(): number {
    const rsa = 0.06 * Math.max(0, 1 - (this.#heartRate - 60) / 60)
    const inflation = breathInflation(this.#breathPhase, this.#respiratoryRate)
    return this.#heartRate * (1 + rsa * (inflation - 0.5))
  }

  #advanceBeat(h: number): void {
    const rate = this.#effectiveHeartRate()
    let phase = this.#beatPhase + (rate / 60) * h
    if (phase >= 1) {
      phase -= Math.floor(phase)
      this.#announceBeat = this.#time + h - this.#lastBeatAnnounce >= this.#heartbeatInterval
    }
    this.#beatPhase = phase
    const next = cardiacPhaseAt(phase, rate)
    if (next === this.#cardiacPhase) return
    this.#cardiacPhase = next
    if (!this.#announceBeat) return

    const params = { organ: 'heart', bpm: Math.round(this.#heartRate) }
    if (next === 'atrialSystole') {
      this.#lastBeatAnnounce = this.#time + h
      this.#emit('living.event.heartbeat.atrialSystole', 'heartbeat', params)
    } else if (next === 'ventricularSystole') {
      this.#emit('living.event.heartbeat.ventricularSystole', 'heartbeat', params)
    } else {
      this.#emit('living.event.heartbeat.diastole', 'heartbeat', params)
      // One announced beat per interval: atrial → ventricular → diastole, then quiet.
      this.#announceBeat = false
    }
  }

  #advanceBreath(h: number): void {
    const rate = this.#respiratoryRate
    let phase = this.#breathPhase + (rate / 60) * h
    if (phase >= 1) phase -= Math.floor(phase)
    this.#breathPhase = phase
    const direction = phase < inspiratoryFraction(rate) ? 'inhale' : 'exhale'
    if (direction === this.#breathing) return
    this.#breathing = direction
    const now = this.#time + h
    const params = { organ: 'lungs', rate: Math.round(rate) }
    if (direction === 'inhale') {
      if (now - this.#lastInhaleEvent < this.#breathInterval) return
      this.#lastInhaleEvent = now
      this.#emit('living.event.breath.inhale', 'breath', params)
    } else {
      if (now - this.#lastExhaleEvent < this.#breathInterval) return
      this.#lastExhaleEvent = now
      this.#emit('living.event.breath.exhale', 'breath', params)
    }
  }

  #checkCough(h: number): void {
    if (this.#irritation < 0.4) {
      this.#coughDose = 0
      return
    }
    this.#coughDose += this.#irritation * h
    if (this.#coughDose < COUGH_DOSE) return
    this.#coughDose = 0
    this.#emit('living.event.nerve.coughReflex', 'nerve', { organ: 'lungs', target: 'brain' })
  }

  #enterDigestion(phase: DigestionPhase): void {
    this.#digestion = phase
    this.#digestionElapsed = 0
    switch (phase) {
      case 'chewing':
        this.#emit('living.event.digestion.chewing', 'digestion', { organ: 'tongue' })
        break
      case 'swallowing':
        this.#emit('living.event.nerve.swallowReflex', 'nerve', {
          organ: 'brain',
          target: 'esophagus',
        })
        this.#emit('living.event.digestion.swallow', 'digestion', { organ: 'esophagus' })
        break
      case 'stomach':
        this.#stomachCarbs += this.#pendingCarbs
        this.#pendingCarbs = 0
        this.#glucosePeakPending = true
        this.#emit('living.event.digestion.enteredStomach', 'digestion', { organ: 'stomach' })
        break
      case 'smallIntestine':
        this.#emit('living.event.digestion.enteredSmallIntestine', 'digestion', {
          organ: 'intestine',
        })
        break
      case 'absorption':
        this.#emit('living.event.digestion.absorption', 'digestion', {
          organ: 'intestine',
          target: 'liver',
          glucose: Math.round(this.#glucose),
        })
        break
      case 'none':
        this.#emit('living.event.digestion.complete', 'digestion', { organ: 'intestine' })
        break
    }
  }

  #advanceDigestion(hm: number): void {
    if (this.#digestion === 'none') return
    this.#digestionElapsed += hm
    if (this.#digestionElapsed < DIGESTION_DURATIONS[this.#digestion]) return
    const index = DIGESTION_ORDER.indexOf(this.#digestion)
    this.#enterDigestion(DIGESTION_ORDER[index + 1] ?? 'none')
  }

  #advanceGlucose(hm: number, muscleUptake: number): void {
    // Gastric emptying runs from the moment food reaches the stomach until the
    // stomach is empty, whatever phase the bolus animation is in.
    const emptied = K_EMPTY * this.#stomachCarbs * hm
    this.#stomachCarbs -= emptied
    const absorbed = K_ABSORB * this.#gutCarbs * hm
    this.#gutCarbs += emptied - absorbed
    // Absorbed grams, spread over the glucose distribution volume, in mg/dL.
    const appearance = (absorbed * 1000) / GLUCOSE_VOLUME_DL

    const g = this.#glucose
    const hepatic =
      HEPATIC_ADRENALINE_GAIN * Math.max(0, this.#adrenaline - 40) +
      COUNTER_REGULATION * Math.max(0, 80 - g)
    const uptake = muscleUptake * (g / GLUCOSE_BASAL)
    const dG = -P1 * (g - GLUCOSE_BASAL) - this.#insulinAction * g + hepatic - uptake

    const suppression = 1 / (1 + Math.max(0, this.#adrenaline - 40) / 150)
    const dI =
      -INSULIN_CLEARANCE * (this.#insulin - INSULIN_BASAL) +
      INSULIN_GAIN * Math.max(0, g - 95) * suppression
    const dX = -P2 * this.#insulinAction + P3 * (this.#insulin - INSULIN_BASAL)

    this.#previousGlucose = g
    this.#glucose = Math.max(40, g + dG * hm + appearance)
    this.#insulin = Math.max(2, this.#insulin + dI * hm)
    this.#insulinAction = Math.max(0, this.#insulinAction + dX * hm)
  }

  #advanceBladder(hm: number): void {
    this.#bladder = Math.min(BLADDER_MAX_ML, this.#bladder + this.#urine * hm)
  }

  #checkThresholds(): void {
    if (this.#glucosePeakPending && this.#glucose > 110 && this.#glucose < this.#previousGlucose) {
      this.#glucosePeakPending = false
      this.#emit('living.event.glucosePeak', 'hormone', {
        organ: 'liver',
        glucose: Math.round(this.#previousGlucose),
      })
    }

    if (this.#insulinArmed && this.#insulin >= INSULIN_RELEASE) {
      this.#insulinArmed = false
      this.#emit('living.event.insulinReleased', 'hormone', {
        organ: 'pancreas',
        target: 'liver',
        glucose: Math.round(this.#glucose),
      })
    } else if (!this.#insulinArmed && this.#insulin < INSULIN_RESET) {
      this.#insulinArmed = true
    }

    if (this.#adrenalineArmed && this.#adrenaline >= ADRENALINE_RELEASE) {
      this.#adrenalineArmed = false
      this.#emit('living.event.adrenalineReleased', 'hormone', {
        organ: 'adrenal-glands',
        target: 'heart',
        level: Math.round(this.#adrenaline),
      })
    } else if (!this.#adrenalineArmed && this.#adrenaline < ADRENALINE_RESET) {
      this.#adrenalineArmed = true
    }

    if (this.#adhArmed && this.#adh >= ADH_RELEASE) {
      this.#adhArmed = false
      this.#emit('living.event.adhReleased', 'hormone', {
        organ: 'pituitary-gland',
        target: 'kidneys',
        level: round1(this.#adh),
      })
    } else if (!this.#adhArmed && this.#adh < ADH_RESET) {
      this.#adhArmed = true
    }

    if (this.#sweatArmed && this.#temperature >= SWEAT_ON) {
      this.#sweatArmed = false
      this.#emit('living.event.temperature.sweating', 'temperature', {
        organ: 'skin',
        temperature: round1(this.#temperature),
      })
    } else if (!this.#sweatArmed && this.#temperature < SWEAT_OFF) {
      this.#sweatArmed = true
    }

    if (this.#firstUrgeArmed && this.#bladder >= BLADDER_FIRST_URGE_ML) {
      this.#firstUrgeArmed = false
      this.#emitBladder('living.event.bladder.firstUrge')
    }
    if (this.#strongUrgeArmed && this.#bladder >= BLADDER_STRONG_URGE_ML) {
      this.#strongUrgeArmed = false
      this.#emitBladder('living.event.bladder.strongUrge')
    }
  }

  #emitBladder(key: LivingEventKey): void {
    // Stretch receptors report up the spinal cord first; the urge is what the brain makes of it.
    this.#emit('living.event.nerve.bladderStretch', 'nerve', {
      organ: 'urinary-bladder',
      target: 'brain',
    })
    this.#emit(key, 'urinary', { organ: 'urinary-bladder', volume: Math.round(this.#bladder) })
  }

  #emit(key: LivingEventKey, category: LivingEventCategory, params: LivingEventParams): void {
    const organ = typeof params['organ'] === 'string' ? params['organ'] : undefined
    const target = typeof params['target'] === 'string' ? params['target'] : undefined
    this.#events.push({
      key,
      params,
      category,
      time: this.#time,
      ...(organ === undefined ? {} : { organ }),
      ...(target === undefined ? {} : { target }),
    })
  }
}

const EMPTY: readonly LivingEvent[] = Object.freeze([])

function lag(value: number, target: number, dt: number, tau: number): number {
  return value + (target - value) * (1 - Math.exp(-dt / tau))
}

function lagAsym(
  value: number,
  target: number,
  dt: number,
  tauUp: number,
  tauDown: number,
): number {
  return lag(value, target, dt, target > value ? tauUp : tauDown)
}

function wrap(x: number): number {
  return x - Math.floor(x)
}

function round1(x: number): number {
  return Math.round(x * 10) / 10
}

function positiveOr(value: number | undefined, fallback: number): number {
  return value !== undefined && Number.isFinite(value) && value > 0 ? value : fallback
}
