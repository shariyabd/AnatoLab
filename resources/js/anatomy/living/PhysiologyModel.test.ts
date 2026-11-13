import { describe, expect, it } from 'vitest'
import { PhysiologyModel, BLADDER_FIRST_URGE_ML, SUBSTEP_S } from './PhysiologyModel'
import { LIVING_EVENT_KEYS } from './events'
import {
  breathInflation,
  cardiacContraction,
  cardiacPhaseAt,
  cardiacTiming,
  inspiratoryFraction,
} from './curves'
import type { LivingEvent, LivingEventKey } from './types'

/** Steps `seconds` in one-second chunks, collecting every event. */
function run(model: PhysiologyModel, seconds: number, chunk = 1): LivingEvent[] {
  const events: LivingEvent[] = []
  for (let t = 0; t < seconds; t += chunk) {
    model.step(chunk)
    events.push(...model.drainEvents())
  }
  return events
}

/** Seconds of fast clock per metabolic minute at the default scale (30). */
const PER_MINUTE = 2

function keys(events: readonly LivingEvent[]): LivingEventKey[] {
  return events.map((event) => event.key)
}

function indexOf(events: readonly LivingEvent[], key: LivingEventKey): number {
  return events.findIndex((event) => event.key === key)
}

describe('PhysiologyModel — resting ranges', () => {
  it('starts and stays at the textbook resting values', () => {
    const model = new PhysiologyModel()
    run(model, 120)
    const v = model.snapshot()
    expect(v.scenario).toBe('rest')
    expect(v.heartRate).toBeGreaterThan(68)
    expect(v.heartRate).toBeLessThan(72)
    expect(v.respiratoryRate).toBeCloseTo(14, 0)
    expect(v.systolic).toBeCloseTo(118, 0)
    expect(v.diastolic).toBeCloseTo(76, 0)
    expect(v.spo2).toBeCloseTo(98, 0)
    expect(v.coreTemperature).toBeCloseTo(37, 1)
    expect(v.glucose).toBeGreaterThan(85)
    expect(v.glucose).toBeLessThan(95)
    expect(v.insulin).toBeCloseTo(8, 0)
    expect(v.cardiacOutput).toBeGreaterThan(4.5)
    expect(v.cardiacOutput).toBeLessThan(5.5)
    expect(v.meanArterialPressure).toBeCloseTo(76 + (118 - 76) / 3, 0)
  })

  it('reports phases in 0..1 and names them consistently with the waveform', () => {
    const model = new PhysiologyModel()
    for (let i = 0; i < 200; i++) {
      model.step(0.037)
      const v = model.snapshot()
      expect(v.beatPhase).toBeGreaterThanOrEqual(0)
      expect(v.beatPhase).toBeLessThan(1)
      expect(v.breathPhase).toBeGreaterThanOrEqual(0)
      expect(v.breathPhase).toBeLessThan(1)
      expect(v.breathing).toBe(
        v.breathPhase < inspiratoryFraction(v.respiratoryRate) ? 'inhale' : 'exhale',
      )
    }
  })
})

describe('PhysiologyModel — determinism', () => {
  it('produces identical state and events for identical input', () => {
    const script = (model: PhysiologyModel): LivingEvent[] => {
      const events = run(model, 30, 0.35)
      model.setScenario('run')
      events.push(...run(model, 60, 0.35))
      model.setScenario('eat')
      events.push(...run(model, 90, 0.35))
      return events
    }
    const a = new PhysiologyModel()
    const b = new PhysiologyModel()
    expect(script(a)).toEqual(script(b))
    expect(a.snapshot()).toEqual(b.snapshot())
  })

  it('does not depend on how the time is chopped into frames', () => {
    const coarse = new PhysiologyModel({ scenario: 'run' })
    const fine = new PhysiologyModel({ scenario: 'run' })
    coarse.step(20)
    for (let i = 0; i < 1000; i++) fine.step(SUBSTEP_S)
    const c = coarse.snapshot()
    const f = fine.snapshot()
    expect(c.heartRate).toBeCloseTo(f.heartRate, 4)
    expect(c.beatPhase).toBeCloseTo(f.beatPhase, 3)
    expect(c.glucose).toBeCloseTo(f.glucose, 4)
  })

  it('ignores non-finite and non-positive steps', () => {
    const model = new PhysiologyModel()
    const before = model.snapshot()
    model.step(Number.NaN)
    model.step(-1)
    model.step(0)
    expect(model.snapshot()).toEqual(before)
  })
})

describe('PhysiologyModel — scenario transitions', () => {
  it('climbs smoothly to a run: no jumps, ~160 bpm, ~35 breaths, adrenaline up', () => {
    const model = new PhysiologyModel()
    model.setScenario('run')
    let previous = model.heartRate
    for (let s = 0; s < 150; s++) {
      model.step(1)
      const hr = model.heartRate
      expect(hr).toBeGreaterThanOrEqual(previous - 1e-9)
      // A first-order lag with τ = 12 s never moves more than ~8 % of the gap per second.
      expect(hr - previous).toBeLessThan(8)
      previous = hr
    }
    const v = model.snapshot()
    expect(v.heartRate).toBeGreaterThan(150)
    expect(v.heartRate).toBeLessThanOrEqual(160)
    expect(v.respiratoryRate).toBeGreaterThan(33)
    expect(v.adrenaline).toBeGreaterThan(300)
    expect(v.systolic).toBeGreaterThan(160)
    expect(v.diastolic).toBeGreaterThan(70)
    expect(v.diastolic).toBeLessThan(85)
    expect(v.cardiacOutput).toBeGreaterThan(15)
    expect(v.tidalVolume).toBeGreaterThan(1800)
  })

  it('recovers more slowly than it rises', () => {
    const model = new PhysiologyModel({ scenario: 'run' })
    model.setScenario('rest')
    model.step(12)
    const recovered = 160 - model.heartRate
    const rising = new PhysiologyModel()
    rising.setScenario('run')
    rising.step(12)
    const risen = rising.heartRate - 70
    expect(recovered).toBeLessThan(risen)
  })

  it('sleeps at ~55 bpm and ~12 breaths per minute', () => {
    const model = new PhysiologyModel()
    model.setScenario('sleep')
    run(model, 240)
    expect(model.heartRate).toBeCloseTo(55, 0)
    expect(model.respiratoryRate).toBeCloseTo(12, 0)
    expect(model.snapshot().systolic).toBeLessThan(110)
  })

  it('smoking dips SpO₂, raises heart rate, irritates the airway and makes the body cough', () => {
    const model = new PhysiologyModel()
    model.setScenario('smoking')
    const events = run(model, 90)
    const v = model.snapshot()
    expect(v.spo2).toBeLessThan(95.5)
    expect(v.heartRate).toBeGreaterThan(80)
    expect(v.airwayIrritation).toBeGreaterThan(0.7)
    const coughs = events.filter((e) => e.key === 'living.event.nerve.coughReflex')
    expect(coughs.length).toBeGreaterThanOrEqual(5)
    expect(coughs[0]).toMatchObject({ organ: 'lungs', target: 'brain', category: 'nerve' })
  })

  it('stress: the sympathetic chain fires, then adrenaline is released, and pressure rises', () => {
    const model = new PhysiologyModel()
    model.setScenario('stress')
    const events = run(model, 120)
    const sympathetic = indexOf(events, 'living.event.nerve.sympathetic')
    const adrenaline = indexOf(events, 'living.event.adrenalineReleased')
    expect(indexOf(events, 'living.event.scenarioChanged')).toBe(0)
    expect(sympathetic).toBeGreaterThan(0)
    expect(adrenaline).toBeGreaterThan(sympathetic)
    expect(events[adrenaline]).toMatchObject({ organ: 'adrenal-glands', target: 'heart' })
    const v = model.snapshot()
    expect(v.systolic).toBeGreaterThan(135)
    expect(v.diastolic).toBeGreaterThan(88)
    expect(v.glucose).toBeGreaterThan(95)
  })

  it('dehydration: faster heart, ADH released, urine output down', () => {
    const model = new PhysiologyModel()
    model.setScenario('dehydrated')
    const events = run(model, 30 * PER_MINUTE)
    const v = model.snapshot()
    expect(v.heartRate).toBeGreaterThan(90)
    expect(v.urineOutput).toBeLessThan(0.45)
    const adh = events.find((e) => e.key === 'living.event.adhReleased')
    expect(adh).toMatchObject({ organ: 'pituitary-gland', target: 'kidneys' })
  })

  it('running long enough heats the core and triggers sweating', () => {
    const model = new PhysiologyModel()
    model.setScenario('run')
    const events = run(model, 60 * PER_MINUTE)
    expect(model.coreTemperature).toBeGreaterThan(38)
    expect(keys(events)).toContain('living.event.temperature.sweating')
  })

  it('emits scenarioChanged only on a change', () => {
    const model = new PhysiologyModel()
    model.setScenario('rest')
    expect(model.drainEvents()).toHaveLength(0)
    model.setScenario('walk')
    expect(keys(model.drainEvents())).toEqual(['living.event.scenarioChanged'])
  })
})

describe('PhysiologyModel — a meal', () => {
  it('walks the digestion phases in order with their events', () => {
    const model = new PhysiologyModel()
    model.setScenario('eat')
    const events = run(model, 200 * PER_MINUTE)
    const digestion = events
      .filter((e) => e.category === 'digestion' || e.key === 'living.event.nerve.swallowReflex')
      .map((e) => e.key)
    expect(digestion).toEqual([
      'living.event.digestion.chewing',
      'living.event.nerve.swallowReflex',
      'living.event.digestion.swallow',
      'living.event.digestion.enteredStomach',
      'living.event.digestion.enteredSmallIntestine',
      'living.event.digestion.absorption',
      'living.event.digestion.complete',
    ])
    expect(model.digestionPhase).toBe('none')
  })

  it('peaks glucose 30–60 min after eating, then insulin peaks after it', () => {
    const model = new PhysiologyModel()
    model.setScenario('eat')
    let glucosePeak = { value: 0, minute: 0 }
    let insulinPeak = { value: 0, minute: 0 }
    for (let minute = 0; minute <= 180; minute += 0.5) {
      const v = model.snapshot()
      if (v.glucose > glucosePeak.value) glucosePeak = { value: v.glucose, minute }
      if (v.insulin > insulinPeak.value) insulinPeak = { value: v.insulin, minute }
      model.step(0.5 * PER_MINUTE)
    }
    expect(glucosePeak.minute).toBeGreaterThanOrEqual(25)
    expect(glucosePeak.minute).toBeLessThanOrEqual(60)
    expect(glucosePeak.value).toBeGreaterThan(125)
    expect(glucosePeak.value).toBeLessThan(180)
    expect(insulinPeak.minute).toBeGreaterThan(glucosePeak.minute)
    expect(insulinPeak.minute - glucosePeak.minute).toBeLessThanOrEqual(30)
    expect(insulinPeak.value).toBeGreaterThan(35)
    // Back near fasting within three hours.
    expect(model.glucose).toBeLessThan(100)
    expect(model.insulin).toBeLessThan(12)
  })

  it('orders the hormone events: food in stomach → insulin → glucose peak', () => {
    const model = new PhysiologyModel()
    model.setScenario('eat')
    const events = run(model, 90 * PER_MINUTE)
    const stomach = indexOf(events, 'living.event.digestion.enteredStomach')
    const insulin = indexOf(events, 'living.event.insulinReleased')
    const peak = indexOf(events, 'living.event.glucosePeak')
    expect(stomach).toBeGreaterThanOrEqual(0)
    expect(insulin).toBeGreaterThan(stomach)
    expect(peak).toBeGreaterThan(insulin)
    expect(events[insulin]).toMatchObject({ organ: 'pancreas', target: 'liver' })
  })

  it('carries on digesting through a change of scenario', () => {
    const model = new PhysiologyModel()
    model.setScenario('eat')
    run(model, 5 * PER_MINUTE)
    model.setScenario('walk')
    run(model, 5 * PER_MINUTE)
    expect(model.digestionPhase).toBe('stomach')
  })
})

describe('PhysiologyModel — kidneys and bladder', () => {
  it('fills the bladder from kidney output and signals the urge via a stretch impulse', () => {
    const model = new PhysiologyModel({ bladderVolume: 100 })
    const start = model.bladderVolume
    const events = run(model, 60 * PER_MINUTE)
    expect(model.bladderVolume).toBeGreaterThan(start + 50)
    const stretch = indexOf(events, 'living.event.nerve.bladderStretch')
    const urge = indexOf(events, 'living.event.bladder.firstUrge')
    expect(stretch).toBeGreaterThanOrEqual(0)
    expect(urge).toBe(stretch + 1)
    expect(Number(events[urge]?.params['volume'])).toBeGreaterThanOrEqual(BLADDER_FIRST_URGE_ML)
  })

  it('empties on request and re-arms the urge', () => {
    const model = new PhysiologyModel({ bladderVolume: 200 })
    model.emptyBladder()
    expect(model.bladderVolume).toBe(0)
    expect(keys(model.drainEvents())).toEqual(['living.event.bladder.emptied'])
    model.step(1)
    expect(model.bladderFraction).toBeGreaterThan(0)
  })

  it('fills more slowly when dehydrated', () => {
    const wet = new PhysiologyModel({ bladderVolume: 0 })
    const dry = new PhysiologyModel({ bladderVolume: 0, scenario: 'dehydrated' })
    wet.step(60 * PER_MINUTE)
    dry.step(60 * PER_MINUTE)
    expect(dry.bladderVolume).toBeLessThan(wet.bladderVolume * 0.5)
  })
})

describe('PhysiologyModel — events', () => {
  it('announces one heartbeat per interval, in cardiac order', () => {
    const model = new PhysiologyModel({ heartbeatEventInterval: 10 })
    const events = run(model, 61, 0.1).filter((e) => e.category === 'heartbeat')
    const groups = events.length / 3
    expect(groups).toBeGreaterThanOrEqual(5)
    expect(groups).toBeLessThanOrEqual(7)
    for (let i = 0; i < events.length; i += 3) {
      expect(events.slice(i, i + 3).map((e) => e.key)).toEqual([
        'living.event.heartbeat.atrialSystole',
        'living.event.heartbeat.ventricularSystole',
        'living.event.heartbeat.diastole',
      ])
      expect(events[i]?.params).toMatchObject({ organ: 'heart', bpm: 70 })
    }
  })

  it('throttles breath events and alternates them', () => {
    const model = new PhysiologyModel({ breathEventInterval: 6 })
    const events = run(model, 60, 0.1).filter((e) => e.category === 'breath')
    // 14 breaths in a minute; at most one inhale per 6 s.
    const inhales = events.filter((e) => e.key === 'living.event.breath.inhale')
    expect(inhales.length).toBeGreaterThanOrEqual(6)
    expect(inhales.length).toBeLessThanOrEqual(11)
    for (let i = 1; i < inhales.length; i++) {
      expect(inhales[i]!.time - inhales[i - 1]!.time).toBeGreaterThanOrEqual(6 - 1e-9)
    }
  })

  it('only ever emits documented keys, with their documented params', () => {
    const model = new PhysiologyModel()
    const events: LivingEvent[] = []
    for (const scenario of ['eat', 'run', 'smoking', 'stress', 'dehydrated', 'sleep'] as const) {
      model.setScenario(scenario)
      events.push(...run(model, 100 * PER_MINUTE, 2))
    }
    model.emptyBladder()
    events.push(...model.drainEvents())

    const seen = new Set<LivingEventKey>()
    for (const event of events) {
      const params = LIVING_EVENT_KEYS[event.key]
      expect(params, event.key).toBeDefined()
      for (const param of params)
        expect(event.params, `${event.key}.${param}`).toHaveProperty(param)
      seen.add(event.key)
    }
    // A long, varied day exercises nearly every key.
    expect(seen.size).toBeGreaterThanOrEqual(20)
  })

  it('stamps events in non-decreasing time order', () => {
    const model = new PhysiologyModel()
    model.setScenario('eat')
    const events = run(model, 60 * PER_MINUTE, 0.5)
    for (let i = 1; i < events.length; i++) {
      expect(events[i]!.time).toBeGreaterThanOrEqual(events[i - 1]!.time)
    }
  })
})

describe('cardiac and respiratory waveforms', () => {
  it('orders a beat atrial → ventricular → diastole and keeps diastole at speed', () => {
    for (const rate of [50, 70, 120, 180]) {
      const { atrial, ventricular } = cardiacTiming(rate)
      expect(cardiacPhaseAt(atrial / 2, rate)).toBe('atrialSystole')
      expect(cardiacPhaseAt(atrial + ventricular / 2, rate)).toBe('ventricularSystole')
      expect(cardiacPhaseAt(0.99, rate)).toBe('diastole')
    }
    // Systole shortens with rate, but less than the beat does.
    const slow = cardiacTiming(60)
    const fast = cardiacTiming(150)
    const slowSystoleS = (slow.ventricular * 60) / 60
    const fastSystoleS = (fast.ventricular * 60) / 150
    expect(fastSystoleS).toBeLessThan(slowSystoleS)
    expect(fastSystoleS / slowSystoleS).toBeGreaterThan(60 / 150)
  })

  it('contracts fast and relaxes slowly — not a sine', () => {
    const rate = 70
    const { atrial, ventricular } = cardiacTiming(rate)
    let peakAt = 0
    let peak = -1
    for (let i = 0; i <= 1000; i++) {
      const p = atrial + (ventricular * i) / 1000
      const c = cardiacContraction(p, rate)
      if (c > peak) {
        peak = c
        peakAt = i / 1000
      }
    }
    expect(peak).toBeCloseTo(1, 2)
    expect(peakAt).toBeLessThan(0.4)
    // Resting (relaxed) through late diastole.
    expect(cardiacContraction(0.97, rate)).toBeCloseTo(0, 2)
    // Rapid filling makes the ventricle momentarily larger than at rest.
    expect(cardiacContraction(atrial + ventricular + 0.05, rate)).toBeLessThan(0)
  })

  it('inhales actively and exhales passively', () => {
    const rate = 14
    const inhale = inspiratoryFraction(rate)
    expect(breathInflation(0, rate)).toBeCloseTo(0, 5)
    expect(breathInflation(inhale, rate)).toBeCloseTo(1, 2)
    // Passive exhale: most of the air is out by halfway through expiration.
    expect(breathInflation(inhale + (1 - inhale) * 0.5, rate)).toBeLessThan(0.2)
    expect(breathInflation(0.999, rate)).toBeLessThan(0.01)
  })
})
