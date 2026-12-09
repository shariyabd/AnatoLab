/**
 * Data contract between the Laravel API and the 3D viewer.
 *
 * FROZEN after Handover 01 (docs/feature-plan.md §7.5).
 *
 * This file is one half of a two-way contract: it MIRRORS the API Resources
 * that Handover 03 owns. Changing one without the other is a silent runtime
 * break — PHP will happily emit a key Vue never reads, and TypeScript will
 * happily type a key PHP never sends. Change both in one commit, or neither
 * (docs/feature-plan.md §7.8).
 *
 * Field names are camelCase. The API Resources are responsible for the
 * conversion from the database's snake_case; nothing on this side transforms
 * keys at runtime.
 *
 * Types only — no implementation, no imports. This file is consumed by the
 * framework-free viewer, which may not import Vue, Inertia, or any HTTP
 * client (invariant 3).
 */

/**
 * An opaque structure identifier.
 *
 * The viewer never parses, derives, compares by substring, or constructs one.
 * It arrives from the API and goes back unchanged (docs/architecture.md §5.4
 * rule 4). Aliased rather than left as `string` so that intent is visible at
 * every call site.
 */
export type StructureId = string

/** A point in FIT_SIZE-normalised pivot space. See constants.ts. */
export type Vec3 = readonly [x: number, y: number, z: number]

/**
 * One labelled anatomical structure within an organ.
 *
 * Carries no correctness data of any kind. Quiz targets, correct answers, and
 * mission sequences are stripped by the API Resource and validated server-side
 * (invariant 4, docs/architecture.md §5.4 rule 2).
 */
export interface StructureDto {
  /** Opaque; see StructureId. */
  readonly id: StructureId
  readonly slug: string
  readonly name: string
  /**
   * Terminologia Anatomica term — the canonical, language-independent identity
   * of this structure. Present because the audited asset set identified
   * structures this way (docs/project-context.md §2.2).
   */
  readonly taTerm: string | null
  readonly scientificName: string | null
  readonly description: string | null
  /** What it does. Rendered in the callout; never used for scoring. */
  readonly function: string | null
  /** 1 (introductory) to 5 (specialist). */
  readonly difficulty: number
  /**
   * Where the hotspot marker sits, in FIT_SIZE pivot space.
   *
   * This is the working selection mechanism. The audited models are a single
   * mesh with no named sub-objects, so there is no per-structure geometry to
   * raycast against (docs/project-context.md §2.2).
   */
  readonly anchorPosition: Vec3
  /**
   * Name of the mesh inside the GLB, when one exists.
   *
   * Always null today and reserved for the per-structure-mesh upgrade. Present
   * in the contract now so that upgrade needs no schema, API, or type change
   * (docs/architecture.md §5.3).
   */
  readonly modelObjectName: string | null
  /** CSS colour for the marker; falls back to the organ accent when null. */
  readonly markerColor: string | null
}

/** An organ, its model, and everything labelled on it. */
export interface OrganDto {
  readonly id: string
  readonly slug: string
  readonly name: string
  readonly scientificName: string | null
  readonly description: string | null
  /**
   * Fully-resolved URL to the GLB. The viewer loads this and nothing else — it
   * never constructs a URL and never fetches JSON (docs/architecture.md §5.4
   * rule 3).
   */
  readonly modelUrl: string
  readonly modelFormat: 'glb' | 'gltf'
  /** CSS colour driving markers, highlights, and UI accents for this organ. */
  readonly accentColor: string
  readonly structures: readonly StructureDto[]
}

/** Which interaction rules the viewer is currently operating under. */
export type ViewerMode = 'explore' | 'quiz' | 'mission' | 'author'

/** Rendering treatment. See docs/architecture.md §5.3 for honest semantics. */
export type ViewerLayer = 'solid' | 'wireframe' | 'section'

/**
 * Why a request could not be fully honoured.
 *
 * Emitted so the UI can avoid advertising a control that will not do what its
 * label says — the specific failure the audit found upstream, where "Isolate"
 * faded only the plinth (docs/architecture.md §5.3).
 */
export interface CapabilityDegraded {
  readonly capability: 'isolate' | 'layers' | 'animation' | 'crossSection' | 'condition'
  readonly reason: string
}

/** Which world axis a cross-section cuts across. */
export type SectionAxis = 'x' | 'y' | 'z'

/**
 * `setCrossSection` options (handover 18 C5).
 *
 * `offset` is normalised to the organ's own bounds along `axis`: -1 is the
 * near face, 0 the centre, 1 the far face — so one slider position means the
 * same cut on a kidney and on a brain. Either field omitted keeps its current
 * value.
 */
export interface CrossSectionOptions {
  readonly axis?: SectionAxis
  readonly offset?: number
}

/** The cross-section as the viewer currently applies it. */
export interface CrossSectionState {
  readonly enabled: boolean
  readonly axis: SectionAxis
  /** Normalised, -1..1. See `CrossSectionOptions`. */
  readonly offset: number
}

/**
 * The view toggles a tool rail mirrors, emitted as `view:changed` whenever any
 * of them changes — so the rail can show what the viewer actually did (it
 * refuses auto-rotate under reduced motion, for one) rather than what it asked.
 */
export interface ViewState {
  readonly layer: ViewerLayer
  readonly labels: boolean
  readonly section: CrossSectionState
  readonly autoRotate: boolean
}

/**
 * Pathology visual presets (handover 19, contract C5). Content lanes store one
 * of these keys in `organ_conditions.visual_preset`; the viewer renders it as an
 * illustrative change generated from the healthy mesh (decision D4).
 */
export type PathologyPreset =
  | 'tar-deposits'
  | 'fatty-infiltration'
  | 'nodular-scarring'
  | 'enlargement'
  | 'atrophy'
  | 'plaque-narrowing'
  | 'stones'
  | 'inflammation'
  | 'clouding'
  | 'ulceration'
  | 'demineralisation'
  | 'fracture'
  | 'tumour-mass'
  | 'swelling'
  | 'haemorrhage'
  | 'discolouration'
  | 'cysts'
  | 'thinning'

/** `applyCondition` options. */
export interface ConditionOptions {
  readonly preset: PathologyPreset
  /** 0 (healthy) to 1 (severe). Clamped. */
  readonly intensity: number
  /**
   * Limits the effect to one structure. Matched against a structure's id, then
   * its slug, then its `modelObjectName`, then a node name in the model — so
   * `organ_conditions.target_structure` (a node name) can be passed as is.
   * Omitted or null: the whole organ.
   */
  readonly target?: string | null
  /** Same seed, same look. Defaults to a fixed per-preset seed. */
  readonly seed?: number
}

/** How a target was honoured on the organ on stage. */
export type ConditionTargetMode = 'whole' | 'structure' | 'region'

/** The condition as the viewer actually applied it. */
export interface AppliedCondition {
  readonly preset: PathologyPreset
  readonly intensity: number
  readonly target: string | null
  readonly targetMode: ConditionTargetMode
  readonly seed: number
}

/** `setCompareMode` options. `split` omitted keeps the current divider. */
export interface CompareModeOptions {
  readonly enabled: boolean
  /** Divider position across the canvas, 0 (left edge) to 1 (right edge). */
  readonly split?: number
}

/** Split-screen compare: healthy left of the divider, the condition right of it. */
export interface CompareState {
  readonly enabled: boolean
  readonly split: number
}

/** Payload of `condition:changed`. */
export interface ConditionState {
  readonly condition: AppliedCondition | null
  readonly compare: CompareState
}

/** Why the 3D layer is unusable, so the page can fall back to text. */
export type ViewerFailureReason =
  'webgl-unavailable' | 'model-not-found' | 'decode-failed' | 'network'

/**
 * Everything the viewer emits, as an event-name → payload map.
 *
 * A map rather than a union so `on()` can be typed such that the handler's
 * parameter is inferred from the event name, replacing the audited callback
 * bag (docs/architecture.md §5.2).
 */
export interface ViewerEventMap {
  /** Selection changed, from any cause. null means deselected. */
  'structure:selected': { structure: StructureDto | null }
  /** The user clicked a marker. Distinct from selected: quiz mode consumes
   *  the click without changing selection. */
  'structure:picked': {
    structure: StructureDto
    pointer: { x: number; y: number }
  }
  'structure:hovered': { structure: StructureDto | null }
  'organ:loaded': { organ: OrganDto; triangles: number; loadMs: number }
  'load:progress': { loaded: number; total: number }
  /** Every load path has a failure path (docs/architecture.md §5.4 rule 5). */
  'load:failed': { reason: ViewerFailureReason; detail: string }
  /** Authoring tool: the admin clicked a point on the surface. */
  'author:point': { position: Vec3 }
  'webgl:unavailable': { detail: string }
  /** A method ran with reduced semantics rather than failing silently. */
  'capability:degraded': CapabilityDegraded
  /** Layer, labels, section or auto-rotate changed (handover 18 C5). */
  'view:changed': ViewState
  /** A condition was applied, retuned or cleared, or compare mode changed (handover 19 C5). */
  'condition:changed': ConditionState
  /** A traced path reached its `index`-th node (handover 21). */
  'trace:step': TraceStep
}

export type ViewerEventName = keyof ViewerEventMap

/** Payload for a given event name. */
export type ViewerEvent<E extends ViewerEventName = ViewerEventName> = ViewerEventMap[E]

/** Returned by `on()`; call it to detach. Disposal is mandatory (rule 6). */
export type Unsubscribe = () => void

/** Host-supplied hints. */
export interface ViewerOptions {
  /** Honour prefers-reduced-motion: no auto-rotate, no fly-to easing. */
  readonly reducedMotion?: boolean
  /** Device hint: lower pixel ratio, cheaper lighting. */
  readonly lowPower?: boolean
  readonly initialMode?: ViewerMode
}

/* ------------------------------------------------------------------------- *
 * Handover 21 — the AI → 3D command bridge. Additive only.
 * ------------------------------------------------------------------------- */

/** A named camera direction, relative to the organ's own front. */
export type CameraPreset =
  'anterior' | 'posterior' | 'left' | 'right' | 'superior' | 'inferior' | 'reset'

/** Where the camera is and what it looks at, in FIT_SIZE pivot space. */
export interface CameraState {
  readonly position: [number, number, number]
  readonly target: [number, number, number]
  /** Camera zoom factor (1 is the default framing's lens). */
  readonly zoom: number
}

/** `orbitTo` target: a preset, or yaw/pitch in degrees around the orbit target. */
export type OrbitTarget =
  { readonly preset: CameraPreset } | { readonly yaw: number; readonly pitch: number }

/** Two emphasis tones, both derived from the organ's accent colour. */
export type HighlightTone = 'primary' | 'secondary'

export interface TraceOptions {
  /** Whole-path travel time for the pulse. Defaults to ~600 ms per segment. */
  readonly durationMs?: number
  /** Keep pulsing until `clearTrace`. The returned promise resolves after one pass. */
  readonly loop?: boolean
}

/** Payload of `trace:step`. */
export interface TraceStep {
  readonly index: number
  readonly structureId: StructureId
}

/**
 * The closed vocabulary of actions a tutor reply may request. Mirrors
 * `App\Enums\TutorActionType`; the server validates, `ViewerCommandRunner`
 * re-validates, and nothing outside this union ever reaches the viewer.
 */
export type ViewerAction =
  | { readonly type: 'focus'; readonly structureId: StructureId }
  | {
      readonly type: 'highlight'
      readonly structureIds: readonly StructureId[]
      readonly tone?: HighlightTone
    }
  | { readonly type: 'isolate'; readonly structureId: StructureId }
  | { readonly type: 'clear' }
  | { readonly type: 'camera'; readonly preset: CameraPreset }
  | { readonly type: 'rotate'; readonly yaw: number; readonly pitch: number }
  | { readonly type: 'layer'; readonly layer: ViewerLayer }
  | { readonly type: 'visibility'; readonly structureId: StructureId; readonly visible: boolean }
  | { readonly type: 'animate'; readonly animationId: string }
  | { readonly type: 'trace'; readonly structureIds: readonly StructureId[] }
  | { readonly type: 'compare'; readonly structureIds: readonly [StructureId, StructureId] }
  | { readonly type: 'relate'; readonly structureId: StructureId }
  | { readonly type: 'simulate'; readonly simulationSlug: string }

export type ViewerActionType = ViewerAction['type']

/** What one `ViewerCommandRunner.run` did. */
export interface RunReport {
  readonly executed: number
  readonly skipped: readonly { readonly index: number; readonly reason: string }[]
  readonly cancelled: boolean
}

/**
 * The handover 21 viewer primitives. Optional members, so any viewer-shaped
 * object (a test fake, an older build) still satisfies the contract;
 * `AnatomyViewer` implements all of them.
 */
export interface ViewerCommandPrimitives {
  highlightStructures?(ids: readonly StructureId[], tone: HighlightTone): void
  clearHighlights?(): void
  frameStructures?(ids: readonly StructureId[]): Promise<void>
  orbitTo?(target: OrbitTarget): Promise<void>
  getCameraState?(): CameraState
  setCameraState?(state: CameraState, options?: { readonly animate?: boolean }): Promise<void>
  tracePath?(ids: readonly StructureId[], options?: TraceOptions): Promise<void>
  clearTrace?(): void
  listAnimations?(): string[]
}
