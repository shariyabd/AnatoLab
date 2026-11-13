/**
 * Pure helpers for the Living Body page: how an event reads, which icon and
 * colour its channel gets, which events draw a communication arc, what an
 * organ is doing "right now", and the guided tours.
 *
 * No Vue, no viewer: everything takes a translator and plain data, so the
 * event-translation coverage test can run every key the library emits
 * through exactly the code the feed uses.
 */

import type {
  LivingEventChannel,
  LivingFeedEvent,
  LivingOrgan,
  LivingScenarioName,
  LivingVitals,
} from '@/types/living'

export type Translate = (key: string, params?: Record<string, string | number>) => string

export const SCENARIO_ORDER: readonly LivingScenarioName[] = [
  'rest',
  'walk',
  'run',
  'eat',
  'sleep',
  'smoking',
  'stress',
  'dehydrated',
]

export const SPEED_STEPS: readonly number[] = [0.25, 0.5, 1, 2, 4, 8]

/** Icon (Components/Atelier/iconPaths) and colour for each event channel. */
export const CHANNEL_STYLE: Readonly<Record<LivingEventChannel, { icon: string; color: string }>> =
  {
    scenario: { icon: 'sliders', color: '#e3a58f' },
    heartbeat: { icon: 'heart-pulse', color: '#ff6b5e' },
    breath: { icon: 'lungs', color: '#7cc4ff' },
    digestion: { icon: 'flame', color: '#f0b45a' },
    hormone: { icon: 'sparkles', color: '#f2c14e' },
    nerve: { icon: 'zap', color: '#ffd36b' },
    urinary: { icon: 'droplet', color: '#e6d26a' },
    temperature: { icon: 'sun', color: '#ff9a5a' },
  }

/**
 * The display name of an organ slug in the current language: the server's
 * translated row when the page has one, else the catalog's fallback list.
 */
export function organName(
  slug: string,
  organs: ReadonlyMap<string, Pick<LivingOrgan, 'name'>>,
  t: Translate,
): string {
  const row = organs.get(slug)
  if (row !== undefined) return row.name
  const key = `living.organ_names.${slug}`
  const fallback = t(key)
  return fallback === key ? slug.replace(/-/g, ' ') : fallback
}

/** Letters of each non-English UI language, to tell a translated name from an untranslated one. */
const SCRIPT: Readonly<Record<string, RegExp>> = { bn: /[\u0980-\u09FF]/ }

/**
 * A server name in the reader's language. Until an organ's Bangla row is
 * written, the server falls back to its English name; this swaps in the
 * glossary term from the catalog (`living.organ_names` / `system_names`) so a
 * Bangla page never mixes in English organ names.
 */
export function localName(
  serverName: string,
  catalogKey: string,
  t: Translate,
  locale: string,
): string {
  const script = SCRIPT[locale]
  if (script === undefined || script.test(serverName)) return serverName
  const fallback = t(catalogKey)
  return fallback === catalogKey ? serverName : fallback
}

/** The page's organs with names (and system names) in the reader's language. */
export function localiseOrgans(
  organs: readonly LivingOrgan[],
  t: Translate,
  locale: string,
): LivingOrgan[] {
  return organs.map((organ) => ({
    ...organ,
    name: localName(organ.name, `living.organ_names.${organ.slug}`, t, locale),
    system: {
      ...organ.system,
      name: localName(organ.system.name, `living.system_names.${organ.system.slug}`, t, locale),
    },
  }))
}

/**
 * The feed sentence for one event. Organ slugs become names (lower-cased
 * mid-sentence in English, where "your Heart" would read oddly), the scenario
 * key becomes its label, and numbers are left to `t`, which prints them in
 * the locale's digits.
 */
export function eventText(
  event: Pick<LivingFeedEvent, 'key' | 'params'>,
  organs: ReadonlyMap<string, Pick<LivingOrgan, 'name'>>,
  t: Translate,
  locale: string,
): string {
  const params: Record<string, string | number> = { ...event.params }
  for (const field of ['organ', 'target'] as const) {
    const slug = params[field]
    if (typeof slug === 'string') params[field] = inSentence(organName(slug, organs, t), locale)
  }
  const scenario = params['scenario']
  if (typeof scenario === 'string') params['scenario'] = t(`living.scenario.${scenario}`)
  return t(event.key, params)
}

function inSentence(name: string, locale: string): string {
  if (locale !== 'en') return name
  // "Adrenal Glands" → "adrenal glands"; acronyms (ADH, SA) keep their capitals.
  return name.replace(
    /\b([A-Z])([a-z]+)/g,
    (_, first: string, rest: string) => first.toLowerCase() + rest,
  )
}

// ------------------------------------------------------------ communication

export interface LivingLinkSpec {
  readonly from: string
  readonly to: string
  readonly labelKey: string
  readonly color: string
  readonly channel: 'hormone' | 'nerve' | 'blood'
}

const LINKS: Readonly<Record<string, Omit<LivingLinkSpec, 'from' | 'to'>>> = {
  'living.event.insulinReleased': {
    labelKey: 'living.links.insulin',
    color: '#f2c14e',
    channel: 'hormone',
  },
  'living.event.adrenalineReleased': {
    labelKey: 'living.links.adrenaline',
    color: '#ff7a3d',
    channel: 'hormone',
  },
  'living.event.adhReleased': {
    labelKey: 'living.links.adh',
    color: '#a88bff',
    channel: 'hormone',
  },
  'living.event.nerve.swallowReflex': {
    labelKey: 'living.links.swallow',
    color: '#ffd36b',
    channel: 'nerve',
  },
  'living.event.nerve.coughReflex': {
    labelKey: 'living.links.cough',
    color: '#ffd36b',
    channel: 'nerve',
  },
  'living.event.nerve.sympathetic': {
    labelKey: 'living.links.sympathetic',
    color: '#ffd36b',
    channel: 'nerve',
  },
  'living.event.nerve.bladderStretch': {
    labelKey: 'living.links.stretch',
    color: '#ffd36b',
    channel: 'nerve',
  },
  'living.event.digestion.absorption': {
    labelKey: 'living.links.nutrients',
    color: '#ff8f6b',
    channel: 'blood',
  },
}

/** An arc on screen: the spec plus an id for keyed rendering and expiry. */
export interface ActiveLink extends LivingLinkSpec {
  readonly id: number
}

/** The labelled arc an event draws between two organs, or null when it draws none. */
export function linkForEvent(
  event: Pick<LivingFeedEvent, 'key' | 'organ' | 'target'>,
): LivingLinkSpec | null {
  const spec = LINKS[event.key]
  if (spec === undefined || event.organ === null || event.target === null) return null
  return { ...spec, from: event.organ, to: event.target }
}

// ---------------------------------------------------------------- right now

/**
 * What an organ is doing in this scenario, with live numbers. Looks up
 * `living.now.<slug>.<scenario>`, then `living.now.<slug>.default`, then the
 * generic `living.now.default`. The organ's name sits mid-sentence, so in
 * English it is lower-cased ("Your skull keeps…").
 */
export function nowText(
  slug: string,
  scenario: LivingScenarioName,
  vitals: LivingVitals | null,
  name: string,
  t: Translate,
  locale = 'en',
): string {
  const params: Record<string, string | number> = {
    organ: inSentence(name, locale),
    bpm: Math.round(vitals?.heartRate ?? 70),
    rate: Math.round(vitals?.respiratoryRate ?? 14),
    systolic: Math.round(vitals?.systolic ?? 118),
    diastolic: Math.round(vitals?.diastolic ?? 76),
    spo2: Math.round(vitals?.spo2 ?? 98),
    glucose: Math.round(vitals?.glucose ?? 90),
    output: round1(vitals?.cardiacOutput ?? 4.9),
    urine: round1(vitals?.urineOutput ?? 1),
    volume: Math.round(vitals?.bladderVolume ?? 120),
  }
  for (const key of [`living.now.${slug}.${scenario}`, `living.now.${slug}.default`]) {
    const text = t(key, params)
    if (text !== key) return text
  }
  return t('living.now.default', params)
}

function round1(value: number): number {
  return Math.round(value * 10) / 10
}

// -------------------------------------------------------------------- tours

export type LivingTourKey = 'meal' | 'breath' | 'heartbeat'

export interface LivingTourStep {
  /** Organ to fly to and glow; null flies back to the whole body. */
  readonly organ: string | null
}

export interface LivingTour {
  readonly key: LivingTourKey
  readonly icon: string
  readonly scenario: LivingScenarioName
  readonly steps: readonly LivingTourStep[]
}

/** Step text lives at `living.tours.steps.<tour>.<n>.{title,body}`, n from 1. */
export const TOURS: readonly LivingTour[] = [
  {
    key: 'meal',
    icon: 'flame',
    scenario: 'eat',
    steps: [
      { organ: 'tongue' },
      { organ: 'esophagus' },
      { organ: 'stomach' },
      { organ: 'intestine' },
      { organ: 'pancreas' },
      { organ: 'liver' },
      { organ: 'intestine' },
    ],
  },
  {
    key: 'breath',
    icon: 'lungs',
    scenario: 'rest',
    steps: [
      { organ: 'nose' },
      { organ: 'larynx' },
      { organ: 'lungs' },
      { organ: 'diaphragm' },
      { organ: 'lungs' },
      { organ: 'brain' },
    ],
  },
  {
    key: 'heartbeat',
    icon: 'heart-pulse',
    scenario: 'rest',
    steps: [
      { organ: 'heart' },
      { organ: 'heart' },
      { organ: 'lungs' },
      { organ: 'heart' },
      { organ: 'heart' },
      { organ: null },
    ],
  },
]

export function tourStepKey(tour: LivingTourKey, index: number, field: 'title' | 'body'): string {
  return `living.tours.steps.${tour}.${String(index + 1)}.${field}`
}

// ------------------------------------------------------------------ vitals

export type BladderState = 'ok' | 'first' | 'strong'

/** The bladder's comfort band, from the model's urge thresholds (150 / 350 mL). */
export function bladderState(volume: number): BladderState {
  if (volume >= 350) return 'strong'
  if (volume >= 150) return 'first'
  return 'ok'
}

export type GlucoseBand = 'low' | 'normal' | 'high'

/** Fasting 70–110 mg/dL is normal; above 140 after a meal reads as raised. */
export function glucoseBand(glucose: number): GlucoseBand {
  if (glucose < 70) return 'low'
  if (glucose > 140) return 'high'
  return 'normal'
}
