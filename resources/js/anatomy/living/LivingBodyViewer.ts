/**
 * The Living Body: a whole person in atlas space, alive in real time.
 *
 * Contract C6 of docs/handovers/19-complete-body-program.md. Framework-free
 * like its siblings: no Vue, no Inertia, no fetch beyond the model URLs it is
 * handed (docs/engineering.md invariant 3). The bridge is
 * `resources/js/composables/useLivingBody.ts`.
 *
 * ## What moves
 *
 * A `PhysiologyModel` is stepped every frame while playing; seven effects read
 * it — heartbeat, breathing, blood flow, digestion, nerve signals, hormones,
 * bladder — and its discrete events are forwarded as `event` (i18n keys and
 * params, never text) and also fire the nerve and hormone visuals.
 *
 * ## Rendering
 *
 * A continuous loop **only while playing**. Paused, the viewer is
 * render-on-demand like the atlas: a frame is requested when something changes
 * (a load, a toggle, a hover), while the orbit damping settles, or during a
 * camera tween — and otherwise no `requestAnimationFrame` is pending at all.
 * Frames are skipped entirely while the canvas is off-screen or the tab is
 * hidden, and the model does not advance then (the clock resumes where it
 * stopped rather than jumping).
 *
 * Per-frame work allocates nothing: effects write into preallocated instance
 * buffers and reuse scratch vectors; organ transforms go through `OrganPivot`.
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
  PMREMGenerator,
  Raycaster,
  SRGBColorSpace,
  Scene,
  Vector2,
  Vector3,
  WebGLRenderer,
  type Material,
  type Object3D,
  type Texture,
} from 'three'
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js'
import gsap from 'gsap'

import { AnatomyAssetManager, type ModelLoader } from '../AssetManager'
import { disposeObject3D } from '../dispose'
import { probeWebGL, type WebGLProbe } from '../webgl'
import { MARKER_RESTING, SHADOW_INK } from '../palette'
import { applyPlacement } from '../atlas/placement'
import { createBodyShell, createFloorDisc, type BodyShell } from '../atlas/bodyShell'
import { PhysiologyModel } from './PhysiologyModel'
import { clampSpeed, isScenarioKey } from './scenarios'
import { resolveBranches, resolvePaths, type PolylinePath, type ResolvedBranch } from './path'
import { LivingEmitter } from './emitter'
import {
  DEFAULT_LAYER_VISIBILITY,
  LAYER_RENDER_ORDER,
  createSkinLook,
  createSolidLook,
  replaceMaterials,
  type LayerLook,
} from './layers'
import {
  ORGAN_FALLBACK_CENTRES,
  OrganPivot,
  type EffectContext,
  type FrameInfo,
  type LivingEffect,
} from './effects/context'
import { HeartbeatEffect } from './effects/heartbeat'
import { BreathingEffect } from './effects/breathing'
import { BloodFlowEffect, DEFAULT_BRANCH_PARTICLES } from './effects/bloodFlow'
import { DigestionEffect } from './effects/digestion'
import { NerveSignalsEffect } from './effects/nerveSignals'
import { HormonesEffect } from './effects/hormones'
import { BladderEffect } from './effects/bladder'
import type {
  LivingBodyOptions,
  LivingEvent,
  LivingEventMap,
  LivingEventName,
  LivingFailureReason,
  LivingLayerDto,
  LivingLayerKey,
  LivingLoadInput,
  LivingOrganDto,
  LivingPathKey,
  LivingScreenPoint,
  LivingSex,
  PhysiologyOptions,
  ScenarioKey,
  Unsubscribe,
  VitalsSnapshot,
} from './types'

const CAMERA_FOV = 32
/**
 * Default framing: crown to mid-thigh, where the living happens, with room
 * above the head for the host's top bar; the legs are a scroll away.
 */
export const HOME_TARGET = new Vector3(0, 1.85, 0)
const HOME_POSITION = new Vector3(0, 2.3, 13.6)
const MIN_CAMERA_DISTANCE = 1.1
const MAX_CAMERA_DISTANCE = 32
const TARGET_BOUNDS = new Box3(new Vector3(-3, -5.5, -3), new Vector3(3, 5.5, 3))
const FOCUS_RADIUS_FACTOR = 4.8
const FOCUS_MIN_DISTANCE = 1.6
const SETTLE_MS = 450
const CAMERA_TWEEN_S = 0.8
/** Longest real step a frame may take; a stalled tab resumes gently. */
const MAX_FRAME_S = 0.1
/** Vitals are a panel, not an animation: four updates a second. */
export const VITALS_INTERVAL_S = 0.25

export const XRAY_ORGAN_OPACITY = 0.55
const XRAY_SELECTED_OPACITY = 0.92
const DIMMED_BRIGHTNESS = 0.7
const HOVER_EMISSIVE = 0.22
const SELECT_EMISSIVE = 0.38
const CLICK_SLOP_PX = 6
const CLICK_TIMEOUT_MS = 700
export const HOVER_THROTTLE_MS = 60
const HOVER_CLEAR_DEBOUNCE_MS = 100
const DEFAULT_ACCENT = '#c9786a'
export const DEFAULT_BLOOD_PARTICLES = 420

/**
 * Nodes in the skeleton layer the breathing effect treats as the rib cage:
 * `rib-cage`, BodyParts3D's `skeleton__ribs-left` / `skeleton__sternum`, and
 * loose `rib-3` / `costal-cartilage` names. `_` is a word character, so a
 * plain `\brib` would miss `skeleton__ribs-left`.
 */
export const RIB_NODE = /^rib-cage(__|$)|(^|[_\-\s])ribs?([_\-\s\d]|$)|stern|costal/i
/** Low-power mode draws at most this many frames a second while playing. */
const LOW_POWER_FPS = 30

export interface LivingBodyDependencies {
  readonly createRenderer?: (canvas: HTMLCanvasElement) => WebGLRenderer
  readonly createLoader?: () => ModelLoader
  readonly probeWebGL?: () => WebGLProbe
  /** Frame scheduling; `requestAnimationFrame` by default. */
  readonly requestFrame?: (callback: (time: number) => void) => number
  readonly cancelFrame?: (handle: number) => void
  /** Milliseconds, for settle timers; `performance.now` by default. */
  readonly now?: () => number
  readonly createModel?: (options: PhysiologyOptions) => PhysiologyModel
}

type TunableMaterial = Material & {
  color?: Color
  emissive?: Color
  emissiveIntensity?: number
}

interface MaterialRecord {
  readonly material: TunableMaterial
  readonly color: Color | null
  readonly emissive: Color | null
  readonly emissiveIntensity: number
  readonly opacity: number
  readonly transparent: boolean
  readonly depthWrite: boolean
}

type LoadStatus = 'idle' | 'loading' | 'loaded' | 'failed'

interface LayerEntry {
  readonly dto: LivingLayerDto
  visible: boolean
  status: LoadStatus
  root: Group | null
  look: LayerLook | null
  progress: number
  /** The download in flight (or done), so a selection can wait for the organ's layer. */
  loading: Promise<boolean> | null
}

type PartLayerKey = Exclude<LivingLayerKey, 'organs'>

/** A layer node an organ owns (`LivingOrganDto.parts`): the skull in the skeleton layer. */
interface PartRecord {
  readonly layer: PartLayerKey
  readonly object: Object3D
  /**
   * The layer's shared material, which this organ's clone follows for X-ray
   * opacity. Null for the skin: one shader that also breathes, lit through
   * `LayerLook.setHighlight` instead of a clone.
   */
  readonly source: TunableMaterial | null
  readonly materials: readonly TunableMaterial[]
}

interface OrganEntry {
  readonly dto: LivingOrganDto
  /**
   * The node picked, scaled and tinted: an `organs`-layer node, or a wrapper
   * around the organ's own GLB. Null for an organ drawn only by other layers.
   */
  object: Object3D | null
  readonly materials: MaterialRecord[]
  /** Only for organs loaded from their own file. */
  readonly assets: AnatomyAssetManager | null
  /** Materials this viewer cloned (layer organs and parts), freed on unload. */
  readonly ownedMaterials: Material[]
  /** The body this organ belongs to; null for every body. */
  readonly sex: LivingSex | null
  /** Layer nodes this organ owns, registered as their layers load. */
  readonly parts: PartRecord[]
}

/** Thin networks: a click on one yields to an organ this close behind it (atlas units). */
const NETWORK_LAYERS: ReadonlySet<LivingLayerKey> = new Set([
  'arteries',
  'veins',
  'nerves',
  'lymphatic',
])
const NETWORK_YIELD = 0.08
const SKIN_HOVER_GLOW = 0.4
const SKIN_SELECT_GLOW = 0.6
const PART_SELECTED_MIN_OPACITY = 0.85

export class LivingBodyViewer {
  readonly #container: HTMLElement
  readonly #options: LivingBodyOptions
  readonly #deps: LivingBodyDependencies
  readonly #emitter = new LivingEmitter()
  readonly #reducedMotion: boolean
  #lowPower: boolean
  #sex: LivingSex
  readonly #model: PhysiologyModel

  readonly #scene = new Scene()
  readonly #camera: PerspectiveCamera
  readonly #bodyGroup = new Group()
  readonly #effectsGroup = new Group()
  readonly #raycaster = new Raycaster()
  /** One reusable frame record: effects read it synchronously and never keep it. */
  readonly #frame: { simDt: number; visualDt: number } = { simDt: 0, visualDt: 0 }

  #renderer: WebGLRenderer | null = null
  #canvas: HTMLCanvasElement | null = null
  #controls: OrbitControls | null = null
  #environment: Texture | null = null
  #floor: Mesh | null = null
  #fallbackShell: BodyShell | null = null

  readonly #layers = new Map<LivingLayerKey, LayerEntry>()
  readonly #organs = new Map<string, OrganEntry>()
  readonly #pivots = new Map<string, OrganPivot | null>()
  #paths: Record<LivingPathKey, PolylinePath> | null = null
  #branches: Record<LivingPathKey, readonly ResolvedBranch[]> | null = null
  #effects: LivingEffect[] = []
  #digestion: DigestionEffect | null = null
  #nerves: NerveSignalsEffect | null = null
  #hormones: HormonesEffect | null = null
  #skinLook: LayerLook | null = null
  #loader: Promise<ModelLoader> | null = null
  #loadToken = 0
  #organInput: readonly LivingOrganDto[] = []
  /** Display names by slug; `relabel` replaces them when the language changes. */
  readonly #names = new Map<string, string>()
  /** A selection waiting for its organ's layer to download. */
  #pendingSelect: string | null = null
  /** Reused by every pick: no allocation per pointer move. */
  readonly #pickCandidates: Object3D[] = []
  readonly #pointer = new Vector2()

  #playing = false
  #speed: number
  #xray = false
  #selected: string | null = null
  #hovered: string | null = null

  #frameHandle: number | null = null
  #lastFrameTime: number | null = null
  #lastDrawTime: number | null = null
  #busyUntil = 0
  #tweens = 0
  #visible = true
  #vitalsClock = 0
  #pointerDown: { x: number; y: number; at: number } | null = null
  #hoverChip: HTMLElement | null = null
  #hoverAt = 0
  #hoverTimer: ReturnType<typeof setTimeout> | null = null
  #hoverClearTimer: ReturnType<typeof setTimeout> | null = null
  #resizeObserver: ResizeObserver | null = null
  #intersectionObserver: IntersectionObserver | null = null

  #available: boolean
  #disposed = false

  constructor(
    container: HTMLElement,
    options: LivingBodyOptions = {},
    deps: LivingBodyDependencies = {},
  ) {
    this.#container = container
    this.#options = options
    this.#deps = deps
    this.#reducedMotion = options.reducedMotion === true
    this.#lowPower = options.lowPower === true
    this.#sex = options.sex === 'female' ? 'female' : 'male'
    this.#speed = clampSpeed(options.speed ?? 1)
    this.#model =
      deps.createModel?.(options.physiology ?? {}) ?? new PhysiologyModel(options.physiology)

    this.#camera = new PerspectiveCamera(CAMERA_FOV, 1, 0.05, 120)
    this.#camera.position.copy(HOME_POSITION)
    this.#camera.lookAt(HOME_TARGET)

    const probe = (deps.probeWebGL ?? probeWebGL)()
    this.#available = probe.available && this.#buildScene()

    if (!this.#available) {
      const detail =
        probe.detail !== '' ? probe.detail : 'This device could not start 3D rendering.'
      queueMicrotask(() => {
        if (this.#disposed) return
        this.#emitter.emit('load:failed', {
          reason: 'webgl-unavailable',
          detail,
          key: null,
          slug: null,
        })
      })
    }
  }

  // ---------------------------------------------------------------- content

  /**
   * Loads the body: every initially visible layer in parallel, then any organ
   * the `organs` layer does not carry from its own GLB. Paths are live at once,
   * so blood flows while the models arrive.
   *
   * **Never rejects.** Each failure emits `load:failed`; `ready` fires once
   * everything requested has settled. Calling it again replaces the body
   * (selection and hover reset; X-ray, speed, scenario and playback persist).
   */
  async load(input: LivingLoadInput): Promise<void> {
    if (this.#disposed) return
    if (!this.#available) {
      this.#emitter.emit('load:failed', {
        reason: 'webgl-unavailable',
        detail: 'The Living Body cannot be shown on this device.',
        key: null,
        slug: null,
      })
      return
    }

    this.#clearContent()
    const token = ++this.#loadToken
    this.#organInput = input.organs
    this.#names.clear()
    for (const dto of input.organs) if (dto.name !== undefined) this.#names.set(dto.slug, dto.name)

    this.#paths = resolvePaths(input.paths, this.#options.fallbackPaths !== false)
    this.#branches = resolveBranches(input.networks)
    this.#buildEffects(this.#paths, this.#branches)

    for (const dto of input.layers) {
      if (this.#layers.has(dto.key)) continue
      this.#layers.set(dto.key, {
        dto,
        visible: dto.visible ?? DEFAULT_LAYER_VISIBILITY[dto.key] ?? true,
        status: 'idle',
        root: null,
        look: null,
        progress: 0,
        loading: null,
      })
    }

    if (!this.#layers.has('skin')) this.#mountFallbackShell()

    const initial = [...this.#layers.values()].filter((entry) => entry.visible)
    const pending = initial.map((entry) => this.#startLayerLoad(entry, token))
    this.#emitProgress()
    const results = await Promise.all(pending)
    if (this.#disposed || token !== this.#loadToken) return

    const organsLayer = this.#layers.get('organs')
    const standalone =
      organsLayer === undefined || organsLayer.status === 'failed'
        ? input.organs.filter((dto) => !this.#organs.has(dto.slug) && dto.url !== undefined)
        : []
    const organResults = await Promise.all(standalone.map((dto) => this.#loadOrgan(dto, token)))
    if (this.#disposed || token !== this.#loadToken) return

    const all = [...results, ...organResults]
    const loaded = all.filter(Boolean).length
    this.#emitVitals()
    this.#requestRender()
    this.#emitter.emit('ready', { loaded, failed: all.length - loaded })
    if (this.#options.autoplay === true) this.play()
  }

  // --------------------------------------------------------------- playback

  play(): void {
    if (this.#disposed || this.#playing) return
    this.#playing = true
    this.#lastFrameTime = null
    this.#emitter.emit('playback', { playing: true, speed: this.#speed })
    this.#requestFrame()
  }

  pause(): void {
    if (this.#disposed || !this.#playing) return
    this.#playing = false
    this.#lastFrameTime = null
    this.#emitter.emit('playback', { playing: false, speed: this.#speed })
    this.#emitVitals()
    this.#requestRender()
  }

  get playing(): boolean {
    return this.#playing
  }

  /** Playback speed, clamped to 0.25..8. Scales the model and every flow. */
  setSpeed(speed: number): void {
    if (this.#disposed) return
    const next = clampSpeed(speed)
    if (next === this.#speed) return
    this.#speed = next
    this.#emitter.emit('playback', { playing: this.#playing, speed: next })
  }

  get speed(): number {
    return this.#speed
  }

  setScenario(scenario: ScenarioKey): void {
    if (this.#disposed || !isScenarioKey(scenario)) return
    this.#model.setScenario(scenario)
    this.#forwardEvents()
    this.#emitVitals()
    this.#requestRender()
  }

  get scenario(): ScenarioKey {
    return this.#model.scenario
  }

  /** The bladder is emptied (a lesson control, not a scenario). */
  emptyBladder(): void {
    if (this.#disposed) return
    this.#model.emptyBladder()
    this.#forwardEvents()
    this.#emitVitals()
    this.#requestRender()
  }

  /** The current physiology, for a host that wants it outside the `vitals` cadence. */
  get vitals(): VitalsSnapshot {
    return this.#model.snapshot()
  }

  // ------------------------------------------------------------------- look

  /**
   * Shows or hides a layer. A declared layer that has not been downloaded yet
   * is fetched now (layers are lazy). Unknown keys are ignored.
   */
  setLayerVisible(key: LivingLayerKey, visible: boolean): void {
    if (this.#disposed) return
    const entry = this.#layers.get(key)
    if (entry === undefined || entry.visible === visible) return
    entry.visible = visible

    if (entry.root !== null) entry.root.visible = visible
    if (key === 'organs') for (const organ of this.#organs.values()) this.#applyRedundancy(organ)
    // A skin layer that failed is stood in for by the procedural shell; it answers the toggle.
    if (key === 'skin' && this.#fallbackShell !== null) this.#fallbackShell.group.visible = visible
    if (!visible) {
      // An organ with nothing left on screen lets go of its hover and selection.
      if (this.#hovered !== null && !this.#organShown(this.#hovered)) {
        this.#setHovered(null)
        if (this.#hoverChip !== null) this.#hoverChip.hidden = true
      }
      if (this.#selected !== null && !this.#organShown(this.#selected)) this.selectOrgan(null)
    }

    if (visible && entry.status === 'idle') {
      const token = this.#loadToken
      this.#emitProgress()
      void this.#startLayerLoad(entry, token)
    }
    this.#emitter.emit('layer:changed', { key, visible })
    this.#requestRender()
  }

  isLayerVisible(key: LivingLayerKey): boolean {
    return this.#layers.get(key)?.visible ?? false
  }

  /**
   * Shows one reproductive set and hides the other (the two overlap in the
   * shared pelvis). A selected or hovered organ that disappears is released.
   */
  setSex(sex: LivingSex): void {
    if (this.#disposed || (sex !== 'male' && sex !== 'female') || sex === this.#sex) return
    this.#sex = sex
    for (const entry of this.#organs.values()) this.#applySex(entry)
    if (this.#hovered !== null && !this.#organShown(this.#hovered)) this.#setHovered(null)
    if (this.#selected !== null && !this.#organShown(this.#selected)) this.selectOrgan(null)
    this.#requestRender()
  }

  get sex(): LivingSex {
    return this.#sex
  }

  /**
   * Cheaper drawing: pixel ratio 1, half the particles, and at most 30 frames
   * a second while playing. Antialiasing is fixed when the context is made, so
   * it keeps whatever the constructor chose.
   */
  setLowPower(enabled: boolean): void {
    if (this.#disposed || enabled === this.#lowPower) return
    this.#lowPower = enabled
    this.#renderer?.setPixelRatio(pixelRatioFor(enabled))
    this.#resize()
    if (this.#paths !== null && this.#branches !== null) {
      for (const effect of this.#effects) effect.dispose()
      this.#buildEffects(this.#paths, this.#branches)
    }
    this.#requestRender()
  }

  get lowPower(): boolean {
    return this.#lowPower
  }

  /**
   * Where an organ's centre is on the canvas right now, for the host's own
   * overlays (the communication arcs). Uses the organ's model when loaded and
   * the atlas-space estimate otherwise; null only when nothing can be drawn.
   */
  projectOrgan(slug: string): LivingScreenPoint | null {
    if (this.#disposed || this.#canvas === null) return null
    const point = this.#organCentre(slug, new Vector3())
    this.#camera.updateMatrixWorld()
    point.project(this.#camera)
    const width = this.#container.clientWidth || 1
    const height = this.#container.clientHeight || 1
    return {
      x: ((point.x + 1) / 2) * width,
      y: ((1 - point.y) / 2) * height,
      onScreen: point.z < 1 && Math.abs(point.x) <= 1 && Math.abs(point.y) <= 1,
    }
  }

  /** Skin to a bright rim, skeleton and muscles faded, organs half-transparent. */
  setXray(enabled: boolean): void {
    if (this.#disposed) return
    this.#xray = enabled
    for (const entry of this.#layers.values()) entry.look?.setXray(enabled)
    this.#fallbackShell?.setXray(enabled)
    this.#applyAllOrganVisuals()
  }

  /**
   * New display names (a language switch) without reloading a single model.
   * The hover chip, if showing, changes language at once.
   */
  relabel(organs: readonly Pick<LivingOrganDto, 'slug' | 'name'>[]): void {
    if (this.#disposed) return
    for (const organ of organs) {
      if (organ.name !== undefined && organ.name !== '') this.#names.set(organ.slug, organ.name)
    }
    const chip = this.#hoverChip
    const slug = chip?.dataset['slug']
    const label = chip?.lastElementChild
    if (slug !== undefined && label instanceof HTMLElement) label.textContent = this.#nameOf(slug)
  }

  // -------------------------------------------------------------- selection

  /**
   * Selects an organ (warm glow, others dimmed) or clears it. Emits on change
   * only. An organ whose layers are all off (the biceps while the muscles are
   * hidden) switches its layer on first — downloading it if need be — and is
   * selected once it is drawn.
   */
  selectOrgan(slug: string | null): void {
    if (this.#disposed) return
    if (slug !== null && !this.#organShown(slug)) {
      const reveal = this.#revealOrgan(slug)
      if (reveal !== null) {
        this.#pendingSelect = slug
        void reveal.then(() => {
          if (this.#disposed || this.#pendingSelect !== slug) return
          this.#pendingSelect = null
          this.selectOrgan(slug)
        })
        return
      }
    }
    this.#pendingSelect = null
    const next = slug !== null && this.#organShown(slug) ? slug : null
    if (next === this.#selected) return
    this.#selected = next
    this.#applyAllOrganVisuals()
    this.#emitter.emit('organ:selected', { slug: next })
  }

  /** Programmatic hover (a list row under the mouse). No chip. */
  hoverOrgan(slug: string | null): void {
    if (this.#disposed) return
    const entry = slug === null || !this.#organShown(slug) ? undefined : this.#organs.get(slug)
    this.#setHovered(entry ?? null)
  }

  /**
   * Flies to an organ. Resolves on arrival, immediately when it cannot. Never
   * rejects. `distanceScale` widens (> 1) or tightens (< 1) the shot, for a
   * host whose panels cover part of the canvas or who wants context around it.
   */
  focusOrgan(slug: string, options: { distanceScale?: number } = {}): Promise<void> {
    if (this.#disposed || this.#controls === null) return Promise.resolve()
    if (!this.#organShown(slug)) {
      const reveal = this.#revealOrgan(slug)
      return reveal === null
        ? Promise.resolve()
        : reveal.then((shown) => (shown ? this.focusOrgan(slug, options) : undefined))
    }
    const entry = this.#organs.get(slug)
    if (entry === undefined) return Promise.resolve()

    const bounds = this.#organBounds(entry)
    if (bounds.isEmpty()) return Promise.resolve()
    const centre = bounds.getCenter(new Vector3())
    const radius = bounds.getSize(new Vector3()).length() / 2
    const aspect = Math.min(1, Math.max(0.4, this.#camera.aspect))
    const scale = Math.min(6, Math.max(0.5, options.distanceScale ?? 1))
    const distance = Math.min(
      MAX_CAMERA_DISTANCE,
      (Math.max(FOCUS_MIN_DISTANCE, radius * FOCUS_RADIUS_FACTOR) / aspect) * scale,
    )
    const direction = this.#camera.position.clone().sub(this.#controls.target).normalize()
    if (direction.lengthSq() === 0) direction.set(0, 0, 1)
    return this.#flyTo(centre, centre.clone().addScaledVector(direction, distance))
  }

  resetView(): void {
    if (this.#disposed) return
    void this.#flyTo(HOME_TARGET.clone(), HOME_POSITION.clone())
  }

  // ----------------------------------------------------------------- events

  on<E extends LivingEventName>(
    event: E,
    handler: (payload: LivingEventMap[E]) => void,
  ): Unsubscribe {
    return this.#emitter.on(event, handler)
  }

  // -------------------------------------------------------------- lifecycle

  /** Frees every GPU resource, listener, observer, timer, tween and frame request. */
  dispose(): void {
    if (this.#disposed) return
    this.#disposed = true
    this.#loadToken += 1
    this.#playing = false

    if (this.#frameHandle !== null) this.#cancelFrame(this.#frameHandle)
    this.#frameHandle = null

    if (this.#hoverTimer !== null) clearTimeout(this.#hoverTimer)
    if (this.#hoverClearTimer !== null) clearTimeout(this.#hoverClearTimer)
    this.#hoverTimer = null
    this.#hoverClearTimer = null

    gsap.killTweensOf(this.#camera.position)
    if (this.#controls !== null) gsap.killTweensOf(this.#controls.target)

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
    this.#hoverChip?.remove()
    this.#hoverChip = null

    this.#clearContent()

    if (this.#floor !== null) disposeObject3D(this.#floor)
    this.#floor = null
    this.#environment?.dispose()
    this.#environment = null
    this.#scene.environment = null
    this.#scene.clear()

    this.#renderer?.dispose()
    this.#renderer?.forceContextLoss()
    this.#renderer = null
    this.#canvas?.remove()
    this.#canvas = null

    this.#emitter.clear()
  }

  // ------------------------------------------------------------ internals

  #buildScene(): boolean {
    const canvas = document.createElement('canvas')
    canvas.className = 'living-body__canvas'
    canvas.style.display = 'block'
    canvas.style.width = '100%'
    canvas.style.height = '100%'
    canvas.style.touchAction = 'none'
    canvas.style.cursor = 'grab'
    canvas.setAttribute('role', 'img')
    canvas.setAttribute('aria-label', this.#options.canvasLabel ?? 'Interactive 3D living body')

    let renderer: WebGLRenderer
    try {
      renderer =
        this.#deps.createRenderer?.(canvas) ?? createDefaultRenderer(canvas, this.#lowPower)
    } catch {
      return false
    }

    this.#container.append(canvas)
    this.#canvas = canvas
    renderer.outputColorSpace = SRGBColorSpace
    renderer.toneMapping = ACESFilmicToneMapping
    renderer.toneMappingExposure = 1.05
    this.#renderer = renderer

    this.#bodyGroup.name = 'living-body'
    this.#effectsGroup.name = 'living-effects'
    this.#scene.add(this.#bodyGroup, this.#effectsGroup)
    this.#buildLighting(renderer)

    const floor = createFloorDisc()
    this.#scene.add(floor)
    this.#floor = floor

    const controls = new OrbitControls(this.#camera, canvas)
    controls.target.copy(HOME_TARGET)
    controls.enableDamping = true
    controls.dampingFactor = 0.08
    controls.enablePan = true
    controls.screenSpacePanning = true
    controls.minDistance = MIN_CAMERA_DISTANCE
    controls.maxDistance = MAX_CAMERA_DISTANCE
    controls.minPolarAngle = 0.18
    controls.maxPolarAngle = Math.PI / 2 + 0.38
    controls.addEventListener('change', () => {
      TARGET_BOUNDS.clampPoint(controls.target, controls.target)
      this.#keepAwake(SETTLE_MS)
    })
    controls.update()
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
    this.#requestRender()
    return true
  }

  #buildLighting(renderer: WebGLRenderer): void {
    const hemisphere = new HemisphereLight(0xfff6ee, 0x3a2e28, 1.05)
    const key = new DirectionalLight(0xffffff, 1.5)
    key.position.set(4, 8, 7)
    const rim = new DirectionalLight(0xffe7d6, 0.6)
    rim.position.set(-5, 3, -6)
    this.#scene.add(hemisphere, key, rim)

    const room = buildRoomScene()
    try {
      const pmrem = new PMREMGenerator(renderer)
      const environment = pmrem.fromScene(room, 0.04).texture
      this.#scene.environment = environment
      this.#environment = environment
      pmrem.dispose()
    } catch {
      // No float render targets (low-end GPUs, headless tests): the analytic lights suffice.
    } finally {
      disposeObject3D(room)
    }
  }

  #buildEffects(
    paths: Record<LivingPathKey, PolylinePath>,
    branches: Record<LivingPathKey, readonly ResolvedBranch[]>,
  ): void {
    const context: EffectContext = {
      root: this.#effectsGroup,
      paths,
      branches,
      lowPower: this.#lowPower,
      reducedMotion: this.#reducedMotion,
      pivot: (slug) => this.#pivotFor(slug),
      organCentre: (slug, out) => this.#organCentre(slug, out),
    }
    this.#digestion = new DigestionEffect(context)
    this.#nerves = new NerveSignalsEffect(context)
    this.#hormones = new HormonesEffect(context)
    this.#effects = [
      new HeartbeatEffect(context),
      new BreathingEffect(context, (amount) => this.#skinLook?.setBreath(amount)),
      new BloodFlowEffect(
        context,
        this.#options.bloodParticles ?? DEFAULT_BLOOD_PARTICLES,
        this.#options.branchParticles ?? DEFAULT_BRANCH_PARTICLES,
      ),
      this.#digestion,
      this.#nerves,
      this.#hormones,
      new BladderEffect(context),
    ]
    // Pose everything once, so a paused body is not drawn in a neutral T-state.
    this.#updateEffects(0, 0)
  }

  #mountFallbackShell(): void {
    const shell = createBodyShell()
    shell.setXray(this.#xray)
    shell.group.visible = this.#layers.get('skin')?.visible ?? true
    this.#bodyGroup.add(shell.group)
    this.#fallbackShell = shell
  }

  #resolveLoader(): Promise<ModelLoader> {
    if (this.#loader === null) {
      const injected = this.#deps.createLoader?.()
      this.#loader =
        injected !== undefined
          ? Promise.resolve(injected)
          : import('../gltfLoader').then(({ createGltfLoader }) => createGltfLoader())
    }
    return this.#loader
  }

  #startLayerLoad(entry: LayerEntry, token: number): Promise<boolean> {
    const loading = this.#loadLayer(entry, token)
    entry.loading = loading
    return loading
  }

  /** Resolves true on success. Never rejects. */
  async #loadLayer(entry: LayerEntry, token: number): Promise<boolean> {
    entry.status = 'loading'
    let scene: Group
    try {
      const loader = await this.#resolveLoader()
      scene = await new Promise<Group>((resolve, reject) => {
        loader.load(
          entry.dto.url,
          (gltf) => resolve(gltf.scene),
          (event) => {
            if (token !== this.#loadToken) return
            entry.progress = event.total > 0 ? Math.min(1, event.loaded / event.total) : 0
            this.#emitProgress()
          },
          (error) => reject(error instanceof Error ? error : new Error(String(error))),
        )
      })
    } catch (error) {
      if (this.#disposed || token !== this.#loadToken) return false
      entry.status = 'failed'
      entry.progress = 1
      this.#emitter.emit('load:failed', {
        ...classifyLoadFailure(error),
        key: entry.dto.key,
        slug: null,
      })
      if (entry.dto.key === 'skin' && this.#fallbackShell === null) this.#mountFallbackShell()
      this.#emitProgress()
      return false
    }

    if (this.#disposed || token !== this.#loadToken) {
      disposeObject3D(scene)
      return false
    }

    this.#mountLayer(entry, scene)
    entry.status = 'loaded'
    if (entry.dto.key === 'organs') {
      for (const organ of this.#organs.values()) this.#applyRedundancy(organ)
    }
    entry.progress = 1
    this.#emitProgress()
    this.#requestRender()
    return true
  }

  #mountLayer(entry: LayerEntry, scene: Group): void {
    const key = entry.dto.key
    scene.name = `living-layer:${key}`
    scene.userData['livingLayer'] = key
    scene.visible = entry.visible
    entry.root = scene

    if (key === 'skin') {
      const look = createSkinLook()
      look.setXray(this.#xray)
      replaceMaterials(scene, look.material, LAYER_RENDER_ORDER.skin)
      entry.look = look
      this.#skinLook = look
      if (this.#fallbackShell !== null) {
        this.#fallbackShell.dispose()
        this.#fallbackShell = null
      }
      this.#registerLayerParts(key, scene, null)
    } else if (key === 'organs') {
      this.#registerLayerOrgans(scene)
    } else {
      const look = createSolidLook(key)
      look.setXray(this.#xray)
      replaceMaterials(scene, look.material, LAYER_RENDER_ORDER[key])
      entry.look = look
      if (key === 'skeleton') groupRibs(scene)
      this.#registerLayerParts(key, scene, look.material as TunableMaterial)
    }

    this.#bodyGroup.add(scene)
    scene.updateMatrixWorld(true)
    this.#invalidatePivots()
  }

  /** Finds each organ's node in the organs layer (grouping `<slug>__*` structures when needed). */
  #registerLayerOrgans(layer: Group): void {
    const dtos: LivingOrganDto[] =
      this.#organInput.length > 0
        ? [...this.#organInput]
        : layer.children
            .filter((child) => child.name !== '' && !child.name.includes('__'))
            .map((child) => ({ slug: child.name }))

    for (const dto of dtos) {
      const existing = this.#organs.get(dto.slug)
      if (existing !== undefined && existing.object !== null) continue
      const node = layer.getObjectByName(dto.slug) ?? groupStructures(layer, dto.slug)
      if (node === null) continue
      node.userData['livingSlug'] = dto.slug

      // Each organ gets its own materials, so a glow on one never lights a
      // neighbour that shared its material in the GLB.
      const owned: Material[] = []
      const clones = new Map<Material, Material>()
      node.traverse((object) => {
        if (!(object instanceof Mesh)) return
        const swap = (material: Material): Material => {
          let clone = clones.get(material)
          if (clone === undefined) {
            clone = material.clone()
            clones.set(material, clone)
            owned.push(clone)
          }
          return clone
        }
        object.material = Array.isArray(object.material)
          ? (object.material as Material[]).map(swap)
          : swap(object.material as Material)
        object.renderOrder = LAYER_RENDER_ORDER.organs
      })
      // The originals are unreferenced now (their textures live on in the clones).
      for (const original of clones.keys()) original.dispose()

      const materials = collectMaterials(node, dto.accentColor ?? null)
      if (existing !== undefined) {
        // Its other layer (the lymphatic spleen) loaded first: this is its main node.
        existing.object = node
        existing.materials.push(...materials)
        existing.ownedMaterials.push(...owned)
        this.#applySex(existing)
        this.#applyOrganVisuals(existing)
        continue
      }
      const entry: OrganEntry = {
        dto,
        object: node,
        materials,
        assets: null,
        ownedMaterials: owned,
        sex: dto.sex ?? readSex(node.userData['sex']),
        parts: [],
      }
      this.#organs.set(dto.slug, entry)
      this.#applySex(entry)
      this.#applyOrganVisuals(entry)
    }
  }

  /**
   * Registers the organs that own nodes of this layer (`LivingOrganDto.parts`):
   * the skull in the skeleton, the vascular system in the vessels. Each organ
   * gets its own clone of the layer material, so a glow on the skull never
   * lights the femur; the clone follows the shared material's X-ray opacity.
   * A node already claimed by another organ stays with it.
   */
  #registerLayerParts(key: PartLayerKey, layer: Group, source: TunableMaterial | null): void {
    for (const dto of this.#organInput) {
      const wanted = dto.parts?.filter((part) => part.layer === key) ?? []
      if (wanted.length === 0) continue

      const created = !this.#organs.has(dto.slug)
      const entry: OrganEntry = this.#organs.get(dto.slug) ?? {
        dto,
        object: null,
        materials: [],
        assets: null,
        ownedMaterials: [],
        sex: dto.sex ?? null,
        parts: [],
      }
      const clone = source === null ? null : (source.clone() as TunableMaterial)
      let claimed = 0
      for (const part of wanted) {
        const node = layer.getObjectByName(part.node)
        if (node === undefined || typeof node.userData['livingSlug'] === 'string') continue
        node.userData['livingSlug'] = dto.slug
        if (clone !== null) {
          node.traverse((object) => {
            if (object instanceof Mesh) object.material = clone
          })
        }
        entry.parts.push({
          layer: key,
          object: node,
          source,
          materials: clone === null ? [] : [clone],
        })
        claimed += 1
      }

      if (clone !== null) {
        if (claimed > 0) entry.ownedMaterials.push(clone)
        else clone.dispose()
      }
      if (claimed === 0) continue
      if (created) this.#organs.set(dto.slug, entry)
      this.#applyRedundancy(entry)
      this.#applyOrganVisuals(entry)
    }
  }

  /** An organ from its own FIT-space GLB, placed by its placement. Resolves true on success. */
  async #loadOrgan(dto: LivingOrganDto, token: number): Promise<boolean> {
    if (dto.url === undefined || dto.placement === undefined) return false
    const assets = new AnatomyAssetManager({
      createLoader: this.#deps.createLoader,
      maxAnisotropy: this.#renderer?.capabilities.getMaxAnisotropy() ?? 1,
    })
    try {
      const model = await assets.load(dto.url)
      if (this.#disposed || token !== this.#loadToken) {
        assets.dispose()
        return false
      }
      assets.retain(dto.url)

      const group = new Group()
      group.name = `living-organ:${dto.slug}`
      group.userData['livingSlug'] = dto.slug
      const primary = new Group()
      primary.add(model.root)
      applyPlacement(primary, dto.placement)
      group.add(primary)
      if (dto.placement.mirror === true) {
        const mirror = new Group()
        mirror.add(model.root.clone())
        applyPlacement(mirror, dto.placement, true)
        group.add(mirror)
      }
      this.#bodyGroup.add(group)
      group.updateMatrixWorld(true)

      const entry: OrganEntry = {
        dto,
        object: group,
        materials: collectMaterials(model.root, dto.accentColor ?? null),
        assets,
        ownedMaterials: [],
        sex: dto.sex ?? null,
        parts: [],
      }
      this.#organs.set(dto.slug, entry)
      this.#applySex(entry)
      this.#applyOrganVisuals(entry)
      this.#invalidatePivots()
      this.#requestRender()
      return true
    } catch (error) {
      assets.dispose()
      if (this.#disposed || token !== this.#loadToken) return false
      this.#emitter.emit('load:failed', {
        ...classifyLoadFailure(error),
        key: null,
        slug: dto.slug,
      })
      return false
    }
  }

  #clearContent(): void {
    for (const effect of this.#effects) effect.dispose()
    this.#effects = []
    this.#digestion = null
    this.#nerves = null
    this.#hormones = null

    for (const entry of this.#organs.values()) {
      if (entry.assets !== null && entry.object !== null) {
        entry.object.removeFromParent()
        entry.object.clear()
        entry.assets.dispose()
      }
      for (const material of entry.ownedMaterials) material.dispose()
    }
    this.#organs.clear()

    for (const entry of this.#layers.values()) {
      if (entry.root !== null) disposeObject3D(entry.root)
      entry.root = null
      entry.look?.dispose()
      entry.look = null
    }
    this.#layers.clear()
    this.#skinLook = null

    this.#fallbackShell?.dispose()
    this.#fallbackShell = null

    this.#pivots.clear()
    this.#paths = null
    this.#branches = null
    this.#selected = null
    this.#hovered = null
    this.#pendingSelect = null
    if (this.#hoverChip !== null) this.#hoverChip.hidden = true
    this.#requestRender()
  }

  #invalidatePivots(): void {
    for (const pivot of this.#pivots.values()) pivot?.reset()
    this.#pivots.clear()
    this.#digestion?.invalidate()
  }

  /** Cached per slug (misses too) until the next mount; effects call this every frame. */
  #pivotFor(slug: string): OrganPivot | null {
    const cached = this.#pivots.get(slug)
    if (cached !== undefined) return cached

    let node: Object3D | null = this.#organs.get(slug)?.object ?? null
    if (node === null) {
      for (const entry of this.#layers.values()) {
        node = entry.root?.getObjectByName(slug) ?? null
        if (node !== null) break
      }
    }
    const pivot = node === null ? null : new OrganPivot(node)
    this.#pivots.set(slug, pivot)
    return pivot
  }

  #organCentre(slug: string, out: Vector3): Vector3 {
    const pivot = this.#pivotFor(slug)
    if (pivot !== null) return out.copy(pivot.worldCentre)
    const fallback = ORGAN_FALLBACK_CENTRES[slug]
    return fallback === undefined
      ? out.set(0, 1.5, 0.1)
      : out.set(fallback[0], fallback[1], fallback[2])
  }

  /**
   * Registered, belonging to the current body, and on screen: its `organs`
   * node while that layer is on, or any of its parts whose layer is on.
   */
  #organShown(slug: string): boolean {
    const entry = this.#organs.get(slug)
    if (entry === undefined || (entry.sex !== null && entry.sex !== this.#sex)) return false
    if (entry.object !== null && this.#organsVisible()) return true
    for (const part of entry.parts) if (this.isLayerVisible(part.layer)) return true
    return false
  }

  /**
   * Switches on a layer the organ lives in when every one of them is off, and
   * resolves (true when the organ is then drawn) once it has loaded. Null when
   * there is nothing to switch on: unknown organ, the other body's organ, or
   * its layer is already on (or failed).
   */
  #revealOrgan(slug: string): Promise<boolean> | null {
    const dto = this.#organInput.find((candidate) => candidate.slug === slug)
    if (dto === undefined) return null
    const entry = this.#organs.get(slug)
    const sex = entry?.sex ?? dto.sex ?? null
    if (sex !== null && sex !== this.#sex) return null

    const keys: LivingLayerKey[] = []
    if ((entry?.object ?? null) !== null || (dto.parts ?? []).length === 0) keys.push('organs')
    for (const part of dto.parts ?? []) if (!keys.includes(part.layer)) keys.push(part.layer)

    const key = keys.find((candidate) => this.#layers.has(candidate))
    const layer = key === undefined ? undefined : this.#layers.get(key)
    if (key === undefined || layer === undefined || layer.status === 'failed') return null
    // Already on and drawn: there is nothing to wait for.
    if (layer.visible && layer.status === 'loaded') return null
    if (!layer.visible) this.setLayerVisible(key, true)
    return (layer.loading ?? Promise.resolve(layer.status === 'loaded')).then(
      () => !this.#disposed && this.#organShown(slug),
    )
  }

  /** World bounds of everything the organ shows right now. */
  #organBounds(entry: OrganEntry): Box3 {
    const bounds = new Box3()
    if (entry.object !== null && this.#organsVisible()) bounds.expandByObject(entry.object)
    for (const part of entry.parts) {
      if (this.isLayerVisible(part.layer)) bounds.expandByObject(part.object)
    }
    return bounds
  }

  #applySex(entry: OrganEntry): void {
    if (entry.object !== null) entry.object.visible = entry.sex === null || entry.sex === this.#sex
    this.#applyRedundancy(entry)
  }

  /**
   * An organ the organs layer draws may have a second home in another layer
   * (the lymphatic layer's spleen). While the organs layer is on, that copy is
   * hidden so the same organ is never drawn twice, one inside the other.
   */
  #applyRedundancy(entry: OrganEntry): void {
    if (entry.object === null) return
    const organsOn = this.#organsVisible() && this.#layers.get('organs')?.status === 'loaded'
    for (const part of entry.parts) part.object.visible = !organsOn
  }

  #nameOf(slug: string): string {
    return this.#names.get(slug) ?? this.#organs.get(slug)?.dto.name ?? slug
  }

  #organsVisible(): boolean {
    const layer = this.#layers.get('organs')
    return layer === undefined || layer.visible
  }

  // ---------------------------------------------------------------- visuals

  #applyAllOrganVisuals(): void {
    for (const entry of this.#organs.values()) this.#applyOrganVisuals(entry)
    this.#requestRender()
  }

  /** The organ's whole look, derived from state every time (no incremental toggles). */
  #applyOrganVisuals(entry: OrganEntry): void {
    const slug = entry.dto.slug
    const selected = this.#selected === slug
    const hovered = this.#hovered === slug
    const dimmed = this.#selected !== null && !selected
    const opacity = this.#xray ? (selected ? XRAY_SELECTED_OPACITY : XRAY_ORGAN_OPACITY) : 1

    for (const record of entry.materials) {
      const material = record.material
      const transparent = opacity < 1 || record.transparent
      if (material.transparent !== transparent) material.needsUpdate = true
      material.transparent = transparent
      material.opacity = record.opacity * opacity
      material.depthWrite = opacity >= 1 ? record.depthWrite : false

      if (material.color !== undefined && record.color !== null) {
        material.color.copy(record.color)
        if (dimmed) material.color.multiplyScalar(DIMMED_BRIGHTNESS)
      }
      if (material.emissive !== undefined) {
        if (selected) {
          material.emissive.set(MARKER_RESTING)
          material.emissiveIntensity = SELECT_EMISSIVE + (hovered ? 0.1 : 0)
        } else if (hovered) {
          material.emissive.set(entry.dto.accentColor ?? DEFAULT_ACCENT)
          material.emissiveIntensity = HOVER_EMISSIVE
        } else {
          if (record.emissive !== null) material.emissive.copy(record.emissive)
          material.emissiveIntensity = record.emissiveIntensity
        }
      }
    }

    // Layer parts keep their layer's colour (a dimmed skull beside a bright
    // femur would read as a fault) and only glow when they are the subject.
    for (const part of entry.parts) {
      const source = part.source
      if (source === null) {
        this.#skinLook?.setHighlight(selected ? SKIN_SELECT_GLOW : hovered ? SKIN_HOVER_GLOW : 0)
        continue
      }
      const partOpacity = selected
        ? Math.max(source.opacity, Math.min(1, PART_SELECTED_MIN_OPACITY))
        : source.opacity
      const transparent = partOpacity < 1
      for (const material of part.materials) {
        if (material.transparent !== transparent) material.needsUpdate = true
        material.transparent = transparent
        material.opacity = partOpacity
        material.depthWrite = !transparent
        if (material.emissive === undefined) continue
        if (selected) {
          material.emissive.set(MARKER_RESTING)
          material.emissiveIntensity = SELECT_EMISSIVE + (hovered ? 0.1 : 0)
        } else if (hovered) {
          material.emissive.set(entry.dto.accentColor ?? DEFAULT_ACCENT)
          material.emissiveIntensity = HOVER_EMISSIVE
        } else {
          if (source.emissive !== undefined) material.emissive.copy(source.emissive)
          material.emissiveIntensity = source.emissiveIntensity ?? 0
        }
      }
    }
  }

  #setHovered(entry: OrganEntry | null): void {
    const next = entry?.dto.slug ?? null
    if (next === this.#hovered) return
    const previous = this.#hovered === null ? undefined : this.#organs.get(this.#hovered)
    this.#hovered = next
    if (previous !== undefined) this.#applyOrganVisuals(previous)
    if (entry !== null) this.#applyOrganVisuals(entry)
    this.#requestRender()
    this.#emitter.emit(
      'organ:hovered',
      entry === null
        ? { slug: null }
        : { slug: entry.dto.slug, name: this.#nameOf(entry.dto.slug) },
    )
  }

  // ------------------------------------------------------------------ loop

  #requestFrame(): void {
    if (this.#frameHandle !== null || this.#disposed || this.#renderer === null) return
    this.#frameHandle = this.#scheduleFrame(this.#tick)
  }

  #requestRender(): void {
    this.#requestFrame()
  }

  #keepAwake(ms: number): void {
    this.#busyUntil = Math.max(this.#busyUntil, this.#now() + ms)
    this.#requestFrame()
  }

  #tick = (time: number): void => {
    this.#frameHandle = null
    const renderer = this.#renderer
    const controls = this.#controls
    if (this.#disposed || renderer === null || controls === null) return

    // Off-screen or hidden: draw nothing, advance nothing, request nothing.
    // The observers request a frame when the canvas comes back.
    if (!this.#visible || (typeof document !== 'undefined' && document.hidden)) {
      this.#lastFrameTime = null
      return
    }

    // Low power: hold the frame rate down while playing; the skipped frame
    // costs nothing and the next one takes the whole elapsed time.
    if (
      this.#lowPower &&
      this.#playing &&
      this.#lastDrawTime !== null &&
      time - this.#lastDrawTime < 1000 / LOW_POWER_FPS - 1
    ) {
      this.#requestFrame()
      return
    }
    this.#lastDrawTime = time

    let realDt = 0
    if (this.#playing) {
      realDt =
        this.#lastFrameTime === null
          ? 0
          : Math.min(MAX_FRAME_S, Math.max(0, (time - this.#lastFrameTime) / 1000))
      this.#lastFrameTime = time
      this.#advance(realDt)
    }

    controls.update()
    renderer.render(this.#scene, this.#camera)

    const busy = this.#now() < this.#busyUntil
    if (this.#playing || busy || this.#tweens > 0) this.#requestFrame()
  }

  #advance(realDt: number): void {
    const simDt = realDt * this.#speed
    this.#model.step(simDt)
    this.#forwardEvents()
    this.#updateEffects(simDt, realDt * Math.min(2, Math.max(0.5, Math.sqrt(this.#speed))))

    this.#vitalsClock += realDt
    if (this.#vitalsClock >= VITALS_INTERVAL_S) {
      this.#vitalsClock = 0
      this.#emitVitals()
    }
  }

  #updateEffects(simDt: number, visualDt: number): void {
    this.#frame.simDt = simDt
    this.#frame.visualDt = visualDt
    const frame: FrameInfo = this.#frame
    for (const effect of this.#effects) effect.update(this.#model, frame)
  }

  #forwardEvents(): void {
    const events = this.#model.drainEvents()
    for (const event of events) {
      this.#triggerVisual(event)
      this.#emitter.emit('event', event)
    }
  }

  /** The model's events that have a picture, as well as a caption. */
  #triggerVisual(event: LivingEvent): void {
    const nerves = this.#nerves
    const hormones = this.#hormones
    switch (event.key) {
      case 'living.event.nerve.sympathetic':
        nerves?.fireDirection('descending', 0.75)
        break
      case 'living.event.nerve.bladderStretch':
        nerves?.fireDirection('ascending', 1)
        break
      case 'living.event.nerve.coughReflex':
        nerves?.fire(0.45, 0)
        break
      case 'living.event.nerve.swallowReflex':
        nerves?.fire(0.05, 0.3)
        break
      case 'living.event.insulinReleased':
        hormones?.release('insulin', 'pancreas', 'liver')
        break
      case 'living.event.adrenalineReleased':
        hormones?.release('adrenaline', 'adrenal-glands', 'heart')
        break
      case 'living.event.adhReleased':
        hormones?.release('adh', 'pituitary-gland', 'kidneys')
        break
      default:
        break
    }
  }

  #emitVitals(): void {
    if (this.#disposed) return
    this.#emitter.emit('vitals', this.#model.snapshot())
  }

  #emitProgress(): void {
    const entries = [...this.#layers.values()].filter((entry) => entry.status !== 'idle')
    if (entries.length === 0) return
    let settled = 0
    let sum = 0
    for (const entry of entries) {
      const done = entry.status === 'loaded' || entry.status === 'failed'
      if (done) settled += 1
      sum += done ? 1 : entry.progress
    }
    this.#emitter.emit('load:progress', {
      loaded: settled,
      total: entries.length,
      fraction: sum / entries.length,
    })
  }

  #scheduleFrame(callback: (time: number) => void): number {
    if (this.#deps.requestFrame !== undefined) return this.#deps.requestFrame(callback)
    return requestAnimationFrame(callback)
  }

  #cancelFrame(handle: number): void {
    if (this.#deps.cancelFrame !== undefined) this.#deps.cancelFrame(handle)
    else cancelAnimationFrame(handle)
  }

  #now(): number {
    if (this.#deps.now !== undefined) return this.#deps.now()
    return typeof performance === 'undefined' ? Date.now() : performance.now()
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
    this.#camera.aspect = width / height
    this.#camera.updateProjectionMatrix()
    this.#requestRender()
  }

  #handleVisibilityChange = (): void => {
    if (typeof document !== 'undefined' && !document.hidden) this.#keepAwake(SETTLE_MS)
  }

  #flyTo(target: Vector3, position: Vector3): Promise<void> {
    const controls = this.#controls
    if (controls === null) return Promise.resolve()
    gsap.killTweensOf(this.#camera.position)
    gsap.killTweensOf(controls.target)

    if (this.#reducedMotion) {
      this.#camera.position.copy(position)
      controls.target.copy(target)
      controls.update()
      this.#requestRender()
      return Promise.resolve()
    }

    const tween = (subject: Vector3, to: Vector3): Promise<void> =>
      new Promise((resolve) => {
        this.#tweens += 1
        const done = (): void => {
          this.#tweens = Math.max(0, this.#tweens - 1)
          this.#requestRender()
          resolve()
        }
        gsap.to(subject, {
          x: to.x,
          y: to.y,
          z: to.z,
          duration: CAMERA_TWEEN_S,
          ease: 'power2.out',
          onUpdate: () => this.#requestFrame(),
          onComplete: done,
          onInterrupt: done,
        })
      })

    this.#requestFrame()
    return Promise.all([
      tween(this.#camera.position, position),
      tween(controls.target, target),
    ]).then(() => {
      if (this.#disposed) return
      this.#controls?.update()
      this.#requestRender()
    })
  }

  // --------------------------------------------------------------- pointer

  #handlePointerDown = (event: PointerEvent): void => {
    this.#pointerDown = { x: event.clientX, y: event.clientY, at: this.#now() }
  }

  #handlePointerUp = (event: PointerEvent): void => {
    const down = this.#pointerDown
    this.#pointerDown = null
    if (down === null) return
    const travelled = Math.hypot(event.clientX - down.x, event.clientY - down.y)
    if (travelled > CLICK_SLOP_PX || this.#now() - down.at > CLICK_TIMEOUT_MS) return
    const entry = this.#pickAt({ x: event.clientX, y: event.clientY })
    this.selectOrgan(entry?.dto.slug ?? null)
  }

  #handlePointerMove = (event: PointerEvent): void => {
    if (this.#canvas === null || !hoverEnabled(event)) return
    const client = { x: event.clientX, y: event.clientY }
    const elapsed = this.#now() - this.#hoverAt
    if (elapsed >= HOVER_THROTTLE_MS) {
      this.#resolveHover(client)
      return
    }
    if (this.#hoverTimer !== null) clearTimeout(this.#hoverTimer)
    this.#hoverTimer = setTimeout(() => this.#resolveHover(client), HOVER_THROTTLE_MS - elapsed)
  }

  #resolveHover(client: { x: number; y: number }): void {
    if (this.#disposed || this.#canvas === null) return
    this.#hoverAt = this.#now()
    this.#hoverTimer = null
    const entry = this.#pickAt(client)
    this.#canvas.style.cursor = entry === null ? 'grab' : 'pointer'

    if (entry === null) {
      if (this.#hovered === null || this.#hoverClearTimer !== null) return
      this.#hoverClearTimer = setTimeout(() => {
        this.#hoverClearTimer = null
        if (this.#disposed) return
        this.#setHovered(null)
        if (this.#hoverChip !== null) this.#hoverChip.hidden = true
      }, HOVER_CLEAR_DEBOUNCE_MS)
      return
    }

    if (this.#hoverClearTimer !== null) {
      clearTimeout(this.#hoverClearTimer)
      this.#hoverClearTimer = null
    }
    this.#setHovered(entry)
    this.#showHoverChip(entry, client)
  }

  #handlePointerLeave = (): void => {
    this.#pointerDown = null
    if (this.#hoverTimer !== null) clearTimeout(this.#hoverTimer)
    if (this.#hoverClearTimer !== null) clearTimeout(this.#hoverClearTimer)
    this.#hoverTimer = null
    this.#hoverClearTimer = null
    if (this.#hoverChip !== null) this.#hoverChip.hidden = true
    if (this.#canvas !== null) this.#canvas.style.cursor = 'grab'
    this.#setHovered(null)
  }

  /** The atlas's hover chip: the viewer's own DOM, positioned imperatively. */
  #showHoverChip(entry: OrganEntry, client: { x: number; y: number }): void {
    let chip = this.#hoverChip
    if (chip === null) {
      chip = document.createElement('div')
      chip.className = 'living-body__hover-chip'
      chip.setAttribute('aria-hidden', 'true')
      Object.assign(chip.style, {
        position: 'absolute',
        left: '0',
        top: '0',
        zIndex: '2',
        pointerEvents: 'none',
        display: 'flex',
        alignItems: 'center',
        gap: '6px',
        padding: '4px 10px',
        borderRadius: '999px',
        // The page's own face, so a Bangla name is set in the Bangla font.
        fontFamily: 'inherit',
        fontSize: '12px',
        fontWeight: '500',
        lineHeight: '1.4',
        whiteSpace: 'nowrap',
        color: '#fbf7f3',
        background: hexWithAlpha(SHADOW_INK, 0.86),
        boxShadow: `0 4px 14px ${hexWithAlpha(SHADOW_INK, 0.18)}`,
        willChange: 'transform',
      } satisfies Partial<CSSStyleDeclaration>)
      this.#container.append(chip)
      this.#hoverChip = chip
    }

    if (chip.dataset['slug'] !== entry.dto.slug) {
      const swatch = document.createElement('span')
      Object.assign(swatch.style, {
        width: '8px',
        height: '8px',
        borderRadius: '50%',
        background: entry.dto.system?.color ?? entry.dto.accentColor ?? DEFAULT_ACCENT,
        flex: 'none',
      } satisfies Partial<CSSStyleDeclaration>)
      const label = document.createElement('span')
      label.textContent = this.#nameOf(entry.dto.slug)
      chip.replaceChildren(swatch, label)
      chip.dataset['slug'] = entry.dto.slug
    }

    chip.hidden = false
    const bounds = this.#container.getBoundingClientRect()
    chip.style.transform =
      `translate3d(${String(Math.round(client.x - bounds.left + 14))}px, ` +
      `${String(Math.round(client.y - bounds.top + 14))}px, 0)`
  }

  /**
   * The organ under the pointer. Candidates are the visible organs and the
   * visible body layers (never particles). The nearest hit wins, with three
   * refinements:
   *
   * - An opaque layer node no organ owns (the femur) stops the ray: nothing
   *   behind a bone is "under" the pointer. Under X-ray every layer is
   *   see-through, so the ray passes on to the organ behind.
   * - A thin network (vessel, nerve, lymph) yields to an organ just behind
   *   it, so the heart is not lost under its own coronary arteries.
   * - The skin is tried only when nothing else was hit.
   */
  #pickAt(client: { x: number; y: number }): OrganEntry | null {
    const canvas = this.#canvas
    if (canvas === null) return null
    const rect = canvas.getBoundingClientRect()
    const width = canvas.clientWidth || rect.width || 1
    const height = canvas.clientHeight || rect.height || 1
    this.#pointer.set(
      ((client.x - rect.left) / width) * 2 - 1,
      -((client.y - rect.top) / height) * 2 + 1,
    )

    const candidates = this.#pickCandidates
    candidates.length = 0
    let skin: Object3D | null = null
    for (const [key, layer] of this.#layers) {
      if (!layer.visible || layer.root === null) continue
      if (key === 'skin') skin = layer.root
      else if (key !== 'organs') candidates.push(layer.root)
    }
    if (this.#organsVisible()) {
      for (const entry of this.#organs.values()) {
        if (entry.object !== null && entry.object.visible) candidates.push(entry.object)
      }
    }

    this.#camera.updateMatrixWorld()
    this.#raycaster.setFromCamera(this.#pointer, this.#camera)
    const hits = candidates.length === 0 ? [] : this.#raycaster.intersectObjects(candidates, true)
    candidates.length = 0

    let seeThrough: OrganEntry | null = null
    for (let index = 0; index < hits.length; index += 1) {
      const hit = hits[index]!
      // The raycaster ignores `visible`: a hidden node (a second home the
      // organs layer already draws) must not catch the pointer.
      if (!shownInScene(hit.object)) continue
      const { entry, layer } = this.#ownerOf(hit.object)
      if (layer === 'organs') return entry
      if (this.#xray) {
        seeThrough ??= entry
        continue
      }
      if (NETWORK_LAYERS.has(layer)) {
        for (let behind = index + 1; behind < hits.length; behind += 1) {
          const next = hits[behind]!
          if (next.distance - hit.distance > NETWORK_YIELD) break
          if (!shownInScene(next.object)) continue
          const owner = this.#ownerOf(next.object)
          if (owner.layer === 'organs' && owner.entry !== null) return owner.entry
        }
      }
      return entry
    }
    if (seeThrough !== null || hits.some((hit) => shownInScene(hit.object))) return seeThrough

    if (skin === null) return null
    const skinHit = this.#raycaster.intersectObject(skin, true).at(0)
    return skinHit === undefined ? null : this.#ownerOf(skinHit.object).entry
  }

  /** Which organ (if any) and which layer a mesh belongs to. */
  #ownerOf(object: Object3D): { entry: OrganEntry | null; layer: LivingLayerKey } {
    let slug: string | null = null
    let node: Object3D | null = object
    while (node !== null) {
      const own: unknown = node.userData['livingSlug']
      if (slug === null && typeof own === 'string') slug = own
      const layer: unknown = node.userData['livingLayer']
      if (typeof layer === 'string') {
        const entry = slug === null ? null : (this.#organs.get(slug) ?? null)
        return {
          entry: entry !== null && this.#entryVisible(entry) ? entry : null,
          layer: layer as LivingLayerKey,
        }
      }
      node = node.parent
    }
    // An organ from its own file sits outside every layer: it counts as an organ.
    const entry = slug === null ? null : (this.#organs.get(slug) ?? null)
    return { entry, layer: 'organs' }
  }

  /** The other body's organ is hidden; a click on its mesh never selects it. */
  #entryVisible(entry: OrganEntry): boolean {
    return entry.sex === null || entry.sex === this.#sex
  }
}

/** Whether the object and every ancestor are visible. */
function shownInScene(object: Object3D): boolean {
  let node: Object3D | null = object
  while (node !== null) {
    if (!node.visible) return false
    node = node.parent
  }
  return true
}

function collectMaterials(root: Object3D, accentColor: string | null): MaterialRecord[] {
  const records: MaterialRecord[] = []
  const seen = new Set<Material>()
  root.traverse((object) => {
    if (!(object instanceof Mesh)) return
    const materials = (
      Array.isArray(object.material) ? object.material : [object.material]
    ) as Material[]
    for (const material of materials) {
      if (seen.has(material)) continue
      seen.add(material)
      const typed = material as TunableMaterial
      if (accentColor !== null && typed.color !== undefined) {
        // A muted blend of the accent, as in the atlas: a hint of system, not a repaint.
        typed.color.lerp(new Color(accentColor), 0.14)
      }
      records.push({
        material: typed,
        color: typed.color?.clone() ?? null,
        emissive: typed.emissive?.clone() ?? null,
        emissiveIntensity: typed.emissiveIntensity ?? 1,
        opacity: typed.opacity,
        transparent: typed.transparent,
        depthWrite: typed.depthWrite,
      })
    }
  })
  return records
}

/** Wraps an organ's `<slug>__<structure>` nodes in one group named `<slug>`, keeping world transforms. */
function groupStructures(layer: Group, slug: string): Object3D | null {
  const prefix = `${slug}__`
  const parts: Object3D[] = []
  layer.traverse((object) => {
    if (object.name.startsWith(prefix) && !(object.parent?.name.startsWith(prefix) ?? false)) {
      parts.push(object)
    }
  })
  if (parts.length === 0) return null
  const group = new Group()
  group.name = slug
  const parent = parts[0]!.parent ?? layer
  parent.add(group)
  layer.updateMatrixWorld(true)
  for (const part of parts) group.attach(part)
  return group
}

/** Gathers rib, sternum and costal nodes of the skeleton layer into one `rib-cage` group. */
function groupRibs(skeleton: Group): void {
  if (skeleton.getObjectByName('rib-cage') !== undefined) return
  const parts: Object3D[] = []
  skeleton.traverse((object) => {
    if (object === skeleton || !RIB_NODE.test(object.name)) return
    let ancestor = object.parent
    while (ancestor !== null && ancestor !== skeleton) {
      if (RIB_NODE.test(ancestor.name)) return
      ancestor = ancestor.parent
    }
    parts.push(object)
  })
  if (parts.length === 0) return
  const group = new Group()
  group.name = 'rib-cage'
  skeleton.add(group)
  skeleton.updateMatrixWorld(true)
  for (const part of parts) group.attach(part)
}

function createDefaultRenderer(canvas: HTMLCanvasElement, lowPower: boolean): WebGLRenderer {
  const renderer = new WebGLRenderer({
    canvas,
    antialias: !lowPower,
    alpha: true,
    powerPreference: lowPower ? 'low-power' : 'high-performance',
  })
  renderer.setPixelRatio(pixelRatioFor(lowPower))
  return renderer
}

function pixelRatioFor(lowPower: boolean): number {
  return Math.min(globalThis.devicePixelRatio ?? 1, lowPower ? 1 : 2)
}

function readSex(value: unknown): LivingSex | null {
  return value === 'male' || value === 'female' ? value : null
}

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

function classifyLoadFailure(error: unknown): { reason: LivingFailureReason; detail: string } {
  const message = error instanceof Error ? error.message : String(error)
  if (/\b404\b|not found/i.test(message)) {
    return { reason: 'model-not-found', detail: 'The 3D model is not available.' }
  }
  if (/parse|decode|invalid|unsupported|malformed/i.test(message)) {
    return { reason: 'decode-failed', detail: 'The 3D model could not be decoded.' }
  }
  return { reason: 'network', detail: 'The 3D model could not be downloaded.' }
}

function hoverEnabled(event: PointerEvent): boolean {
  if (event.pointerType === 'touch' || event.pointerType === 'pen') return false
  if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') return true
  return window.matchMedia('(hover: hover)').matches
}

function hexWithAlpha(hex: string, alpha: number): string {
  const value = Number.parseInt(hex.replace('#', ''), 16)
  const r = (value >> 16) & 255
  const g = (value >> 8) & 255
  const b = value & 255
  return `rgba(${String(r)}, ${String(g)}, ${String(b)}, ${String(alpha)})`
}
