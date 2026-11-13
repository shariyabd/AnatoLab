/**
 * The Living Body page (handover 19, contract C6).
 *
 * Mirrored exactly by app/Http/Resources/Living/LivingOrganResource.php and
 * LivingBodyResource.php. Every string is already in the request's locale;
 * slugs, keys and colours are identifiers and are never translated.
 *
 * Deliberately free of `@/anatomy/*` imports so pages and components never
 * import the viewer library (invariant 3); `useLivingBody.ts` proves at
 * compile time that these shapes still fit the library's DTOs.
 */

export type LivingLayerKeyName =
  'skin' | 'skeleton' | 'muscles' | 'arteries' | 'veins' | 'nerves' | 'lymphatic' | 'organs'

export type LivingScenarioName =
  'rest' | 'walk' | 'run' | 'eat' | 'sleep' | 'smoking' | 'stress' | 'dehydrated'

export type LivingBodySex = 'male' | 'female'

export interface LivingOrganSystem {
  readonly slug: string
  readonly name: string
  readonly color: string
}

/** A node of another layer that is (part of) this organ: the skull's bones in the skeleton. */
export interface LivingOrganPart {
  readonly layer: Exclude<LivingLayerKeyName, 'organs'>
  readonly node: string
}

export interface LivingOrgan {
  readonly slug: string
  readonly name: string
  readonly system: LivingOrganSystem
  readonly accentColor: string
  /** The body this organ belongs to; null for every body. */
  readonly sex: LivingBodySex | null
  /**
   * Other layers' nodes this organ owns. Empty for an organ the `organs` layer
   * draws; the skull, the vascular system and the other ten C1 leaves to
   * another layer are drawn only by these.
   */
  readonly parts: readonly LivingOrganPart[]
  readonly tagline: string | null
  readonly published: boolean
  /** True when `GET /api/v1/organs/{slug}/story` has a story to return. */
  readonly hasStory: boolean
  /** First-person narration for "Let it speak"; null until one is written. */
  readonly narration: string | null
  readonly exploreUrl: string | null
}

export interface LivingLayer {
  readonly key: LivingLayerKeyName
  readonly url: string
  readonly bytes: number
  readonly triangles: number
}

export interface LivingBodyPageProps {
  readonly organs: LivingOrgan[]
  readonly layers: LivingLayer[]
  readonly manifestUrl: string
}

/** The live numbers the vitals panel shows; a subset of the library's snapshot. */
export interface LivingVitals {
  readonly time: number
  readonly scenario: LivingScenarioName
  readonly heartRate: number
  readonly respiratoryRate: number
  readonly systolic: number
  readonly diastolic: number
  readonly spo2: number
  readonly glucose: number
  readonly insulin: number
  readonly adrenaline: number
  readonly coreTemperature: number
  readonly cardiacOutput: number
  readonly tidalVolume: number
  readonly digestionPhase:
    'none' | 'chewing' | 'swallowing' | 'stomach' | 'smallIntestine' | 'absorption'
  readonly digestionProgress: number
  readonly bladderVolume: number
  readonly bladderFraction: number
  readonly urineOutput: number
  readonly beatPhase: number
  readonly breathPhase: number
  readonly breathing: 'inhale' | 'exhale'
}

export type LivingEventChannel =
  | 'scenario'
  | 'heartbeat'
  | 'breath'
  | 'digestion'
  | 'hormone'
  | 'nerve'
  | 'urinary'
  | 'temperature'

/** One event as the page keeps it: the i18n key and params, never pre-rendered text. */
export interface LivingFeedEvent {
  readonly id: number
  readonly key: string
  readonly params: Readonly<Record<string, string | number>>
  readonly channel: LivingEventChannel
  readonly organ: string | null
  readonly target: string | null
  /** Simulated seconds. */
  readonly time: number
}

export type LivingFailureKind =
  'webgl-unavailable' | 'model-not-found' | 'decode-failed' | 'network'
