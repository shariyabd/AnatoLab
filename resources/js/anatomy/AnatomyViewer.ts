/**
 * The 3D anatomy viewer.
 *
 * Framework-free by contract: this directory imports no Vue, no Inertia, no HTTP
 * client, and never fetches (docs/engineering.md invariant 3,
 * docs/architecture.md §5.4 rule 3). The only bridge into the application is
 * `resources/js/composables/useAnatomyViewer.ts`, which hands it a fully-formed
 * `OrganDto`.
 *
 * Reimplemented, not adapted. docs/licence-log.md §4 records the grant-vs-replace
 * decision as *not yet taken*, and docs/handovers/parallel-execution-plan.md §3
 * C2 says to default to reimplementation absent a written grant. The techniques
 * below come from our own audit notes (docs/project-context.md §2.4), which
 * describe behaviour rather than code; §5 of the licence log confirms that is
 * clean.
 *
 * ## Honest semantics
 *
 * The asset set is single-mesh: one node, one mesh, one primitive, one material,
 * and zero animation clips (docs/project-context.md §2.2). Three methods
 * therefore have reduced semantics, spelled out in docs/architecture.md §5.3 and
 * repeated at each method below. Each emits `capability:degraded` rather than
 * failing silently, so the host page can avoid labelling a control with
 * something it does not do — the precise failure the audit found upstream, where
 * "Isolate" faded only the plinth and "Layers" meant wireframe (§2.5). All three
 * gain full behaviour when per-structure meshes land, with no change to this
 * interface, the API, or the schema.
 *
 * ## Rendering
 *
 * Render-on-demand. The loop draws a frame only when something changed
 * (`#dirty`), while an interaction settles (`#busyUntil`), or while an animation
 * is genuinely running. An idle viewer costs nothing, which is what makes it
 * safe to run beside the AI tutor panel (docs/project-context.md §2.4).
 */

import {
  ACESFilmicToneMapping,
  Box3,
  CircleGeometry,
  Color,
  DirectionalLight,
  Group,
  HemisphereLight,
  Mesh,
  MeshBasicMaterial,
  PerspectiveCamera,
  PlaneGeometry,
  PMREMGenerator,
  Plane,
  Raycaster,
  RingGeometry,
  SRGBColorSpace,
  Scene,
  Texture,
  Vector2,
  Vector3,
  WebGLRenderer,
  type Material,
  type Object3D,
} from 'three'
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js'
import gsap from 'gsap'

import { FIT_SIZE, MAX_CAMERA_DISTANCE_FACTOR } from './constants'
import { AnatomyAssetManager, type LoadedOrganModel, type ModelLoader } from './AssetManager'
import { HotspotLayer, type HotspotScreenPosition } from './HotspotLayer'
import { LabelLayer } from './LabelLayer'
import { StructureMeshes } from './StructureMeshes'
import { isTissueMaterial } from './tissue'
import { TypedEmitter } from './emitter'
import { disposeObject3D, disposeMaterial } from './dispose'
import { probeWebGL, type WebGLProbe } from './webgl'
import { SHADOW_INK } from './palette'
import { GUIDED_TOUR_ID, buildGuidedTour, type AnimationStep } from './animation'
import {
  anglesOf,
  clampPitch,
  normaliseYaw,
  orbitPosition,
  presetAngles,
  shortestYaw,
  type OrbitAngles,
} from './cameraPresets'
import { PathTrace } from './trace'
import type { SimulationState, VisualDirectives } from './simulation'
import {
  DEFAULT_SPLIT,
  PathologyController,
  boundsOf,
  clampSplit,
  collectMeshes,
  defaultSeed,
  dividerX,
  hitsDivider,
  isPathologyPreset,
  renderSplit,
  splitFromClientX,
  supportsScissor,
  toVector,
  type PathologySubject,
} from './pathology'
import type {
  AppliedCondition,
  CameraState,
  CompareModeOptions,
  CompareState,
  ConditionOptions,
  ConditionState,
  ConditionTargetMode,
  CrossSectionOptions,
  HighlightTone,
  OrbitTarget,
  OrganDto,
  SectionAxis,
  StructureDto,
  StructureId,
  TraceOptions,
  Unsubscribe,
  Vec3,
  ViewerCommandPrimitives,
  ViewerEventMap,
  ViewerEventName,
  ViewerFailureReason,
  ViewerLayer,
  ViewerMode,
  ViewerOptions,
  ViewState,
} from './types'

/** Vertical field of view on a landscape or square stage. */
const CAMERA_FOV = 42

/**
 * On a portrait stage (a phone) the *horizontal* view is held at what a square
 * stage shows, by widening the vertical one. Without this, every framing below
 * — tuned so the FIT_SIZE cube fits a square — would crop the organ's sides
 * on a tall canvas.
 */
function fovFor(aspect: number): number {
  if (aspect >= 1 || aspect <= 0) return CAMERA_FOV
  const half = (CAMERA_FOV * Math.PI) / 360
  return (Math.atan(Math.tan(half) / aspect) * 360) / Math.PI
}

/** Default framing: far enough out that the whole FIT_SIZE cube is in frame. */
const DEFAULT_CAMERA_DISTANCE = FIT_SIZE * 1.55
const MIN_CAMERA_DISTANCE = FIT_SIZE * 0.55
const MAX_CAMERA_DISTANCE = FIT_SIZE * MAX_CAMERA_DISTANCE_FACTOR

/**
 * How close a fly-to gets to the structure it is framing. Close enough to read
 * as "this one", far enough that the rest of the organ stays in view as
 * context rather than filling the stage edge to edge.
 */
const FOCUS_DISTANCE = FIT_SIZE * 1.1

/** Keep drawing this long after an interaction so damping settles visibly. */
const SETTLE_MS = 450

/**
 * Camera travel on an organ or structure change. Handover 15 phase 6 asks for
 * ~700 ms and an ease-*out*: the previous 850 ms `power2.inOut` accelerated out
 * of the old framing, which reads as the model being dragged rather than the
 * camera arriving.
 *
 * Under `prefers-reduced-motion` there is no tween at all — see `#flyTo`.
 */
const CAMERA_TWEEN_S = 0.7
const CROSSFADE_S = 0.35
/**
 * A zoom step eases rather than jumps, but only just: a button press should
 * feel like it moved the camera, not like it queued an animation.
 */
const ZOOM_TWEEN_S = 0.22
const ZOOM_IN_FACTOR = 0.8
const ZOOM_OUT_FACTOR = 1.25
const ISOLATED_OPACITY = 0.35
const ISOLATED_GROUND_OPACITY = 0.25

/**
 * The contact shadow, sized as a multiple of the model's own footprint.
 *
 * Handover 15 phase 3 replaces the hard grey disc that used to render here with
 * a soft ellipse that fades to nothing at its edge. It is a gradient-textured
 * plane, not a shadow map: a shadow map needs a second render pass every frame
 * the light or the model moves, which would end render-on-demand and with it the
 * ~0 idle frame budget (docs/architecture.md §15.1).
 *
 * Slightly wider than the organ, because a shadow the exact size of the thing
 * casting it reads as a decal rather than as contact.
 */
const CONTACT_SHADOW_FOOTPRINT = 1.25
const CONTACT_SHADOW_OPACITY = 0.9

/** Named so a test can prove it is the *only* thing under the organ. */
const CONTACT_SHADOW_NAME = 'contact-shadow'

/**
 * How much of the organ's accent colour reaches the baked colour map, and how
 * much of the accent's own saturation survives the trip (handover 15 phase 6).
 *
 * `organs.accent` is a UI colour — it has to hold up as a 2 px border on white —
 * so it arrives far more saturated than tissue ever is. Desaturating it first
 * and then blending gently is what lets the lighting create the depth instead
 * of the saturation slider.
 */
const ORGAN_TINT_STRENGTH = 0.18
const ORGAN_TINT_SATURATION = 0.35

/**
 * How long a condition takes to reach a new intensity (handover 19 C5). Long
 * enough to read as the organ *changing*, short enough that a slider feels
 * attached to it. Instant under reduced motion.
 */
const CONDITION_TWEEN_S = 0.4

/** Handover 21: tone rings around highlighted structures, as a fraction of camera distance. */
const TONE_RING_SCALE = 0.028
const TONE_RING_RENDER_ORDER = 13
/** Emissive strength of a toned per-structure mesh. */
const TONE_EMISSIVE = 0.45
/** Pulse travel per segment of a traced path when no duration is given. */
const TRACE_SEGMENT_MS = 650
const TRACE_MIN_MS = 300
const TRACE_MAX_MS = 20_000
/** A framed group of structures fills this much of the view. */
const FRAME_PADDING = 1.35

/** Pointer travel, in pixels, above which a press is an orbit and not a click. */
const CLICK_SLOP_PX = 6
const CLICK_TIMEOUT_MS = 700

/**
 * Hover budget, handover 17 Branch C.
 *
 * A raycast per `pointermove` is a raycast per pixel of mouse travel, which is
 * both wasted work and a way to mark the frame dirty continuously — that breaks
 * render-on-demand, which is the property the whole viewer is built around
 * (docs/project-context.md §2.4). ~60ms is under a frame at 16fps: fast enough
 * that the chip feels attached to the cursor, slow enough that a sweep across
 * the heart costs a handful of casts rather than hundreds.
 */
const HOVER_THROTTLE_MS = 60

/**
 * How long a cleared hover waits before it is believed.
 *
 * Sweeping between two adjacent structures passes through the gap between them,
 * and without this the chip blinks out and back on every crossing.
 */
const HOVER_CLEAR_DEBOUNCE_MS = 120

/**
 * Internal seams, supplied only by the test suite.
 *
 * The §5.2 signature is `constructor(container, options)` and stays that way —
 * this parameter is optional and production callers omit it. It exists because
 * jsdom has no WebGL and no network: without it the disposal test could not run
 * the real scene-graph, hotspot, and material code paths at all, and a test that
 * cannot run the real path proves nothing.
 */
export interface ViewerDependencies {
  readonly createRenderer?: (canvas: HTMLCanvasElement) => WebGLRenderer
  readonly createLoader?: () => ModelLoader
  readonly probeWebGL?: () => WebGLProbe
}

type ViewerMaterial = Material & {
  color?: Color
  emissive?: Color
  opacity: number
  transparent: boolean
  depthWrite: boolean
  wireframe?: boolean
  clippingPlanes?: Plane[] | null
}

/**
 * What a material looked like the first time this viewer saw it, organ tint
 * included. Every later change — isolation fade, simulation tint, crossfade,
 * section — is measured against this and undone back to it.
 */
type MaterialBaseline = {
  readonly color: Color | null
  readonly emissive: Color | null
  readonly opacity: number
  readonly transparent: boolean
  readonly depthWrite: boolean
}

type MaterialRecord = MaterialBaseline & { readonly material: ViewerMaterial }

export class AnatomyViewer implements ViewerCommandPrimitives {
  readonly #container: HTMLElement
  readonly #options: ViewerOptions
  readonly #emitter = new TypedEmitter()
  readonly #reducedMotion: boolean

  readonly #scene = new Scene()
  readonly #camera: PerspectiveCamera
  readonly #modelGroup = new Group()
  readonly #hotspots: HotspotLayer
  readonly #structureMeshes = new StructureMeshes()
  readonly #assets: AnatomyAssetManager
  readonly #labels: LabelLayer
  readonly #raycaster = new Raycaster()
  readonly #clipPlane = new Plane(new Vector3(-1, 0, 0), 0)
  /** One array, shared by every clipped material, so toggling allocates nothing. */
  readonly #clipPlanes = [this.#clipPlane]
  readonly #scratch = new Vector3()

  #renderer: WebGLRenderer | null = null
  #canvas: HTMLCanvasElement | null = null
  #structureList: HTMLElement | null = null
  #controls: OrbitControls | null = null
  #environment: Texture | null = null
  #contactShadow: Mesh | null = null

  #model: LoadedOrganModel | null = null
  #materials: MaterialRecord[] = []
  /**
   * Every material's baseline, keyed by the material itself.
   *
   * The asset manager keeps three models resident, so revisiting an organ hands
   * back the same material objects — possibly still faded by an isolation, cut
   * by a section, or half-way through a crossfade. Taking the baseline from
   * whatever state they arrive in would make that state permanent, and blending
   * the organ tint on every visit would walk the heart towards its own accent
   * colour one navigation at a time. So the baseline is taken once, the first
   * time a material is seen, and every visit starts by restoring to it.
   */
  readonly #baselines = new WeakMap<Material, MaterialBaseline>()
  #mode: ViewerMode
  #layer: ViewerLayer = 'solid'
  #selectedId: StructureId | null = null
  #isolatedId: StructureId | null = null
  /** Normalised offset; the plane itself is derived per organ in `#applySection`. */
  #section: { enabled: boolean; axis: SectionAxis; offset: number } = {
    enabled: false,
    axis: 'x',
    offset: 0,
  }
  #lastView: ViewState | null = null

  #rafId: number | null = null
  #dirty = true
  #busyUntil = 0
  #visible = true
  /** Tweens in flight. A count, because a zoom can overlap a fly-to. */
  #tweens = 0
  /** The distance an in-flight zoom is heading for, so repeated presses compound. */
  #zoomDistance: number | null = null
  /** Cancels an outgoing organ's fade, keyed by its root. See `#crossfadeOut`. */
  readonly #crossfades = new Map<Object3D, () => void>()
  #loadToken = 0
  #viewWidth = 1
  #viewHeight = 1
  #animationToken = 0
  #hoveredId: StructureId | null = null
  #hoverChip: HTMLElement | null = null
  #hoverAt = 0
  #hoverTimer: ReturnType<typeof setTimeout> | null = null
  #hoverClearTimer: ReturnType<typeof setTimeout> | null = null
  #accentColor = '#d1584f'
  #pointerDown: { x: number; y: number; at: number } | null = null
  #resizeObserver: ResizeObserver | null = null
  #intersectionObserver: IntersectionObserver | null = null

  /** Healthy vs unhealthy (handover 19 C5). See `applyCondition`. */
  readonly #pathology = new PathologyController()
  #condition: AppliedCondition | null = null
  /** Asked for while an organ was still loading; applied once it is on stage. */
  #pendingCondition: ConditionOptions | null = null
  #compare: CompareState = { enabled: false, split: DEFAULT_SPLIT }
  /** Tweened by gsap; mirrored into the shader uniforms on every update. */
  readonly #conditionTween = { value: 0 }
  #conditionToken = 0
  /** The load token of the organ now on stage; differs from `#loadToken` mid-load. */
  #attachedToken = 0

  // Handover 21 — the command primitives.
  /** Structures under a tone, and the ring drawn around each. */
  readonly #tones = new Map<StructureId, { tone: HighlightTone; ring: Mesh }>()
  readonly #toneGroup = new Group()
  /** Per-structure meshes swapped to a toned clone, to be put back on clear. */
  readonly #tonedMeshes = new Map<Mesh, { original: Material; clone: Material }>()
  #ringGeometry: RingGeometry | null = null
  #trace: PathTrace | null = null
  #traceToken = 0
  /** The progress object the running trace pass tweens; killed on clear. */
  #traceState: { t: number } | null = null
  #orbitState: { yaw: number; pitch: number } | null = null

  #available: boolean
  #disposed = false

  constructor(container: HTMLElement, options: ViewerOptions = {}, deps: ViewerDependencies = {}) {
    this.#container = container
    this.#options = options
    this.#reducedMotion = options.reducedMotion === true
    this.#mode = options.initialMode ?? 'explore'

    this.#camera = new PerspectiveCamera(CAMERA_FOV, 1, 0.1, 200)
    this.#camera.position.set(0, FIT_SIZE * 0.25, DEFAULT_CAMERA_DISTANCE)

    this.#hotspots = new HotspotLayer({
      reducedMotion: this.#reducedMotion,
      onIndexSelect: (structure) => this.#handleIndexSelect(structure),
      // Focus is the keyboard's hover. Arrowing through the index lights each
      // structure up without selecting it, which is the same treatment a mouse
      // gets and the reason hover can stay an enhancement (handover 17).
      onIndexFocus: (structure) => this.highlightStructure(structure?.id ?? null),
    })

    this.#labels = new LabelLayer(container)

    const probe = (deps.probeWebGL ?? probeWebGL)()
    this.#available = probe.available

    if (!this.#available) {
      this.#assets = new AnatomyAssetManager({
        createLoader: deps.createLoader,
      })
      // Deferred: the caller cannot have subscribed yet — `on()` is only
      // reachable after the constructor returns. Emitting synchronously here
      // would drop the event on the floor for every consumer.
      queueMicrotask(() => {
        if (this.#disposed) return
        this.#emitter.emit('webgl:unavailable', { detail: probe.detail })
      })
      this.#mountStructureList()
      return
    }

    const renderer = this.#buildScene(deps)

    // Built after the renderer so textures get the GPU's real anisotropy limit.
    // Without it every map is sampled with a plain trilinear filter and shimmers
    // at the grazing angles an orbiting camera spends most of its time at.
    this.#assets = new AnatomyAssetManager({
      createLoader: deps.createLoader,
      maxAnisotropy: readMaxAnisotropy(renderer),
      tissueMaterials: true,
    })
  }

  // ---------------------------------------------------------------- content

  /**
   * Loads an organ's model, attaches its hotspots, and frames it.
   *
   * **Never rejects.** Every failure path emits `load:failed` and resolves,
   * because every caller is a UI that has to render the structure list,
   * description, and lesson content without 3D rather than surface a stack trace
   * (docs/architecture.md §5.4 rule 5, PRD §31/§40).
   */
  async loadOrgan(organ: OrganDto): Promise<void> {
    if (this.#disposed) return

    if (!this.#available) {
      this.#emitter.emit('load:failed', {
        reason: 'webgl-unavailable',
        detail: 'The 3D model cannot be shown; the structure list is still available.',
      })
      return
    }

    const startedAt = nowMs()
    this.#loadToken += 1
    const token = this.#loadToken

    let model: LoadedOrganModel
    try {
      model = await this.#assets.load(organ.modelUrl, (loaded, total) => {
        this.#emitter.emit('load:progress', { loaded, total })
      })
    } catch (error) {
      const failure = classifyLoadFailure(error)
      if (token === this.#loadToken) {
        // The organ on stage stays; a condition meant for the one that failed
        // does not carry over to it.
        this.#attachedToken = token
        this.#pendingCondition = null
      }
      this.#emitter.emit('load:failed', failure)
      return
    }

    if (this.#disposed) return
    // A newer request overtook this one while it downloaded. Attaching it now
    // would put the organ the student navigated away from back on the stage.
    if (token !== this.#loadToken) return

    const previous = this.#model
    const previousMaterials = this.#materials

    // Revisited while it was still fading out: stop the fade so it cannot
    // finish by removing the organ that is now on screen.
    this.#crossfades.get(model.root)?.()
    // Highlights and traces belong to the organ that is leaving; their mesh
    // clones go back before the mesh registry forgets which mesh is whose.
    this.clearHighlights()
    this.clearTrace()
    // Hand the outgoing mesh its own material back before anything reads it.
    this.#structureMeshes.clear()
    // A condition belongs to the organ it was applied to. Dropped before the
    // new organ's materials are collected, so no patched clone can become a
    // baseline, and before the old organ fades, so it fades out healthy.
    this.#dropCondition(true)

    this.#model = model
    this.#assets.retain(organ.modelUrl)

    this.#modelGroup.add(model.root)
    this.#collectMaterials(model.root, organ.accentColor)
    this.#applyLayerToMaterials()

    // Hotspots snap against this organ's geometry, so they must be rebuilt for
    // every load — an anchor is only meaningful in the model it was authored
    // against (docs/architecture.md §5.4 rule 1).
    // Two arguments, not three: handover 15 Phase 4 moved the marker colours
    // into anatomy/palette.ts, so the layer no longer takes the organ's accent.
    this.#hotspots.attach(organ.structures, model.root)

    // Per-structure geometry, when the export has it. Empty for a single-mesh
    // organ, which is what makes every capability below fall back to dots with
    // no branch of its own (handover 17).
    this.#structureMeshes.attach(organ.structures, model.root)
    this.#labels.setStructures(this.#hotspots.structures)

    // The hover tint still needs the accent — the markers no longer do.
    this.#accentColor = organ.accentColor

    // Selection, isolation and hidden structures belong to the organ that just
    // left. View settings — layer, section, labels — belong to the student and
    // carry over, re-applied against this organ's own geometry.
    this.#selectedId = null
    this.#isolatedId = null
    this.#hotspots.setSolo(null)
    this.#hotspots.setSelected(null)
    this.#labels.setSelected(null)
    this.#setGroundOpacity(1)

    this.#positionGround(model)
    this.#applySection()
    this.#reannounceDegradedView()
    this.resetView()
    // Prime the markers before the first frame: a pick or a callout query that
    // arrives between load and the next render would otherwise read default
    // material state instead of the real occlusion result.
    this.#camera.updateMatrixWorld()
    this.#hotspots.update(this.#camera)

    this.#attachedToken = token
    const pendingCondition = this.#pendingCondition
    this.#pendingCondition = null
    if (pendingCondition !== null) this.applyCondition(pendingCondition)

    if (previous !== null && previous !== model) {
      await this.#crossfadeOut(previous, previousMaterials)
    }

    this.#requestRender()
    this.#emitter.emit('organ:loaded', {
      organ,
      triangles: model.triangles,
      loadMs: Math.round(nowMs() - startedAt),
    })
  }

  /**
   * Warms the cache for a model the student has not opened yet, at idle
   * priority. Fire-and-forget: a failed prefetch is not an error, because
   * nothing is waiting on it.
   */
  prefetchOrgan(modelUrl: string): void {
    if (this.#disposed || !this.#available) return
    this.#assets.prefetch(modelUrl)
  }

  // -------------------------------------------------------------- selection

  /**
   * Sets selection programmatically. Lessons and missions drive the viewer this
   * way; the audited implementation had no equivalent (docs/project-context.md
   * §5.1).
   *
   * An id with no marker clears the selection and emits `null`, rather than
   * failing quietly — ids are opaque and come from the API, so an unknown one is
   * a contract bug worth seeing.
   */
  selectStructure(id: StructureId | null): void {
    if (this.#disposed) return

    const structure = id === null ? null : this.#hotspots.structureById(id)
    this.#selectedId = structure?.id ?? null
    this.#hotspots.setSelected(this.#selectedId)
    this.#labels.setSelected(this.#selectedId)
    // No keep-awake for the selection pulse: the loop already stays up while
    // `hotspots.isAnimating`, and stops the frame the ring finishes.
    this.#requestRender()
    this.#emitter.emit('structure:selected', { structure })
  }

  getSelectedStructure(): StructureDto | null {
    return this.#selectedId === null ? null : this.#hotspots.structureById(this.#selectedId)
  }

  /**
   * The accessible name of the keyboard structure index. The library ships an
   * English default and never localises; the host passes its own wording.
   */
  setStructureIndexLabel(label: string): void {
    if (this.#disposed) return
    this.#hotspots.setIndexLabel(label)
  }

  /**
   * Transient emphasis without changing selection — a lesson pointing at
   * something the student has not clicked.
   *
   * Single-mesh semantics: marker emphasis and a pulse ring. With per-structure
   * meshes this also tints the mesh (docs/architecture.md §5.3).
   */
  highlightStructure(id: StructureId | null): void {
    if (this.#disposed) return

    const resolved = id === null ? null : (this.#hotspots.structureById(id)?.id ?? null)
    this.#hotspots.setHighlighted(resolved)

    // The same lift hover applies, so the keyboard path through the structure
    // index reaches the identical treatment (handover 17: hover is an
    // enhancement, never the only path). No chip: there is no cursor to pin it
    // to, and the name is already on the focused button.
    this.#structureMeshes.setHovered(resolved, this.#accentColor)

    this.#requestRender()
  }

  /**
   * Camera fly-to plus selection. Resolves when the camera has arrived — or
   * when a later camera move interrupts it, so an awaiting lesson step never
   * hangs. Resolves immediately for an unknown id or under reduced motion.
   */
  focusStructure(id: StructureId): Promise<void> {
    if (this.#disposed) return Promise.resolve()
    const structure = this.#hotspots.structureById(id)
    if (structure === null) return Promise.resolve()

    this.selectStructure(id)
    const target = this.#hotspots.positionOf(id)
    return target === null ? Promise.resolve() : this.#flyTo(target, FOCUS_DISTANCE)
  }

  /**
   * Isolate — real on a per-structure organ, reduced on a single mesh.
   *
   * With per-structure geometry every other structure's mesh is hidden and the
   * camera flies in. That is what this method always promised, and handover 17
   * is where it becomes true; `capability:degraded` is not emitted, so the rail
   * stops apologising for it.
   *
   * With a single mesh there is no second object to hide, so it does what it
   * always did — dims every other marker, fades the organ to 35 %, dims the
   * contact shadow — and still says so (docs/project-context.md §2.2). Both
   * organs remain usable, which is handover 17 acceptance criterion 3.
   */
  isolateStructure(id: StructureId | null): void {
    if (this.#disposed || !this.#available) return

    const structure = id === null ? null : this.#hotspots.structureById(id)
    this.#isolatedId = structure?.id ?? null
    this.#hotspots.setSolo(this.#isolatedId)

    // Only when the target itself has geometry. Isolating a dot-only structure
    // in a mixed-mode organ by hiding every mesh would leave an empty stage
    // with one marker floating in it.
    const canHideGeometry = this.#isolatedId !== null && this.#structureMeshes.has(this.#isolatedId)

    if (this.#isolatedId === null) {
      this.#structureMeshes.setIsolated(null)
      this.#restoreMaterials()
      this.#setGroundOpacity(1)
      this.#requestRender()
      return
    }

    if (canHideGeometry) {
      this.#structureMeshes.setIsolated(this.#isolatedId)
      this.#setGroundOpacity(ISOLATED_GROUND_OPACITY)
      void this.focusStructure(this.#isolatedId)
      this.#requestRender()
      return
    }

    this.#setOrganOpacity(ISOLATED_OPACITY)
    this.#setGroundOpacity(ISOLATED_GROUND_OPACITY)
    void this.focusStructure(this.#isolatedId)

    this.#emitter.emit('capability:degraded', {
      capability: 'isolate',
      reason: this.#structureMeshes.isPerStructure
        ? 'This structure has no mesh of its own in the model, so the other structures are ' +
          'dimmed rather than hidden.'
        : 'This model is a single mesh, one continuous surface, so the other structures ' +
          'are dimmed rather than hidden.',
    })
  }

  /** Quiz feedback: a green or red ring on the marker. */
  flashStructure(id: StructureId, correct: boolean): void {
    if (this.#disposed || !this.#available) return
    const duration = this.#hotspots.flash(id, correct)
    this.#keepAwake(duration)
  }

  // ------------------------------------------------------------------- view

  resetView(): void {
    if (this.#disposed || !this.#available) return
    void this.#flyToDefault()
  }

  #flyToDefault(): Promise<void> {
    return this.#flyTo(
      new Vector3(0, 0, 0),
      DEFAULT_CAMERA_DISTANCE,
      new Vector3(0, FIT_SIZE * 0.2, DEFAULT_CAMERA_DISTANCE),
    )
  }

  /**
   * One dolly step towards or away from the orbit target.
   *
   * Eased over a fifth of a second, and instant under reduced motion. A press
   * during a running zoom compounds from where that zoom is *heading*, not from
   * where the camera happens to be mid-ease, so three quick presses always
   * travel three steps.
   */
  zoom(direction: 1 | -1): void {
    if (this.#disposed || this.#controls === null) return

    const controls = this.#controls
    const offset = this.#scratch.copy(this.#camera.position).sub(controls.target)
    const from = this.#zoomDistance ?? offset.length()
    const distance = clamp(
      from * (direction === 1 ? ZOOM_IN_FACTOR : ZOOM_OUT_FACTOR),
      MIN_CAMERA_DISTANCE,
      MAX_CAMERA_DISTANCE,
    )
    if (offset.lengthSq() === 0) offset.set(0, 0, 1)
    const destination = controls.target.clone().addScaledVector(offset.normalize(), distance)

    if (this.#reducedMotion) {
      this.#camera.position.copy(destination)
      controls.update()
      this.#requestRender()
      return
    }

    this.#zoomDistance = distance
    gsap.killTweensOf(this.#camera.position)
    void this.#tween(this.#camera.position, {
      x: destination.x,
      y: destination.y,
      z: destination.z,
      duration: ZOOM_TWEEN_S,
      ease: 'power2.out',
      onUpdate: () => this.#requestRender(),
    }).then(() => {
      if (this.#zoomDistance === distance) this.#zoomDistance = null
      if (this.#disposed) return
      this.#controls?.update()
      this.#requestRender()
    })
  }

  /**
   * Auto-rotate is refused outright under `prefers-reduced-motion`. That is not a
   * degraded capability — it is the preference being honoured, and the audited
   * implementation ignored it and auto-rotated by default
   * (docs/project-context.md §5.1).
   */
  setAutoRotate(enabled: boolean): void {
    if (this.#disposed || this.#controls === null) return
    this.#controls.autoRotate = enabled && !this.#reducedMotion
    this.#requestRender()
    this.#emitViewChanged()
  }

  /**
   * Reduced semantics (docs/architecture.md §5.3).
   *
   * `wireframe` toggles wireframe on the one material — it is not anatomical
   * layering. `section` applies one global clipping plane across the whole organ,
   * revealing the inside of a hollow shell rather than internal anatomy
   * (docs/project-context.md §2.2). Both announce themselves as degraded.
   */
  setLayer(layer: ViewerLayer): void {
    if (this.#disposed || !this.#available) return

    this.#layer = layer
    this.#applyLayerToMaterials()

    // On a per-structure organ the wireframe traces the boundary of every
    // structure, so it is showing anatomical subdivision rather than only the
    // triangulation of one blob — which is the claim the caption makes. On a
    // single mesh it still is not, and still says so.
    if (layer === 'wireframe' && !this.#structureMeshes.isPerStructure) {
      this.#emitter.emit('capability:degraded', {
        capability: 'layers',
        reason:
          'These models carry no layer information, so this is a wireframe of the whole ' +
          'organ, not superficial-to-deep anatomical layers.',
      })
    }

    if (layer === 'section') {
      this.setCrossSection(true)
    } else if (this.#section.enabled) {
      this.setCrossSection(false)
    }

    this.#requestRender()
    this.#emitViewChanged()
  }

  /**
   * One global clipping plane across the organ. Reduced semantics
   * (docs/architecture.md §5.3): the models are surface shells with no modelled
   * interior, so the cut reveals the inside of the shell, not chambers.
   *
   * Two call shapes (handover 18 C5):
   *
   * - `setCrossSection(enabled, { axis, offset })` — `offset` normalised to the
   *   organ's bounds, -1..1. Omitted fields keep their current value, so a
   *   slider can move the offset without restating the axis.
   * - `setCrossSection(enabled, axis, offset)` — the original signature, with
   *   `offset` a plane constant in FIT_SIZE pivot space. Simulation directives
   *   use it. It is converted to the normalised form against the current organ.
   *
   * The cut outlives an organ switch: the plane is re-derived from each new
   * organ's bounds and re-applied to its materials, and markers on the clipped
   * side are hidden.
   */
  setCrossSection(
    enabled: boolean,
    axisOrOptions?: SectionAxis | CrossSectionOptions,
    offset?: number,
  ): void {
    if (this.#disposed || !this.#available) return

    const wasEnabled = this.#section.enabled
    let axis = this.#section.axis
    let normalised = this.#section.offset

    if (typeof axisOrOptions === 'string') {
      axis = axisOrOptions
      const { centre, half } = this.#extentAlong(axis)
      normalised = ((offset ?? 0) - centre) / half
    } else if (axisOrOptions !== undefined) {
      axis = axisOrOptions.axis ?? axis
      normalised = axisOrOptions.offset ?? normalised
    }

    this.#section = {
      enabled,
      axis,
      offset: Number.isFinite(normalised) ? clamp(normalised, -1, 1) : 0,
    }
    this.#applySection()

    // Announced on the way in, not on every slider step: the caveat does not
    // change as the plane moves.
    if (enabled && !wasEnabled) this.#announceSectionDegraded()

    this.#requestRender()
    this.#emitViewChanged()
  }

  /**
   * Labels mode: a name chip for every visible structure, with a leader line to
   * its dot. Chips fade with the same occlusion test as the dots, hide with
   * hidden or clipped structures, and step aside for one another.
   */
  setLabelsVisible(visible: boolean): void {
    if (this.#disposed) return
    this.#labels.setVisible(visible)
    this.#requestRender()
    this.#emitViewChanged()
  }

  /**
   * Hides or shows one structure. Its dot and label always go; on a
   * per-structure organ its mesh node goes too. A single-mesh organ has no
   * geometry to hide for one structure, so there the dot and label are all it
   * can mean (docs/project-context.md §2.2). Reset on every organ load.
   */
  setStructureVisible(id: StructureId, visible: boolean): void {
    if (this.#disposed) return
    if (this.#hotspots.structureById(id) === null) return

    this.#hotspots.setHidden(id, !visible)
    this.#structureMeshes.setHidden(id, !visible)
    this.#requestRender()
  }

  getHiddenStructures(): readonly StructureId[] {
    return this.#hotspots.hiddenIds
  }

  // ------------------------------------------------------------------ modes

  /**
   * - `explore` — clicking a marker selects it and opens the callout.
   * - `quiz` — clicking reports `structure:picked` and never changes selection,
   *   so a wrong answer leaves no sticky highlight to copy from.
   * - `mission` — as `quiz`; steps are driven programmatically by
   *   `focusStructure` and `flashStructure`.
   * - `author` — markers stop responding, the cursor becomes a crosshair, and a
   *   click raycasts the mesh and reports the hit as `author:point` in FIT_SIZE
   *   pivot space. This is the admin hotspot tool (Handover 13); upstream gated
   *   the same thing behind `?authoring=1` and copied a code literal to the
   *   clipboard (docs/project-context.md §2.4).
   */
  setMode(mode: ViewerMode): void {
    if (this.#disposed) return

    this.#mode = mode
    this.#hotspots.setInteractive(mode !== 'author')

    if (this.#canvas !== null) {
      this.#canvas.style.cursor = mode === 'author' ? 'crosshair' : 'grab'
    }

    if (mode !== 'explore') {
      // Selection is explore's idea of state. Carrying it into a quiz would show
      // the student a highlighted structure while they are being asked to find
      // one.
      this.selectStructure(null)
    }

    this.#requestRender()
  }

  getMode(): ViewerMode {
    return this.#mode
  }

  // --------------------------------------------------------------- learning

  /**
   * Reduced semantics (docs/architecture.md §5.3).
   *
   * `gltf.animations.length` is 0 for every model in the set
   * (docs/project-context.md §2.2), so there is no clip to play. This runs a
   * scripted camera and marker choreography instead and always announces itself
   * as degraded. Pass `steps` to supply the choreography; omit it and the only
   * built-in id is `'tour'`, a walk through every structure on the organ.
   */
  async triggerAnimation(animationId: string, steps?: readonly AnimationStep[]): Promise<void> {
    if (this.#disposed || !this.#available) return

    const list =
      steps ?? (animationId === GUIDED_TOUR_ID ? buildGuidedTour(this.#hotspots.structures) : null)

    if (list === null || list.length === 0) {
      this.#emitter.emit('capability:degraded', {
        capability: 'animation',
        reason:
          `No choreography is defined for "${animationId}", and the model set contains no ` +
          'animation clips to fall back on.',
      })
      return
    }

    this.#emitter.emit('capability:degraded', {
      capability: 'animation',
      reason:
        'The models contain no animation clips, so this is a scripted camera and marker ' +
        'sequence rather than anatomical motion.',
    })

    this.#animationToken += 1
    const token = this.#animationToken

    for (const step of list) {
      if (this.#disposed || token !== this.#animationToken) return

      if (step.focus !== undefined) {
        const position = this.#hotspots.positionOf(step.focus)
        this.highlightStructure(step.focus)
        if (position !== null) await this.#flyTo(position, FOCUS_DISTANCE)
      }

      const hold = this.#reducedMotion ? 0 : (step.holdMs ?? 0)
      if (hold > 0) await delay(hold)
    }

    if (token === this.#animationToken) this.highlightStructure(null)
  }

  /**
   * Applies one simulation step's visual directives (docs/architecture.md §12).
   *
   * The vocabulary is closed to five directives, chosen because a single-mesh
   * model can actually perform them. Unknown keys are ignored rather than
   * approximated — see `simulation.ts`. State transitions are computed in PHP and
   * are reproducible; nothing here decides anything.
   */
  applySimulationState(state: SimulationState): void {
    if (this.#disposed || !this.#available) return

    const directives: VisualDirectives = state.visualDirectives ?? {}

    if ('tint' in directives) this.#setTint(directives.tint ?? null)
    if ('pulseRate' in directives) {
      this.#hotspots.setPulseRate(directives.pulseRate ?? 0)
      this.#keepAwake(SETTLE_MS)
    }
    if ('highlight' in directives) this.highlightStructure(directives.highlight ?? null)
    if ('crossSection' in directives) {
      const section = directives.crossSection
      if (section === null || section === undefined || section === false) {
        this.setCrossSection(false)
      } else if (section === true) {
        this.setCrossSection(true)
      } else {
        this.setCrossSection(section.enabled, section.axis, section.offset)
      }
    }
    if (directives.focus !== null && directives.focus !== undefined) {
      void this.focusStructure(directives.focus)
    }

    this.#requestRender()
  }

  // -------------------------------------------------------------- pathology

  /**
   * Shows what a condition does to this organ (handover 19 C5): one of the
   * eighteen presets, generated from the healthy mesh and labelled illustrative
   * by the host (decision D4).
   *
   * - `intensity` 0–1 eases over ~400 ms (instant under reduced motion).
   *   Calling again with the same preset, target and seed only retunes it.
   * - `target` limits the effect: to that structure's own geometry on a
   *   per-structure organ, or to a soft region around its anchor on a single
   *   mesh. An unknown target falls back to the whole organ and says so.
   * - `seed` fixes the random layout; omitted, each preset has its own.
   *
   * Called mid-load, it waits for the organ that is arriving.
   */
  applyCondition(options: ConditionOptions): void {
    if (this.#disposed || !this.#available) return

    if (!isPathologyPreset(options.preset)) {
      this.#emitter.emit('capability:degraded', {
        capability: 'condition',
        reason: `"${String(options.preset)}" is not a known condition preset, so nothing was shown.`,
      })
      return
    }

    if (this.#model === null || this.#loadToken !== this.#attachedToken) {
      this.#pendingCondition = options
      return
    }

    const preset = options.preset
    const intensity = Number.isFinite(options.intensity) ? clamp(options.intensity, 0, 1) : 1
    const seed =
      options.seed !== undefined && Number.isFinite(options.seed)
        ? Math.floor(Math.abs(options.seed))
        : defaultSeed(preset)
    const target =
      options.target === undefined || options.target === null || options.target === ''
        ? null
        : options.target

    const current = this.#condition
    const retune =
      current !== null &&
      this.#pathology.active &&
      current.preset === preset &&
      current.target === target &&
      current.seed === seed

    if (retune) {
      this.#condition = { ...current, intensity }
    } else {
      this.#releaseHover()
      const resolved = this.#conditionSubject(target)
      this.#pathology.apply({ preset, subject: resolved.subject, seed })
      this.#conditionTween.value = 0
      this.#condition = { preset, intensity, target, targetMode: resolved.mode, seed }

      if (resolved.missing) {
        this.#emitter.emit('capability:degraded', {
          capability: 'condition',
          reason:
            'The structure this condition affects is not part of this model, so it is shown ' +
            'across the whole organ.',
        })
      }
    }

    this.#tweenCondition(intensity)
    this.#emitConditionChanged()
  }

  /** Eases the condition back to healthy, then restores the organ's own materials exactly. */
  clearCondition(): void {
    if (this.#disposed) return
    this.#pendingCondition = null
    if (this.#condition === null && !this.#pathology.active) return

    this.#condition = null
    this.#emitConditionChanged()
    this.#tweenCondition(0, () => this.#dropCondition(false))
  }

  /**
   * Split-screen compare on the same canvas: healthy left of the divider, the
   * condition right of it. `split` is the divider's position, 0–1 across the
   * canvas, and is kept when omitted. The host draws the handle — see
   * `compareSplitFromClientX` and `getCompareDividerX`.
   *
   * Costs a second pass only while enabled *and* a condition is showing.
   */
  setCompareMode(options: CompareModeOptions): void {
    if (this.#disposed) return
    const next: CompareState = {
      enabled: options.enabled,
      split: options.split === undefined ? this.#compare.split : clampSplit(options.split),
    }
    if (next.enabled === this.#compare.enabled && next.split === this.#compare.split) return

    this.#compare = next
    this.#requestRender()
    this.#emitConditionChanged()
  }

  getConditionState(): ConditionState {
    return { condition: this.#condition, compare: { ...this.#compare } }
  }

  /** A pointer's `clientX` as a compare split, 0–1 across the canvas. */
  compareSplitFromClientX(clientX: number): number {
    const canvas = this.#canvas
    if (canvas === null) return this.#compare.split
    const rect = canvas.getBoundingClientRect()
    return splitFromClientX(clientX, { left: rect.left, width: rect.width || this.#viewWidth })
  }

  /** The divider's x in CSS pixels from the canvas's left edge, or null when compare is off. */
  getCompareDividerX(): number | null {
    if (!this.#compare.enabled) return null
    return dividerX(this.#compare.split, this.#viewWidth)
  }

  /** True when `clientX` is within `tolerance` px of the divider — for the host's drag start. */
  hitsCompareDivider(clientX: number, tolerance?: number): boolean {
    const canvas = this.#canvas
    if (!this.#compare.enabled || canvas === null) return false
    const rect = canvas.getBoundingClientRect()
    return hitsDivider(
      clientX,
      { left: rect.left, width: rect.width || this.#viewWidth },
      this.#compare.split,
      tolerance,
    )
  }

  // ----------------------------------------------------------------- events

  on<E extends ViewerEventName>(
    event: E,
    handler: (payload: ViewerEventMap[E]) => void,
  ): Unsubscribe {
    return this.#emitter.on(event, handler)
  }

  /**
   * Where a marker currently sits on the canvas, in CSS pixels.
   *
   * Beyond §5.2, and deliberately: the screen-anchored callout is one of the
   * capabilities worth keeping from the audit (docs/project-context.md §2.4), and
   * without this the host page cannot position one imperatively. Handovers 05,
   * 07, 09 and 12 are told not to reopen this lane
   * (docs/handovers/parallel-execution-plan.md C6), so it ships now.
   */
  getStructureScreenPosition(id: StructureId): HotspotScreenPosition | null {
    if (this.#disposed || this.#canvas === null) return null
    this.#camera.updateMatrixWorld()
    const { clientWidth, clientHeight } = this.#canvas
    return this.#hotspots.screenPosition(id, this.#camera, clientWidth, clientHeight)
  }

  /** False when WebGL could not be initialised; the page should render its text fallback. */
  get isAvailable(): boolean {
    return this.#available
  }

  // ----------------------------------------------------- command primitives
  //
  // Handover 21. The tutor never calls these: it requests actions, the server
  // validates them, and `commands/ViewerCommandRunner` re-validates each one
  // and calls the matching primitive. Every primitive here ignores an id the
  // loaded organ does not have, the same way `focusStructure` does.

  /**
   * Emphasises up to a handful of structures in one of two tones derived from
   * the organ accent. Replaces whatever was under the same tone; the other
   * tone is kept, so a reply can mark "this" and "compared with that".
   *
   * Every structure gets a ring at its marker — the one thing a single-mesh
   * organ and a per-structure organ both have. A structure with its own mesh
   * also gets an emissive tint on a cloned material, never the shared one.
   */
  highlightStructures(ids: readonly StructureId[], tone: HighlightTone): void {
    if (this.#disposed || !this.#available) return

    for (const [id, entry] of [...this.#tones]) {
      if (entry.tone === tone) this.#removeTone(id)
    }

    for (const id of ids) {
      if (this.#hotspots.structureById(id) === null || this.#tones.has(id)) continue
      this.#addTone(id, tone)
    }

    this.#requestRender()
  }

  clearHighlights(): void {
    for (const id of [...this.#tones.keys()]) this.#removeTone(id)
    this.#requestRender()
  }

  /** Structures under a tone, for tests and hosts that mirror state. */
  getHighlights(): ReadonlyMap<StructureId, HighlightTone> {
    return new Map([...this.#tones].map(([id, entry]) => [id, entry.tone]))
  }

  /**
   * Flies the camera to show every structure in `ids` at once: the bounding
   * sphere of their meshes, or of their anchors for dot-only structures.
   * Resolves when the camera arrives, immediately when no id resolves.
   */
  frameStructures(ids: readonly StructureId[]): Promise<void> {
    if (this.#disposed || !this.#available || this.#controls === null) return Promise.resolve()

    const box = new Box3()
    const meshes = this.#meshesById()
    for (const id of ids) {
      const object = meshes.get(id)
      if (object !== undefined) {
        box.expandByObject(object)
        continue
      }
      const position = this.#hotspots.positionOf(id)
      if (position !== null) box.expandByPoint(position)
    }

    if (box.isEmpty()) return Promise.resolve()

    const centre = box.getCenter(new Vector3())
    const radius = box.getSize(new Vector3()).length() / 2
    const halfFov = (this.#camera.fov * Math.PI) / 360
    // One structure has no extent of its own: frame it the way focus does.
    const distance =
      radius < 1e-6
        ? FOCUS_DISTANCE
        : clamp(
            (radius * FRAME_PADDING) / Math.sin(halfFov),
            MIN_CAMERA_DISTANCE,
            MAX_CAMERA_DISTANCE,
          )

    return this.#flyTo(centre, distance)
  }

  /**
   * Orbits the camera around its current target to a named direction or to a
   * yaw/pitch in degrees (yaw wrapped to ±180, pitch clamped to ±80), keeping
   * the current distance. `reset` is the default framing. Tweened along the
   * orbit, never through the organ; instant under reduced motion.
   */
  async orbitTo(target: OrbitTarget): Promise<void> {
    if (this.#disposed || !this.#available) return
    const controls = this.#controls
    if (controls === null) return

    let angles: OrbitAngles
    if ('preset' in target) {
      const preset = presetAngles(target.preset)
      if (preset === null) {
        await this.#flyToDefault()
        return
      }
      angles = preset
    } else {
      angles = { yaw: normaliseYaw(target.yaw), pitch: clampPitch(target.pitch) }
    }

    const centre: [number, number, number] = [
      controls.target.x,
      controls.target.y,
      controls.target.z,
    ]
    const position: [number, number, number] = [
      this.#camera.position.x,
      this.#camera.position.y,
      this.#camera.position.z,
    ]
    const distance = Math.max(
      MIN_CAMERA_DISTANCE,
      this.#camera.position.distanceTo(controls.target),
    )
    const place = (yaw: number, pitch: number): void => {
      const [x, y, z] = orbitPosition(centre, distance, { yaw, pitch })
      this.#camera.position.set(x, y, z)
      this.#requestRender()
    }

    if (this.#orbitState !== null) gsap.killTweensOf(this.#orbitState)
    gsap.killTweensOf(this.#camera.position)
    this.#zoomDistance = null

    if (this.#reducedMotion) {
      place(angles.yaw, angles.pitch)
      controls.update()
      return
    }

    const from = anglesOf(position, centre)
    const state = { yaw: from.yaw, pitch: from.pitch }
    this.#orbitState = state

    await this.#tween(state, {
      yaw: shortestYaw(from.yaw, angles.yaw),
      pitch: angles.pitch,
      duration: CAMERA_TWEEN_S,
      ease: 'power2.inOut',
      onUpdate: () => place(state.yaw, state.pitch),
    })

    if (this.#orbitState === state) this.#orbitState = null
    if (!this.#disposed) controls.update()
  }

  getCameraState(): CameraState {
    const target = this.#controls?.target ?? new Vector3(0, 0, 0)
    return {
      position: [this.#camera.position.x, this.#camera.position.y, this.#camera.position.z],
      target: [target.x, target.y, target.z],
      zoom: this.#camera.zoom,
    }
  }

  /**
   * Restores a camera state. Non-finite numbers are refused rather than
   * applied; the distance is clamped to the orbit limits.
   */
  async setCameraState(
    state: CameraState,
    options: { readonly animate?: boolean } = {},
  ): Promise<void> {
    if (this.#disposed || !this.#available) return
    const controls = this.#controls
    if (controls === null) return

    const values = [...state.position, ...state.target, state.zoom]
    if (!values.every((value) => Number.isFinite(value))) return

    const target = new Vector3(...state.target)
    const offset = new Vector3(...state.position).sub(target)
    const length = offset.length()
    if (length === 0) offset.set(0, 0, 1)
    offset.setLength(clamp(length, MIN_CAMERA_DISTANCE, MAX_CAMERA_DISTANCE))
    const position = target.clone().add(offset)

    this.#camera.zoom = clamp(state.zoom, 0.25, 4)
    this.#camera.updateProjectionMatrix()
    this.#zoomDistance = null

    if (options.animate !== true || this.#reducedMotion) {
      gsap.killTweensOf(this.#camera.position)
      gsap.killTweensOf(controls.target)
      this.#camera.position.copy(position)
      controls.target.copy(target)
      controls.update()
      this.#requestRender()
      return
    }

    await this.#flyTo(target, offset.length(), offset)
  }

  /**
   * Draws a path through the structures in `ids`, in order — mesh centroids
   * where a structure has a mesh, its anchor otherwise — and sends a pulse
   * along it, emitting `trace:step` as each node is reached. Ids the organ
   * does not have are skipped; fewer than two left draws nothing.
   *
   * Resolves after one pass (with `loop`, the pulse keeps going until
   * `clearTrace`). The render loop runs only while the pulse moves; the drawn
   * path then stays at no frame cost. Under reduced motion the path is drawn
   * statically, with no pulse, and every step is emitted at once.
   */
  async tracePath(ids: readonly StructureId[], options: TraceOptions = {}): Promise<void> {
    if (this.#disposed || !this.#available) return

    this.clearTrace()
    const nodes = this.#traceNodes(ids)
    if (nodes.length < 2) return

    this.#traceToken += 1
    const token = this.#traceToken
    const trace = new PathTrace(
      nodes.map((node) => node.point),
      { color: this.#toneColor('primary'), reducedMotion: this.#reducedMotion },
    )
    this.#trace = trace
    this.#scene.add(trace.group)
    this.#requestRender()

    if (this.#reducedMotion) {
      nodes.forEach((node, index) =>
        this.#emitter.emit('trace:step', { index, structureId: node.id }),
      )
      return
    }

    const duration =
      clamp(
        options.durationMs ?? TRACE_SEGMENT_MS * (nodes.length - 1),
        TRACE_MIN_MS,
        TRACE_MAX_MS,
      ) / 1000

    const pass = async (): Promise<void> => {
      const state = { t: 0 }
      this.#traceState = state
      let reached = 0
      trace.setProgress(0)
      this.#emitter.emit('trace:step', { index: 0, structureId: nodes[0]!.id })

      await this.#tween(state, {
        t: 1,
        duration,
        ease: 'none',
        onUpdate: () => {
          if (token !== this.#traceToken) return
          const index = trace.setProgress(state.t)
          while (reached < index) {
            reached += 1
            this.#emitter.emit('trace:step', { index: reached, structureId: nodes[reached]!.id })
          }
          this.#requestRender()
        },
      })

      if (token !== this.#traceToken || this.#disposed) return
      while (reached < nodes.length - 1) {
        reached += 1
        this.#emitter.emit('trace:step', { index: reached, structureId: nodes[reached]!.id })
      }
    }

    await pass()

    if (options.loop === true) {
      void (async () => {
        while (token === this.#traceToken && !this.#disposed) await pass()
      })()
    }
  }

  /** Removes the traced path and stops its pulse. */
  clearTrace(): void {
    this.#traceToken += 1
    if (this.#traceState !== null) gsap.killTweensOf(this.#traceState)
    this.#traceState = null
    if (this.#trace === null) return
    this.#trace.dispose()
    this.#trace = null
    this.#requestRender()
  }

  /** True while a traced path is on the stage. */
  get hasTrace(): boolean {
    return this.#trace !== null
  }

  /** The ids `triggerAnimation` accepts without a step list. */
  listAnimations(): string[] {
    return [GUIDED_TOUR_ID]
  }

  #addTone(id: StructureId, tone: HighlightTone): void {
    const position = this.#hotspots.positionOf(id)
    this.#ringGeometry ??= new RingGeometry(0.72, 1, 40)
    const ring = new Mesh(
      this.#ringGeometry,
      new MeshBasicMaterial({
        color: this.#toneColor(tone),
        transparent: true,
        opacity: 0.95,
        depthTest: false,
        depthWrite: false,
      }),
    )
    ring.renderOrder = TONE_RING_RENDER_ORDER
    if (position !== null) ring.position.copy(position)
    this.#toneGroup.add(ring)
    if (this.#toneGroup.parent === null) this.#scene.add(this.#toneGroup)
    this.#tones.set(id, { tone, ring })

    const object = this.#meshesById().get(id)
    if (object === undefined) return

    // The hover swap is undone first, so it can never end up restoring a
    // toned clone this method is about to dispose.
    this.#structureMeshes.setHovered(null, this.#accentColor)
    object.traverse((child) => {
      if (
        !(child instanceof Mesh) ||
        Array.isArray(child.material) ||
        this.#tonedMeshes.has(child)
      ) {
        return
      }
      const original = child.material as Material
      const clone = original.clone()
      const tinted = clone as Material & { emissive?: Color }
      tinted.emissive?.copy(this.#toneColor(tone)).multiplyScalar(TONE_EMISSIVE)
      clone.needsUpdate = true
      child.material = clone
      this.#tonedMeshes.set(child, { original, clone })
    })
  }

  #removeTone(id: StructureId): void {
    const entry = this.#tones.get(id)
    if (entry === undefined) return
    this.#tones.delete(id)
    entry.ring.removeFromParent()
    ;(entry.ring.material as Material).dispose()

    const object = this.#meshesById().get(id)
    if (object === undefined) return

    this.#structureMeshes.setHovered(null, this.#accentColor)
    object.traverse((child) => {
      if (!(child instanceof Mesh)) return
      const swap = this.#tonedMeshes.get(child)
      if (swap === undefined) return
      child.material = swap.original
      swap.clone.dispose()
      this.#tonedMeshes.delete(child)
    })
  }

  /** Primary is the organ accent; secondary its complement, lifted for contrast. */
  #toneColor(tone: HighlightTone): Color {
    const accent = new Color(this.#accentColor)
    return tone === 'primary' ? accent : accent.offsetHSL(0.5, -0.1, 0.12)
  }

  /** Structure id → its own node, for a per-structure organ. Empty for a single mesh. */
  #meshesById(): Map<StructureId, Object3D> {
    const byId = new Map<StructureId, Object3D>()
    for (const object of this.#structureMeshes.objects()) {
      const id = this.#structureMeshes.resolve(object)
      if (id !== null) byId.set(id, object)
    }
    return byId
  }

  #traceNodes(ids: readonly StructureId[]): { id: StructureId; point: Vector3 }[] {
    const meshes = this.#meshesById()
    const nodes: { id: StructureId; point: Vector3 }[] = []
    for (const id of ids) {
      if (this.#hotspots.structureById(id) === null) continue
      const object = meshes.get(id)
      const point =
        object !== undefined
          ? new Box3().setFromObject(object).getCenter(new Vector3())
          : this.#hotspots.positionOf(id)
      if (point === null) continue
      const previous = nodes.at(-1)
      if (previous !== undefined && previous.point.distanceToSquared(point) < 1e-8) continue
      nodes.push({ id, point })
    }
    return nodes
  }

  /** Rings face the camera and keep a constant on-screen size. Per drawn frame only. */
  #updateToneRings(): void {
    if (this.#tones.size === 0) return
    for (const { ring } of this.#tones.values()) {
      ring.quaternion.copy(this.#camera.quaternion)
      ring.scale.setScalar(this.#camera.position.distanceTo(ring.position) * TONE_RING_SCALE)
    }
  }

  // ---------------------------------------------------------------- disposal

  /**
   * Frees every GPU resource, listener, observer, timer, and tween this viewer
   * created. Mandatory on unmount, on every path (docs/architecture.md §5.4
   * rule 6). `AnatomyViewer.test.ts` asserts renderer, geometry, and texture
   * counts return to zero.
   */
  dispose(): void {
    if (this.#disposed) return
    this.#disposed = true

    if (this.#rafId !== null) cancelAnimationFrame(this.#rafId)
    this.#rafId = null

    // Both hover timers, before anything they touch is torn down. A trailing
    // pick firing after disposal would raycast a scene that no longer exists.
    if (this.#hoverTimer !== null) clearTimeout(this.#hoverTimer)
    if (this.#hoverClearTimer !== null) clearTimeout(this.#hoverClearTimer)
    this.#hoverTimer = null
    this.#hoverClearTimer = null

    gsap.killTweensOf(this.#camera.position)
    if (this.#controls !== null) gsap.killTweensOf(this.#controls.target)
    for (const cancel of [...this.#crossfades.values()]) cancel()
    this.#crossfades.clear()

    this.#resizeObserver?.disconnect()
    this.#intersectionObserver?.disconnect()
    this.#resizeObserver = null
    this.#intersectionObserver = null

    if (typeof document !== 'undefined') {
      document.removeEventListener('visibilitychange', this.#handleVisibilityChange)
    }

    if (this.#canvas !== null) {
      this.#canvas.removeEventListener('pointerdown', this.#handlePointerDown)
      this.#canvas.removeEventListener('pointerup', this.#handlePointerUp)
      this.#canvas.removeEventListener('pointermove', this.#handlePointerMove)
      this.#canvas.removeEventListener('pointerleave', this.#handlePointerLeave)
    }

    this.#controls?.dispose()
    this.#controls = null

    this.#hotspots.dispose()
    this.#labels.dispose()

    // Handover 21: toned clones and rings, and any traced path.
    this.clearHighlights()
    this.clearTrace()
    if (this.#orbitState !== null) gsap.killTweensOf(this.#orbitState)
    this.#ringGeometry?.dispose()
    this.#ringGeometry = null
    this.#toneGroup.removeFromParent()

    // Restores the hovered mesh's own material and disposes the clone this
    // viewer made. Everything else in the registry belongs to the model and is
    // the asset manager's to free, below.
    this.#structureMeshes.clear()

    // Originals back on every mesh before the asset manager frees them; the
    // patched clones and any stones or cysts are this viewer's own to free.
    gsap.killTweensOf(this.#conditionTween)
    this.#pathology.dispose()
    this.#condition = null
    this.#pendingCondition = null

    this.#hoverChip?.remove()
    this.#hoverChip = null

    // Order matters: detach the model before disposing the manager, so the
    // manager frees geometry that is no longer referenced by a live scene graph.
    if (this.#model !== null) this.#modelGroup.remove(this.#model.root)
    this.#model = null
    this.#materials = []
    this.#assets.dispose()

    if (this.#contactShadow !== null) {
      const material = this.#contactShadow.material
      if (!Array.isArray(material)) disposeMaterial(material)
      this.#contactShadow.geometry.dispose()
      this.#contactShadow.removeFromParent()
    }
    this.#contactShadow = null

    this.#environment?.dispose()
    this.#environment = null
    this.#scene.environment = null
    this.#scene.clear()

    this.#renderer?.dispose()
    // Tell the driver to drop the context now rather than at the next GC. Browsers
    // cap live contexts per page (docs/architecture.md §5.4 rule 7), and a
    // lesson that navigates between eight organs would exhaust that cap.
    this.#renderer?.forceContextLoss()
    this.#renderer = null

    this.#canvas?.remove()
    this.#canvas = null
    this.#structureList?.remove()
    this.#structureList = null

    this.#emitter.clear()
  }

  // ------------------------------------------------------------- internals

  #buildScene(deps: ViewerDependencies): WebGLRenderer {
    const canvas = document.createElement('canvas')
    canvas.className = 'anatomy-viewer__canvas'
    canvas.style.display = 'block'
    canvas.style.width = '100%'
    canvas.style.height = '100%'
    canvas.style.touchAction = 'none'
    canvas.style.cursor = this.#mode === 'author' ? 'crosshair' : 'grab'
    this.#container.append(canvas)
    this.#canvas = canvas

    const renderer =
      deps.createRenderer?.(canvas) ??
      createDefaultRenderer(canvas, this.#options.lowPower === true)
    configureColorPipeline(renderer)
    this.#renderer = renderer

    this.#scene.add(this.#modelGroup, this.#hotspots.group, this.#pathology.group)
    this.#buildLighting(renderer)
    this.#buildGround()
    this.#mountStructureList()

    const controls = new OrbitControls(this.#camera, canvas)
    controls.enableDamping = true
    controls.dampingFactor = 0.08
    // Pan is on. The audited implementation disabled it; the PRD requires it, and
    // without it a student cannot bring an off-centre structure to the middle of
    // the screen (docs/project-context.md §5.1).
    controls.enablePan = true
    controls.screenSpacePanning = true
    controls.minDistance = MIN_CAMERA_DISTANCE
    controls.maxDistance = MAX_CAMERA_DISTANCE
    controls.autoRotate = false
    controls.autoRotateSpeed = 0.6
    controls.addEventListener('change', () => {
      this.#dirty = true
      this.#keepAwake(SETTLE_MS)
    })
    this.#controls = controls

    canvas.addEventListener('pointerdown', this.#handlePointerDown)
    canvas.addEventListener('pointerup', this.#handlePointerUp)
    canvas.addEventListener('pointermove', this.#handlePointerMove)
    canvas.addEventListener('pointerleave', this.#handlePointerLeave)

    this.#observeContainer()
    if (typeof document !== 'undefined') {
      document.addEventListener('visibilitychange', this.#handleVisibilityChange)
    }

    this.#resize()
    this.#startLoop()
    return renderer
  }

  #buildLighting(renderer: WebGLRenderer): void {
    // Analytic lights first: they are the floor the scene falls back to if the
    // environment map cannot be generated, and on their own they still read as
    // lit rather than flat.
    const hemisphere = new HemisphereLight(0xffffff, 0x30343c, 1.1)
    const key = new DirectionalLight(0xffffff, 1.6)
    key.position.set(2.5, 3.5, 2.5)
    // No shadow maps. The models are closed shells, so a shadow map buys
    // self-shadowing acne and a second render pass; a baked contact shadow under
    // the organ gives the grounding cue for a fraction of the cost
    // (docs/project-context.md §2.4).
    key.castShadow = false
    this.#scene.add(hemisphere, key)

    const room = buildRoomScene()
    try {
      const pmrem = new PMREMGenerator(renderer)
      // Generated once and reused for every organ: PMREM convolution is the most
      // expensive thing that happens at start-up, and the room is the same room.
      const environment = pmrem.fromScene(room, 0.04).texture
      this.#scene.environment = environment
      this.#environment = environment
      pmrem.dispose()
    } catch {
      // Float render targets are unavailable on some low-end GPUs and in every
      // headless test. The analytic lights above already cover this case, so
      // there is nothing for the user to be told.
    } finally {
      // The room is scaffolding either way: PMREMGenerator does not dispose the
      // scene it convolves, and on the failure path it never touched it.
      disposeObject3D(room)
    }
  }

  /**
   * The plinth: one gradient-textured plane and nothing else.
   *
   * Hidden until a model has been measured. The canvas is transparent over a
   * white card, so a shadow drawn before there is anything to cast it is just a
   * grey lens laid over the paper — which is exactly what the previous hard disc
   * looked like on an empty stage.
   */
  #buildGround(): void {
    const shadowTexture = createContactShadowTexture()
    if (shadowTexture === null) return

    const shadow = new Mesh(
      new PlaneGeometry(1, 1),
      new MeshBasicMaterial({
        map: shadowTexture,
        transparent: true,
        opacity: CONTACT_SHADOW_OPACITY,
        depthWrite: false,
        // The shadow is a drawn approximation, not a lit surface. Running it
        // through ACES would roll off the darkness it exists to provide.
        toneMapped: false,
      }),
    )
    shadow.name = CONTACT_SHADOW_NAME
    shadow.rotation.x = -Math.PI / 2
    shadow.renderOrder = -1
    shadow.visible = false
    this.#scene.add(shadow)
    this.#contactShadow = shadow
  }

  /**
   * Fits the contact shadow to the organ standing on it.
   *
   * The plane is rotated flat, so its local x and y are world x and z — scaling
   * them independently is what turns one radial gradient into an ellipse under a
   * kidney and a rounder pool under a brain.
   */
  #positionGround(model: LoadedOrganModel): void {
    const shadow = this.#contactShadow
    if (shadow === null) return

    const bounds = new Box3().setFromObject(model.root)
    const size = bounds.getSize(new Vector3())

    shadow.scale.set(size.x * CONTACT_SHADOW_FOOTPRINT, size.z * CONTACT_SHADOW_FOOTPRINT, 1)
    shadow.position.y = bounds.min.y - 0.01
    shadow.visible = true
  }

  #mountStructureList(): void {
    const list = document.createElement('div')
    list.className = 'anatomy-viewer__structures'
    // The dots are mirrored as real buttons so the 3D interaction has a keyboard
    // and screen-reader equivalent (PRD §31). The host page styles this; the
    // viewer does not hide it.
    this.#container.append(list)
    this.#structureList = list
    this.#hotspots.mountIndex(list)
  }

  #startLoop(): void {
    const tick = (): void => {
      this.#rafId = requestAnimationFrame(tick)
      this.#renderFrame()
    }
    this.#rafId = requestAnimationFrame(tick)
  }

  /**
   * One frame of the render-on-demand loop.
   *
   * Skipped entirely when the canvas is off-screen or the tab is hidden — an
   * `IntersectionObserver` and `visibilitychange` gate, so a viewer scrolled out
   * of view stops costing anything (docs/project-context.md §2.4).
   */
  #renderFrame(): void {
    const renderer = this.#renderer
    const controls = this.#controls
    if (renderer === null || controls === null) return
    if (!this.#visible) return
    if (typeof document !== 'undefined' && document.hidden) return

    const busy = nowMs() < this.#busyUntil
    const animating = controls.autoRotate || this.#tweens > 0 || this.#hotspots.isAnimating

    if (!this.#dirty && !busy && !animating) return

    controls.update()
    this.#hotspots.update(this.#camera)
    this.#updateToneRings()

    const condition = this.#pathology.active
    if (condition) this.#pathology.sync()

    if (condition && this.#compare.enabled && supportsScissor(renderer)) {
      renderSplit(
        renderer,
        this.#scene,
        this.#camera,
        this.#viewWidth,
        this.#viewHeight,
        this.#compare.split,
        this.#pathology,
      )
    } else {
      renderer.render(this.#scene, this.#camera)
    }
    this.#updateLabels()
    this.#dirty = false
  }

  /** Labels follow the markers, inside a drawn frame and never outside one. */
  #updateLabels(): void {
    if (!this.#labels.visible) return
    const centre = this.#scratch
    if (this.#controls === null) centre.set(0, 0, 0)
    else centre.copy(this.#controls.target)
    centre.project(this.#camera)
    this.#labels.update(
      this.#hotspots,
      this.#camera,
      this.#viewWidth,
      this.#viewHeight,
      ((centre.x + 1) / 2) * this.#viewWidth,
    )
  }

  #requestRender(): void {
    this.#dirty = true
  }

  #keepAwake(ms: number): void {
    this.#busyUntil = Math.max(this.#busyUntil, nowMs() + ms)
    this.#dirty = true
  }

  #observeContainer(): void {
    if (typeof ResizeObserver !== 'undefined') {
      this.#resizeObserver = new ResizeObserver(() => this.#resize())
      this.#resizeObserver.observe(this.#container)
    }

    if (typeof IntersectionObserver !== 'undefined') {
      this.#intersectionObserver = new IntersectionObserver(
        (entries) => {
          const entry = entries.at(-1)
          if (entry === undefined) return
          this.#visible = entry.isIntersecting
          if (this.#visible) this.#keepAwake(SETTLE_MS)
        },
        { threshold: 0 },
      )
      this.#intersectionObserver.observe(this.#container)
    }
  }

  #resize(): void {
    const renderer = this.#renderer
    if (renderer === null) return

    const width = Math.max(1, this.#container.clientWidth)
    const height = Math.max(1, this.#container.clientHeight)

    renderer.setSize(width, height, false)
    this.#viewWidth = width
    this.#viewHeight = height
    this.#camera.aspect = width / height
    this.#camera.fov = fovFor(this.#camera.aspect)
    this.#camera.updateProjectionMatrix()
    this.#requestRender()
  }

  #handleVisibilityChange = (): void => {
    if (typeof document !== 'undefined' && !document.hidden) this.#keepAwake(SETTLE_MS)
  }

  #handlePointerDown = (event: PointerEvent): void => {
    this.#pointerDown = { x: event.clientX, y: event.clientY, at: nowMs() }
  }

  #handlePointerUp = (event: PointerEvent): void => {
    const down = this.#pointerDown
    this.#pointerDown = null
    if (down === null) return

    // An orbit drag ends with a pointerup too. Anything that travelled further
    // than the slop, or dwelt longer than the timeout, was a camera move.
    const travelled = Math.hypot(event.clientX - down.x, event.clientY - down.y)
    if (travelled > CLICK_SLOP_PX || nowMs() - down.at > CLICK_TIMEOUT_MS) return

    const pointer = this.#toCanvasPixels(event)
    if (pointer === null) return

    if (this.#mode === 'author') {
      this.#captureAuthorPoint(pointer)
      return
    }

    const structure = this.#pickAt(pointer)
    if (structure === null) {
      if (this.#mode === 'explore') this.selectStructure(null)
      return
    }

    this.#emitter.emit('structure:picked', { structure, pointer })

    // Quiz and mission consume the click without changing selection: a sticky
    // highlight on the structure just guessed would give the next question away.
    if (this.#mode === 'explore') this.selectStructure(structure.id)
  }

  /**
   * Hover, throttled.
   *
   * Every move used to pick immediately, which was affordable while picking
   * meant a screen-space distance test against a handful of sprites. It is not
   * affordable now that it can mean a mesh raycast, so moves are coalesced into
   * one pick per HOVER_THROTTLE_MS with a trailing call, so the last position
   * the pointer actually stopped at is always the one that gets resolved.
   *
   * There is no hover on touch. A coarse pointer's "move" is the beginning of a
   * tap or a drag, and resolving it would show a chip under the finger that is
   * about to select something.
   */
  #handlePointerMove = (event: PointerEvent): void => {
    if (this.#mode === 'author' || this.#canvas === null) return
    if (!this.#hoverEnabled()) return

    const pointer = this.#toCanvasPixels(event)
    if (pointer === null) return

    const client = { x: event.clientX, y: event.clientY }
    const elapsed = nowMs() - this.#hoverAt

    if (elapsed >= HOVER_THROTTLE_MS) {
      this.#resolveHover(pointer, client)
      return
    }

    if (this.#hoverTimer !== null) clearTimeout(this.#hoverTimer)
    this.#hoverTimer = setTimeout(
      () => this.#resolveHover(pointer, client),
      HOVER_THROTTLE_MS - elapsed,
    )
  }

  #resolveHover(pointer: { x: number; y: number }, client: { x: number; y: number }): void {
    if (this.#disposed || this.#canvas === null) return

    this.#hoverAt = nowMs()
    this.#hoverTimer = null

    const structure = this.#pickAt(pointer)
    const id = structure?.id ?? null

    this.#canvas.style.cursor = id === null ? 'grab' : 'pointer'

    // Moving within the same structure still moves the chip. It follows the
    // cursor, so leaving it pinned where the structure was first entered would
    // read as a stuck tooltip.
    if (id !== null) this.#positionHoverChip(client)

    if (id === this.#hoveredId) return

    if (id === null) {
      // Debounced out, not cleared: the gap between two adjacent structures is
      // crossed in a frame or two, and clearing there flickers the chip.
      this.#scheduleHoverClear()
      return
    }

    this.#cancelHoverClear()
    this.#applyHover(structure)
  }

  #applyHover(structure: StructureDto | null): void {
    this.#hoveredId = structure?.id ?? null

    const changed = this.#structureMeshes.setHovered(this.#hoveredId, this.#accentColor)
    this.#showHoverChip(structure)

    // One frame, then stop. `#requestRender` marks the frame dirty; it does not
    // extend `busyUntil`, so the loop draws once and goes back to sleep. A
    // hover that called `#keepAwake` would turn a mouse sweep into a
    // continuous render (docs/architecture.md §15.1, idle frame cost ~0).
    if (changed || structure !== null) this.#requestRender()

    this.#emitter.emit('structure:hovered', { structure })
  }

  #scheduleHoverClear(): void {
    if (this.#hoverClearTimer !== null) return

    this.#hoverClearTimer = setTimeout(() => {
      this.#hoverClearTimer = null
      if (this.#disposed || this.#hoveredId === null) return
      this.#applyHover(null)
    }, HOVER_CLEAR_DEBOUNCE_MS)
  }

  #cancelHoverClear(): void {
    if (this.#hoverClearTimer === null) return
    clearTimeout(this.#hoverClearTimer)
    this.#hoverClearTimer = null
  }

  /**
   * Fine pointers only, tested with `matchMedia` rather than a user-agent
   * string. A hybrid laptop with a touchscreen reports `hover: hover` and gets
   * the chip; a phone does not.
   */
  #hoverEnabled(): boolean {
    if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') return true

    return window.matchMedia('(hover: hover)').matches
  }

  /**
   * The chip is the viewer's own DOM, positioned imperatively.
   *
   * Same rule as the callout, for the same reason: binding hover to a reactive
   * ref would re-render the page on every pick, and a sweep across the heart
   * would do it dozens of times. The host styles `.anatomy-viewer__hover-chip`;
   * the viewer only ever sets its text and its transform.
   */
  #showHoverChip(structure: StructureDto | null): void {
    if (structure === null) {
      if (this.#hoverChip !== null) this.#hoverChip.hidden = true
      return
    }

    if (this.#hoverChip === null) {
      const chip = document.createElement('div')
      chip.className = 'anatomy-viewer__hover-chip'
      // Decorative: the name is already announced by the structure index, and
      // a live region firing on every mouse move is noise, not access.
      chip.setAttribute('aria-hidden', 'true')
      this.#container.append(chip)
      this.#hoverChip = chip
    }

    this.#hoverChip.textContent = structure.name
    this.#hoverChip.hidden = false
  }

  #positionHoverChip(client: { x: number; y: number }): void {
    const chip = this.#hoverChip
    if (chip === null || chip.hidden) return

    const bounds = this.#container.getBoundingClientRect()
    chip.style.transform =
      `translate3d(${Math.round(client.x - bounds.left)}px, ` +
      `${Math.round(client.y - bounds.top)}px, 0)`
  }

  #handlePointerLeave = (): void => {
    this.#pointerDown = null

    if (this.#hoverTimer !== null) {
      clearTimeout(this.#hoverTimer)
      this.#hoverTimer = null
    }

    this.#cancelHoverClear()

    if (this.#hoveredId === null) return

    // Leaving the canvas is unambiguous, so it is not debounced.
    this.#applyHover(null)
  }

  #handleIndexSelect(structure: StructureDto): void {
    if (this.#mode === 'explore') {
      // focusStructure selects as part of flying to it, so calling both would
      // emit structure:selected twice for one keyboard activation.
      void this.focusStructure(structure.id)
      return
    }
    // In quiz and mission modes the accessible list is the keyboard equivalent
    // of clicking a dot, so it reports a pick rather than selecting.
    this.#emitter.emit('structure:picked', {
      structure,
      pointer: { x: 0, y: 0 },
    })
  }

  #toCanvasPixels(event: PointerEvent): { x: number; y: number } | null {
    const canvas = this.#canvas
    if (canvas === null) return null
    const rect = canvas.getBoundingClientRect()
    return { x: event.clientX - rect.left, y: event.clientY - rect.top }
  }

  /**
   * Which structure is under the pointer.
   *
   * Two mechanisms, in a deliberate order (handover 17 Branch C):
   *
   * 1. **The dot, when it belongs to a structure that has no mesh.** Handover
   *    17 keeps `anchor_position` as the permanent fallback, and in a
   *    mixed-mode organ a dot-only structure's marker may float over a
   *    neighbour's geometry. Letting the raycast win there would make that
   *    structure unselectable by the only affordance it has.
   * 2. **A raycast against the structure meshes.** The wide target: anywhere on
   *    the left ventricle, not within 24px of the dot pinned to it.
   *
   * A dot belonging to a mesh-backed structure falls through to the raycast,
   * which resolves to the same structure — the dot is snapped to that
   * structure's own surface — so the deliberate affordance keeps working
   * without needing a special case.
   */
  #pickAt(pointer: { x: number; y: number }): StructureDto | null {
    const canvas = this.#canvas
    if (canvas === null) return null

    this.#camera.updateMatrixWorld()
    const width = canvas.clientWidth || 1
    const height = canvas.clientHeight || 1

    const dot = this.#hotspots.pick(pointer.x, pointer.y, this.#camera, width, height)

    if (dot !== null && !this.#structureMeshes.has(dot.id)) return dot

    return this.#raycastStructure(pointer, width, height) ?? dot
  }

  /**
   * Raycast against structure meshes only.
   *
   * The candidate list is the registry's own objects rather than the whole
   * model, which is the cheap equivalent of a `Layers` mask: the plinth, the
   * contact shadow and the marker sprites are never tested, because they were
   * never handed in.
   */
  #raycastStructure(
    pointer: { x: number; y: number },
    width: number,
    height: number,
  ): StructureDto | null {
    if (!this.#structureMeshes.isPerStructure) return null

    const candidates = this.#structureMeshes.objects()
    if (candidates.length === 0) return null

    const ndc = new Vector2((pointer.x / width) * 2 - 1, -(pointer.y / height) * 2 + 1)
    this.#raycaster.setFromCamera(ndc, this.#camera)

    const hit = this.#raycaster.intersectObjects(candidates, true).at(0)
    if (hit === undefined) return null

    const id = this.#structureMeshes.resolve(hit.object)

    return id === null ? null : this.#hotspots.structureById(id)
  }

  /**
   * Author mode: raycast the organ itself and report the hit.
   *
   * This is the one place a mesh raycast is correct. It asks "where on the
   * surface did the admin click", which the single mesh can answer, rather than
   * "which structure is this", which it cannot (docs/project-context.md §2.2).
   */
  #captureAuthorPoint(pointer: { x: number; y: number }): void {
    const canvas = this.#canvas
    const model = this.#model
    if (canvas === null || model === null) return

    const width = canvas.clientWidth || 1
    const height = canvas.clientHeight || 1
    const ndc = new Vector2((pointer.x / width) * 2 - 1, -(pointer.y / height) * 2 + 1)

    this.#raycaster.setFromCamera(ndc, this.#camera)
    const hit = this.#raycaster.intersectObject(model.root, true).at(0)
    if (hit === undefined) return

    // Reported in FIT_SIZE pivot space, which is the only space an
    // `anchor_position` is meaningful in (docs/architecture.md §5.4 rule 1).
    const position: Vec3 = [hit.point.x, hit.point.y, hit.point.z]
    this.#emitter.emit('author:point', { position })
  }

  /**
   * Gathers the organ's materials and restores each to its baseline, taking
   * the baseline — organ tint included — the first time a material is seen.
   *
   * Order matters. The tint has to be inside the baseline, because a simulation
   * clearing its own tint restores to `record.color` — take the baseline first
   * and the organ would lose its colour the moment a simulation step ended.
   */
  #collectMaterials(root: Object3D, accentColor: string): void {
    const records: MaterialRecord[] = []
    const seen = new Set<Material>()

    root.traverse((object) => {
      if (!(object instanceof Mesh)) return
      const materials = Array.isArray(object.material) ? object.material : [object.material]
      for (const material of materials) {
        if (seen.has(material)) continue
        seen.add(material)
        const typed = material as ViewerMaterial

        let baseline = this.#baselines.get(material)
        if (baseline === undefined) {
          this.#applyOrganTint(typed, accentColor)
          baseline = {
            color: typed.color?.clone() ?? null,
            emissive: typed.emissive?.clone() ?? null,
            opacity: typed.opacity,
            transparent: typed.transparent,
            depthWrite: typed.depthWrite,
          }
          this.#baselines.set(material, baseline)
        }

        records.push({ ...baseline, material: typed })
      }
    })

    this.#materials = records
    this.#resetMaterials(records)
  }

  /** Everything back to baseline: colour, opacity, depth, and no clipping. */
  #resetMaterials(records: readonly MaterialRecord[]): void {
    for (const record of records) {
      const material = record.material
      if (record.color !== null) material.color?.copy(record.color)
      if (record.emissive !== null) material.emissive?.copy(record.emissive)
      material.opacity = record.opacity
      material.transparent = record.transparent
      material.depthWrite = record.depthWrite
      material.clippingPlanes = null
      material.needsUpdate = true
    }
  }

  /**
   * Blends a muted version of `organs.accent` into the baked colour map, once.
   *
   * Blended rather than applied as a flat colour: the map carries every
   * anatomical cue these single-mesh models have, and repainting it throws that
   * away for a wash of brand colour (docs/project-context.md §2.2).
   */
  #applyOrganTint(material: ViewerMaterial, accentColor: string): void {
    if (material.color === undefined) return
    // A tissue material's colour is the specimen colour (tissue.ts); washing
    // the organ accent over it would undo exactly what it is for.
    if (isTissueMaterial(material)) return

    const tint = new Color(accentColor)
    const hsl = { h: 0, s: 0, l: 0 }
    tint.getHSL(hsl)
    tint.setHSL(hsl.h, hsl.s * ORGAN_TINT_SATURATION, hsl.l)

    material.color.lerp(tint, ORGAN_TINT_STRENGTH)
    material.needsUpdate = true
  }

  #applyLayerToMaterials(): void {
    for (const record of this.#materials) {
      if (record.material.wireframe !== undefined) {
        record.material.wireframe = this.#layer === 'wireframe'
      }
    }
  }

  #setOrganOpacity(opacity: number): void {
    for (const record of this.#materials) {
      record.material.transparent = opacity < 1 || record.transparent
      record.material.opacity = opacity
      // Without this the shell writes depth at 35 % opacity and hides its own far
      // wall, so a "faded" organ still looks solid from the inside.
      record.material.depthWrite = opacity >= 1 ? record.depthWrite : false
      record.material.needsUpdate = true
    }
    this.#requestRender()
  }

  /**
   * Derives the section plane from the current organ's bounds and applies it —
   * to the organ's materials, and to the markers, which hide on the cut side.
   *
   * The plane keeps everything at or below `centre + offset × half-extent` on
   * the chosen axis; three clips the side its normal points away from.
   */
  #applySection(): void {
    const { enabled, axis, offset } = this.#section
    const { centre, half } = this.#extentAlong(axis)

    this.#clipPlane.normal.set(axis === 'x' ? -1 : 0, axis === 'y' ? -1 : 0, axis === 'z' ? -1 : 0)
    this.#clipPlane.constant = centre + offset * half

    for (const record of this.#materials) {
      record.material.clippingPlanes = enabled ? this.#clipPlanes : null
      record.material.needsUpdate = true
    }

    this.#hotspots.setClipPlane(enabled ? this.#clipPlane : null)
  }

  /** The current organ's centre and half-extent on one axis; the FIT_SIZE cube before any load. */
  #extentAlong(axis: SectionAxis): { centre: number; half: number } {
    const bounds = this.#model?.bounds
    if (bounds === undefined || bounds.isEmpty()) return { centre: 0, half: FIT_SIZE / 2 }

    const half = (bounds.max[axis] - bounds.min[axis]) / 2
    return {
      centre: (bounds.max[axis] + bounds.min[axis]) / 2,
      half: half > 0 ? half : FIT_SIZE / 2,
    }
  }

  #announceSectionDegraded(): void {
    this.#emitter.emit('capability:degraded', {
      capability: 'crossSection',
      reason:
        'The cut is whole-organ and the model is a hollow surface shell, so it exposes ' +
        'the inside of the shell rather than internal structures.',
    })
  }

  /**
   * View settings survive an organ switch, and so do their caveats. The host
   * clears its notices on a new organ; this puts back the ones that still
   * apply to the organ now on stage, and only those — wireframe on a
   * per-structure organ is real layering and is not re-announced.
   */
  #reannounceDegradedView(): void {
    if (this.#layer === 'wireframe' && !this.#structureMeshes.isPerStructure) {
      this.#emitter.emit('capability:degraded', {
        capability: 'layers',
        reason:
          'These models carry no layer information, so this is a wireframe of the whole ' +
          'organ, not superficial-to-deep anatomical layers.',
      })
    }
    if (this.#section.enabled) this.#announceSectionDegraded()
  }

  /**
   * What a condition covers. A target is matched by structure id, slug, then
   * mesh name, then any node name in the model — `organ_conditions` stores a
   * node name. Geometry of its own wins; otherwise a single-mesh structure is
   * a region around its (surface-snapped) marker.
   */
  #conditionSubject(target: string | null): {
    subject: PathologySubject
    mode: ConditionTargetMode
    missing: boolean
  } {
    const model = this.#model as LoadedOrganModel
    const whole = (): PathologySubject => ({
      meshes: collectMeshes(model.root),
      bounds: model.bounds.clone(),
      anchor: null,
      isStructure: false,
    })

    if (target === null) return { subject: whole(), mode: 'whole', missing: false }

    // Content names targets `<organ>__<structure>` (the C1 node convention).
    // Single-mesh organs have no node names, so fall back to the bare slug.
    const bareSlug = target.includes('__') ? target.slice(target.lastIndexOf('__') + 2) : target
    const structure =
      this.#hotspots.structures.find(
        (candidate) =>
          candidate.id === target ||
          candidate.slug === target ||
          candidate.modelObjectName === target,
      ) ??
      this.#hotspots.structures.find((candidate) => candidate.slug === bareSlug) ??
      null

    const nodeName = structure === null ? target : structure.modelObjectName
    const node =
      nodeName === null || nodeName === '' ? undefined : model.root.getObjectByName(nodeName)
    if (node !== undefined) {
      const meshes = collectMeshes(node)
      if (meshes.length > 0) {
        return {
          subject: { meshes, bounds: boundsOf(meshes), anchor: null, isStructure: true },
          mode: 'structure',
          missing: false,
        }
      }
    }

    if (structure !== null) {
      const anchor =
        this.#hotspots.positionOf(structure.id)?.clone() ?? toVector(structure.anchorPosition)
      return { subject: { ...whole(), anchor }, mode: 'region', missing: false }
    }

    return { subject: whole(), mode: 'whole', missing: true }
  }

  /** Eases the shader intensity to `target`; `then` runs once it arrives (not if overtaken). */
  #tweenCondition(target: number, then?: () => void): void {
    const state = this.#conditionTween
    gsap.killTweensOf(state)
    this.#conditionToken += 1
    const token = this.#conditionToken

    if (this.#reducedMotion || Math.abs(state.value - target) < 1e-4) {
      state.value = target
      this.#pathology.setIntensity(target)
      this.#requestRender()
      then?.()
      return
    }

    void this.#tween(state, {
      value: target,
      duration: CONDITION_TWEEN_S,
      ease: 'power2.out',
      onUpdate: () => {
        this.#pathology.setIntensity(state.value)
        this.#requestRender()
      },
    }).then(() => {
      if (this.#disposed || token !== this.#conditionToken) return
      then?.()
    })
  }

  /**
   * Restores the organ's own materials and frees the condition. `announce`
   * emits the change — used when an organ switch drops a condition the host
   * still thinks is on.
   */
  #dropCondition(announce: boolean): void {
    const wasShowing = this.#condition !== null
    gsap.killTweensOf(this.#conditionTween)
    this.#conditionToken += 1
    this.#conditionTween.value = 0
    if (this.#pathology.active) {
      this.#releaseHover()
      this.#pathology.clear()
    }
    this.#condition = null
    this.#requestRender()
    if (announce && wasShowing) this.#emitConditionChanged()
  }

  /**
   * Drops a per-structure hover clone before materials are swapped, so the
   * hover cannot later "restore" a patched material that has been disposed.
   */
  #releaseHover(): void {
    this.#structureMeshes.setHovered(null, this.#accentColor)
    if (this.#hoveredId !== null) this.#applyHover(null)
  }

  #emitConditionChanged(): void {
    this.#emitter.emit('condition:changed', this.getConditionState())
  }

  /** Emits `view:changed` when, and only when, one of its fields moved. */
  #emitViewChanged(): void {
    const view: ViewState = {
      layer: this.#layer,
      labels: this.#labels.visible,
      section: { ...this.#section },
      autoRotate: this.#controls?.autoRotate ?? false,
    }

    const last = this.#lastView
    if (
      last !== null &&
      last.layer === view.layer &&
      last.labels === view.labels &&
      last.autoRotate === view.autoRotate &&
      last.section.enabled === view.section.enabled &&
      last.section.axis === view.section.axis &&
      last.section.offset === view.section.offset
    ) {
      return
    }

    this.#lastView = view
    this.#emitter.emit('view:changed', view)
  }

  #setGroundOpacity(scale: number): void {
    const shadow = this.#contactShadow?.material
    if (shadow !== undefined && !Array.isArray(shadow)) {
      shadow.opacity = CONTACT_SHADOW_OPACITY * scale
    }
  }

  #setTint(tint: string | null): void {
    for (const record of this.#materials) {
      if (record.material.color === undefined || record.color === null) continue

      if (tint === null) {
        record.material.color.copy(record.color)
        record.material.emissive?.copy(record.emissive ?? new Color(0x000000))
        continue
      }

      const target = new Color(tint)
      // Blend rather than replace: a flat repaint destroys the baked colour map
      // that carries every anatomical cue the model has.
      record.material.color.copy(record.color).lerp(target, 0.45)
      record.material.emissive?.copy(target).multiplyScalar(0.15)
    }
    this.#requestRender()
  }

  /** Undoes an isolation fade. Tint and section are left as they are. */
  #restoreMaterials(): void {
    for (const record of this.#materials) {
      record.material.opacity = record.opacity
      record.material.transparent = record.transparent
      record.material.depthWrite = record.depthWrite
      record.material.needsUpdate = true
    }
    this.#requestRender()
  }

  /**
   * Fades the outgoing organ out rather than popping it.
   *
   * `depthWrite` goes off for the duration so the two models do not punch holes
   * in each other while both are in the scene — the depth-prepass problem the
   * audit called out (docs/project-context.md §2.4). The fade runs from each
   * material's current opacity, so an organ that was isolated at 35 % does not
   * flash back to solid first. No fade under reduced motion.
   *
   * On every path — faded, skipped, cancelled — the outgoing materials end at
   * their baseline, with the model's own `transparent` and `depthWrite` and no
   * clipping plane. The model stays in the LRU cache and must look right the
   * next time it is shown; forcing `transparent = false` here used to overwrite
   * a model whose material was authored transparent.
   */
  async #crossfadeOut(
    previous: LoadedOrganModel,
    records: readonly MaterialRecord[],
  ): Promise<void> {
    const root = previous.root

    const finish = (): void => {
      this.#crossfades.delete(root)
      if (this.#disposed) return
      // Revisited mid-fade: `loadOrgan` has already restored and re-applied
      // everything, and the model is on stage again. Leave it there.
      if (this.#model === previous) return

      this.#resetMaterials(records)
      this.#modelGroup.remove(root)
      this.#assets.release(previous.url)
      this.#requestRender()
    }

    if (this.#reducedMotion) {
      finish()
      return
    }

    const starts = records.map((record) => record.material.opacity)
    for (const record of records) {
      record.material.transparent = true
      record.material.depthWrite = false
    }

    const state = { fade: 1 }
    const fading = this.#tween(state, {
      fade: 0,
      duration: CROSSFADE_S,
      ease: 'power2.out',
      onUpdate: () => {
        for (let index = 0; index < records.length; index += 1) {
          const record = records[index] as MaterialRecord
          record.material.opacity = (starts[index] ?? 1) * state.fade
        }
        this.#requestRender()
      },
    })
    this.#crossfades.set(root, () => gsap.killTweensOf(state))

    await fading
    finish()
  }

  /**
   * One gsap tween as a promise that settles on completion *or* interruption.
   *
   * gsap's own thenable never settles for a killed tween, which would leave an
   * awaiting `focusStructure` hanging and — because the loop stays awake while
   * any tween is counted — leave the viewer rendering continuously.
   */
  #tween(target: object, vars: gsap.TweenVars): Promise<void> {
    return new Promise((resolve) => {
      let settled = false
      const settle = (): void => {
        if (settled) return
        settled = true
        this.#tweens -= 1
        this.#requestRender()
        resolve()
      }

      this.#tweens += 1
      gsap.to(target, { ...vars, onComplete: settle, onInterrupt: settle })
    })
  }

  /**
   * Eases the camera to a framing. Under `prefers-reduced-motion` it jumps —
   * the destination is the point, the travel is decoration.
   */
  async #flyTo(target: Vector3, distance: number, from?: Vector3): Promise<void> {
    const controls = this.#controls
    if (controls === null) return

    const direction =
      from?.clone().normalize() ?? this.#camera.position.clone().sub(controls.target).normalize()
    if (direction.lengthSq() === 0) direction.set(0, 0, 1)

    const destination = target.clone().addScaledVector(direction, distance)

    if (this.#reducedMotion) {
      this.#camera.position.copy(destination)
      controls.target.copy(target)
      controls.update()
      this.#requestRender()
      return
    }

    gsap.killTweensOf(this.#camera.position)
    gsap.killTweensOf(controls.target)
    this.#zoomDistance = null

    await Promise.all([
      this.#tween(this.#camera.position, {
        x: destination.x,
        y: destination.y,
        z: destination.z,
        duration: CAMERA_TWEEN_S,
        ease: 'power2.out',
        onUpdate: () => this.#requestRender(),
      }),
      this.#tween(controls.target, {
        x: target.x,
        y: target.y,
        z: target.z,
        duration: CAMERA_TWEEN_S,
        ease: 'power2.out',
      }),
    ])

    if (this.#disposed) return
    controls.update()
    this.#requestRender()
  }
}

function createDefaultRenderer(canvas: HTMLCanvasElement, lowPower: boolean): WebGLRenderer {
  const renderer = new WebGLRenderer({
    canvas,
    antialias: !lowPower,
    alpha: true,
    powerPreference: lowPower ? 'low-power' : 'high-performance',
  })
  // Capped at 2: beyond that the pixel count doubles for a difference nobody can
  // see on a 150k-triangle model, and phones are exactly where that hurts.
  renderer.setPixelRatio(Math.min(globalThis.devicePixelRatio ?? 1, lowPower ? 1 : 2))
  return renderer
}

/**
 * The colour pipeline, applied to whichever renderer the viewer ended up with
 * rather than only to the one it built.
 *
 * These four settings are not a property of *how* the context was created; they
 * are the viewer's contract for what the scene looks like once it is
 * (docs/handovers/15-Atelier-Visual-Language.md phase 6). Setting them here
 * means a host — or the test suite — that supplies its own renderer gets the
 * same image, and that they can be asserted at all.
 */
function configureColorPipeline(renderer: WebGLRenderer): void {
  renderer.outputColorSpace = SRGBColorSpace
  renderer.toneMapping = ACESFilmicToneMapping
  // Slightly hot on purpose. ACES rolls the highlights off hard, and at 1.0 a
  // wet-looking tissue material renders a shade duller than it was authored;
  // 1.05 puts the specular back without clipping it.
  renderer.toneMappingExposure = 1.05
  // Local clipping, so `setCrossSection` cuts only the organ's materials and
  // leaves the contact shadow and the markers alone.
  renderer.localClippingEnabled = true
}

/**
 * A minimal room for the environment map: three emissive quads and a floor. Big
 * enough to give the shell a believable specular response, small enough that
 * PMREM convolution is not a start-up cost worth measuring.
 */
function buildRoomScene(): Scene {
  const room = new Scene()
  const panels: [number, number, number, number][] = [
    [0, 4, 0, 8],
    [-4, 1, 0, 4],
    [4, 1, 0, 4],
  ]
  for (const [x, y, z, size] of panels) {
    const panel = new Mesh(
      new CircleGeometry(size / 2, 4),
      new MeshBasicMaterial({ color: 0xffffff }),
    )
    panel.position.set(x, y, z)
    panel.lookAt(0, 0, 0)
    room.add(panel)
  }
  return room
}

/**
 * The contact shadow itself: a warm radial falloff that reaches zero alpha well
 * inside the quad, so the ellipse has no edge to catch the eye.
 *
 * Warm rather than neutral black — `--color-ink`, like every other shadow in the
 * atelier palette. A neutral shadow over warm paper reads as a grey filter over
 * the card rather than as an absence of light under the organ.
 */
function createContactShadowTexture(): Texture | null {
  if (typeof document === 'undefined') return null
  const canvas = document.createElement('canvas')
  canvas.width = 128
  canvas.height = 128
  const context = canvas.getContext('2d')
  if (context === null) return null

  const { r, g, b } = new Color(SHADOW_INK)
  const ink = (alpha: number): string =>
    `rgba(${String(Math.round(r * 255))},${String(Math.round(g * 255))},${String(
      Math.round(b * 255),
    )},${String(alpha)})`

  const gradient = context.createRadialGradient(64, 64, 0, 64, 64, 64)
  gradient.addColorStop(0, ink(0.34))
  gradient.addColorStop(0.45, ink(0.16))
  gradient.addColorStop(0.75, ink(0.04))
  gradient.addColorStop(1, ink(0))
  context.fillStyle = gradient
  context.fillRect(0, 0, 128, 128)

  const texture = new Texture(canvas)
  texture.colorSpace = SRGBColorSpace
  texture.needsUpdate = true
  return texture
}

/**
 * Maps a loader error onto the failure vocabulary in `types.ts`, so the page can
 * say "we could not find that model" rather than showing an HTTP status.
 */
function classifyLoadFailure(error: unknown): {
  reason: ViewerFailureReason
  detail: string
} {
  const message = error instanceof Error ? error.message : String(error)

  if (/\b404\b|not found/i.test(message)) {
    return {
      reason: 'model-not-found',
      detail: 'The 3D model for this organ is not available.',
    }
  }
  if (/parse|decode|invalid|unsupported|malformed/i.test(message)) {
    return {
      reason: 'decode-failed',
      detail: 'The 3D model could not be decoded.',
    }
  }
  return { reason: 'network', detail: 'The 3D model could not be downloaded.' }
}

/**
 * The GPU's anisotropic filtering limit, or 1 where the renderer cannot say.
 * A host- or test-supplied renderer may not carry `capabilities` at all.
 */
function readMaxAnisotropy(renderer: WebGLRenderer): number {
  try {
    const max = renderer.capabilities.getMaxAnisotropy()
    return Number.isFinite(max) && max >= 1 ? max : 1
  } catch {
    return 1
  }
}

function clamp(value: number, min: number, max: number): number {
  return Math.min(max, Math.max(min, value))
}

function delay(ms: number): Promise<void> {
  return new Promise((resolve) => {
    globalThis.setTimeout(resolve, ms)
  })
}

function nowMs(): number {
  return typeof performance === 'undefined' ? Date.now() : performance.now()
}
