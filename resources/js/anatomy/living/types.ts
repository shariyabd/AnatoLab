/**
 * The Living Body contract (docs/handovers/19-complete-body-program.md §3 C6).
 *
 * Framework-free like the rest of `resources/js/anatomy/`: the only consumer is
 * the bridge composable `resources/js/composables/useLivingBody.ts`, which hands
 * the viewer a fully-formed `LivingLoadInput` and translates the i18n **keys**
 * this library emits. The library never localises and never fetches anything
 * but the model URLs inside the input (docs/engineering.md invariant 3).
 *
 * Space: the atlas space of C1 — y up, soles at -5, crown at +5, +x is the
 * patient's left, +z anterior. Layer GLBs arrive already in that space; organ
 * GLBs arrive in FIT space (FIT_SIZE 3.8) and are placed by `placement`.
 */

import type { Vec3 } from '../types'

export type { Unsubscribe, Vec3 } from '../types'

// --------------------------------------------------------------- physiology

export type ScenarioKey =
  'rest' | 'walk' | 'run' | 'eat' | 'sleep' | 'smoking' | 'stress' | 'dehydrated'

export type DigestionPhase =
  'none' | 'chewing' | 'swallowing' | 'stomach' | 'smallIntestine' | 'absorption'

export type CardiacPhase = 'atrialSystole' | 'ventricularSystole' | 'diastole'

export type BreathDirection = 'inhale' | 'exhale'

/** A read-only view of the physiology at one instant. Units in the field names' docs. */
export interface VitalsSnapshot {
  /** Simulated seconds since the model started (fast clock: heart, lungs). */
  readonly time: number
  /** Simulated minutes on the metabolic clock (digestion, glucose, bladder). */
  readonly metabolicMinutes: number
  readonly scenario: ScenarioKey
  /** Beats per minute. */
  readonly heartRate: number
  /** Breaths per minute. */
  readonly respiratoryRate: number
  /** mmHg. */
  readonly systolic: number
  /** mmHg. */
  readonly diastolic: number
  /** mmHg, diastolic + a third of the pulse pressure. */
  readonly meanArterialPressure: number
  /** Percent. */
  readonly spo2: number
  /** mg/dL. */
  readonly glucose: number
  /** µU/mL. */
  readonly insulin: number
  /** pg/mL (plasma adrenaline). */
  readonly adrenaline: number
  /** pg/mL (plasma ADH / vasopressin). */
  readonly adh: number
  /** °C. */
  readonly coreTemperature: number
  /** L/min. */
  readonly cardiacOutput: number
  /** mL. */
  readonly strokeVolume: number
  /** mL. */
  readonly tidalVolume: number
  readonly digestionPhase: DigestionPhase
  /** 0..1 within the current digestion phase. */
  readonly digestionProgress: number
  /** mL. */
  readonly bladderVolume: number
  /** 0..1 of the bladder's working capacity. */
  readonly bladderFraction: number
  /** mL/min from the kidneys. */
  readonly urineOutput: number
  /** 0..1, airway irritation (smoke). */
  readonly airwayIrritation: number
  /** 0..1 position in the current heartbeat. */
  readonly beatPhase: number
  readonly cardiacPhase: CardiacPhase
  /** 0..1 position in the current breath (0 = start of inhale). */
  readonly breathPhase: number
  readonly breathing: BreathDirection
}

export type LivingEventCategory =
  | 'scenario'
  | 'heartbeat'
  | 'breath'
  | 'digestion'
  | 'hormone'
  | 'nerve'
  | 'urinary'
  | 'temperature'

export type LivingEventParams = Readonly<Record<string, string | number>>

/**
 * A discrete physiological event. `key` is an i18n key under `living.event.*`;
 * `params` are its interpolation values. Organ slugs in `organ` / `target` are
 * taxonomy slugs (docs/organ-taxonomy.md) and are also present in `params`.
 */
export interface LivingEvent {
  readonly key: LivingEventKey
  readonly params: LivingEventParams
  readonly category: LivingEventCategory
  /** Simulated seconds (fast clock) at which it happened. */
  readonly time: number
  readonly organ?: string
  readonly target?: string
}

export type LivingEventKey =
  | 'living.event.scenarioChanged'
  | 'living.event.heartbeat.atrialSystole'
  | 'living.event.heartbeat.ventricularSystole'
  | 'living.event.heartbeat.diastole'
  | 'living.event.breath.inhale'
  | 'living.event.breath.exhale'
  | 'living.event.digestion.chewing'
  | 'living.event.digestion.swallow'
  | 'living.event.digestion.enteredStomach'
  | 'living.event.digestion.enteredSmallIntestine'
  | 'living.event.digestion.absorption'
  | 'living.event.digestion.complete'
  | 'living.event.glucosePeak'
  | 'living.event.insulinReleased'
  | 'living.event.adrenalineReleased'
  | 'living.event.adhReleased'
  | 'living.event.bladder.firstUrge'
  | 'living.event.bladder.strongUrge'
  | 'living.event.bladder.emptied'
  | 'living.event.nerve.swallowReflex'
  | 'living.event.nerve.coughReflex'
  | 'living.event.nerve.sympathetic'
  | 'living.event.nerve.bladderStretch'
  | 'living.event.temperature.sweating'

export interface PhysiologyOptions {
  /** Starting scenario. Default `rest`. */
  readonly scenario?: ScenarioKey
  /**
   * How much faster the metabolic clock runs than the fast clock. Heartbeat and
   * breathing are real-time; a meal takes ~3 h in a body, which no student will
   * watch. Default 30: one real minute shows half an hour of digestion.
   */
  readonly metabolicTimeScale?: number
  /** Minimum simulated seconds between two heartbeat event groups. Default 10. */
  readonly heartbeatEventInterval?: number
  /** Minimum simulated seconds between two breath events of the same kind. Default 6. */
  readonly breathEventInterval?: number
  /** Grams of carbohydrate in the meal `eat` starts. Default 60. */
  readonly mealCarbs?: number
  /** Starting bladder volume in mL. Default 120. */
  readonly bladderVolume?: number
}

// ------------------------------------------------------------------ assets

/** Layer keys of C1. */
export type LivingLayerKey =
  'skin' | 'skeleton' | 'muscles' | 'arteries' | 'veins' | 'nerves' | 'lymphatic' | 'organs'

/** Path keys of C1 (`manifest.paths`). */
export type LivingPathKey =
  | 'systemicArterial'
  | 'systemicVenous'
  | 'pulmonary'
  | 'airway'
  | 'digestive'
  | 'spinal'
  | 'urinary'

export type LivingPaths = Partial<Record<LivingPathKey, readonly Vec3[]>>

/**
 * One polyline of a C1 flow network (`manifest.pathNetworks[key]`). The first
 * line of every network is `main` and equals `paths[key]`; a branch's `join`
 * says where it meets another line of the same network: `start` names the
 * line it leaves (its first point lies on that line), `end` the line it drains
 * into (its last point lies on it). A line with neither stands alone.
 */
export interface LivingPathBranch {
  readonly id: string
  readonly name?: string
  readonly join?: { readonly start?: string; readonly end?: string }
  readonly points: readonly Vec3[]
}

export type LivingPathNetworks = Partial<Record<LivingPathKey, readonly LivingPathBranch[]>>

/**
 * Which reproductive set the body shows. BodyParts3D is male-only; the female
 * organs are illustrative models placed in the same pelvis, so the two sets
 * overlap and exactly one is shown at a time (C1 organs layer, `sex` extras).
 */
export type LivingSex = 'male' | 'female'

export interface LivingLayerDto {
  readonly key: LivingLayerKey
  /** Resolved URL of the layer GLB (already in atlas space; never normalised). */
  readonly url: string
  /**
   * Initial visibility. A layer that starts hidden is not downloaded until
   * `setLayerVisible(key, true)` — each layer is lazy. Default: see
   * `DEFAULT_LAYER_VISIBILITY`.
   */
  readonly visible?: boolean
}

export interface LivingPlacement {
  readonly position: Vec3
  /** Longest axis in atlas units; scale = size / FIT_SIZE. */
  readonly size: number
  /** Radians, XYZ. */
  readonly rotation: Vec3
  readonly mirror?: boolean
}

/**
 * One node of a body layer that *is* (part of) an organ: the skull is
 * `skeleton__skull` and `skeleton__mandible`, the vascular system every node of
 * the arteries and veins layers. C1's organs layer leaves out the twelve organs
 * another layer already draws (`coveredBy`); these name them so they can be
 * hovered and selected like any other organ.
 */
export interface LivingLayerPart {
  readonly layer: Exclude<LivingLayerKey, 'organs'>
  /** The node's name in that layer's GLB (a direct child of the layer root). */
  readonly node: string
}

export interface LivingOrganDto {
  /** Taxonomy slug; also the node name in the `organs` layer (C1). */
  readonly slug: string
  /** Display name (already translated by the host). Falls back to the slug. */
  readonly name?: string
  readonly system?: { readonly slug: string; readonly name?: string; readonly color?: string }
  readonly accentColor?: string
  /**
   * Set for reproductive organs: the organ is shown only while the body's sex
   * (`setSex`) matches. Absent, the organ belongs to every body. The viewer
   * also honours a `sex` in the layer node's glTF extras when this is absent.
   */
  readonly sex?: LivingSex
  /**
   * The organ's own FIT-space GLB. Used only when the `organs` layer has no
   * node for this slug (or no `organs` layer was given).
   */
  readonly url?: string
  readonly placement?: LivingPlacement
  /**
   * Layer nodes this organ owns besides (or instead of) an `organs`-layer node.
   * Registered when their layer first loads; selecting or focusing the organ
   * while every one of its layers is off switches the first one on.
   */
  readonly parts?: readonly LivingLayerPart[]
}

export interface LivingLoadInput {
  readonly layers: readonly LivingLayerDto[]
  readonly organs: readonly LivingOrganDto[]
  readonly paths: LivingPaths
  /**
   * The branches of each flow route (C1 `pathNetworks`). Optional and
   * additive: the `main` line is always `paths[key]`; the branches carry blood
   * up the carotids, into the arms, the other leg and the kidneys.
   */
  readonly networks?: LivingPathNetworks
}

/** The C1 manifest (`public/models/bp3d/manifest.json`), as far as this library reads it. */
export interface Bp3dManifest {
  readonly version: number
  readonly source?: string
  readonly licence?: string
  readonly attribution?: readonly string[]
  readonly organs: readonly {
    readonly slug: string
    readonly file: string
    readonly system: string
    readonly placement?: { readonly position: Vec3; readonly size: number; readonly rotation: Vec3 }
    readonly structures?: readonly { readonly node: string; readonly name?: string }[]
  }[]
  readonly layers: readonly {
    readonly key: string
    readonly file: string
    readonly bytes?: number
    readonly triangles?: number
    /** Organs layer only: one row per organ node, with its sex when it has one. */
    readonly nodes?: readonly {
      readonly node: string
      readonly system?: string
      readonly sex?: string
    }[]
  }[]
  readonly paths: Readonly<Record<string, readonly Vec3[]>>
  readonly pathNetworks?: LivingPathNetworks
  readonly illustrative?: readonly string[]
}

// ------------------------------------------------------------------ viewer

export interface LivingBodyOptions {
  /** Honour `prefers-reduced-motion`: camera jumps; the body still lives, gently. */
  readonly reducedMotion?: boolean
  /** Cheaper context: no MSAA, pixel ratio 1, half the particles. */
  readonly lowPower?: boolean
  /** Physiology settings for the model the viewer creates. */
  readonly physiology?: PhysiologyOptions
  /** Start playing as soon as the viewer is ready. Default false. */
  readonly autoplay?: boolean
  /** Initial playback speed, 0.25..8. Default 1. */
  readonly speed?: number
  /**
   * Fill a missing or degenerate path from the procedural atlas-space set
   * (`PROCEDURAL_PATHS`). Default true.
   */
  readonly fallbackPaths?: boolean
  /** Blood particles at full power. Default 420 (halved under `lowPower`). */
  readonly bloodParticles?: number
  /**
   * Blood particles for the network branches (arms, head, the other leg,
   * kidneys), shared out by branch length. Default 260 (halved under `lowPower`).
   */
  readonly branchParticles?: number
  /** Which reproductive organs to show. Default `male` (the BodyParts3D body). */
  readonly sex?: LivingSex
  /**
   * The canvas's accessible name. The library never localises, so the page
   * passes it in its reader's language. Default `Interactive 3D living body`.
   */
  readonly canvasLabel?: string
}

/** Where an organ's centre falls on the canvas, in CSS pixels from the container's top left. */
export interface LivingScreenPoint {
  readonly x: number
  readonly y: number
  /** False when the point is behind the camera or outside the canvas. */
  readonly onScreen: boolean
}

export type LivingFailureReason =
  'webgl-unavailable' | 'model-not-found' | 'decode-failed' | 'network'

export interface LivingEventMap {
  /** Throttled (~4 Hz while playing) and on every state change while paused. */
  vitals: VitalsSnapshot
  /** A discrete physiology event, forwarded from the model as it happens. */
  event: LivingEvent
  'organ:selected': { slug: string | null }
  'organ:hovered': { slug: string | null; name?: string }
  /** Settled every requested layer/organ. */
  ready: { loaded: number; failed: number }
  /** `key` names the layer, `slug` the organ, both null for webgl-unavailable. */
  'load:failed': {
    reason: LivingFailureReason
    detail: string
    key: LivingLayerKey | null
    slug: string | null
  }
  /** Settled count over everything requested by `load`, and lazy layers as they come. */
  'load:progress': { loaded: number; total: number; fraction: number }
  /** Playback changed. */
  playback: { playing: boolean; speed: number }
  /**
   * A layer was shown or hidden — by the host, or by the viewer itself when a
   * selection or focus needed an organ's layer switched on.
   */
  'layer:changed': { key: LivingLayerKey; visible: boolean }
}

export type LivingEventName = keyof LivingEventMap
