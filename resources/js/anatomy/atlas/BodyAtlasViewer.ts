/**
 * The Body Atlas: the whole BodyParts3D body — skin, skeleton, muscles,
 * vessels, nerves, lymphatics and organs — in one scene, every organ in its
 * true place and every organ selectable.
 *
 * Handover 18 contract C6, moved onto the real body by handover 19 (lane
 * B-ATLAS-V2). Framework-free like the organ viewer beside it: no Vue, no
 * Inertia, no fetch (docs/engineering.md invariant 3). The bridge is
 * `resources/js/composables/useBodyAtlas.ts`, which hands this class a
 * fully-formed `AtlasBodyDto`.
 *
 * ## Parts, not placements
 *
 * The C1 layer GLBs are already in atlas space, so nothing is placed by hand.
 * Every direct child of a layer root is one **part** (`heart`,
 * `skeleton__ribs-left`), and each part gets its own material copy so its look
 * can be derived from state on its own. An organ owns the parts its DTO names:
 * the heart owns one node in the organs layer; the skull owns two nodes in the
 * skeleton layer; the vascular system owns every node of the arteries and veins
 * layers. A part nobody owns is still drawn (the femur), but it does not
 * answer the pointer.
 *
 * ## Rendering
 *
 * Render-on-demand, exactly as `AnatomyViewer`: a frame is drawn only when
 * something changed, while an interaction settles, during a camera tween, or
 * while auto-rotating; never while off-screen or in a hidden tab. Heavy layers
 * (muscles, vessels, nerves, lymphatics) are downloaded only when first shown.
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
  type Intersection,
  type Material,
  type Object3D,
  type Texture,
} from 'three'
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js'
import gsap from 'gsap'

import { AnatomyAssetManager, type ModelLoader } from '../AssetManager'
import { disposeMaterial, disposeObject3D } from '../dispose'
import { probeWebGL, type WebGLProbe } from '../webgl'
import { MARKER_RESTING, SHADOW_INK } from '../palette'
import { AtlasEmitter } from './emitter'
import { applyPlacement } from './placement'
import { createBodyShell, createFloorDisc, type BodyShell } from './bodyShell'
import {
  DEFAULT_BODY_OPACITY,
  LAYER_RENDER_ORDER,
  XRAY_LAYER_OPACITY,
  createSkinLook,
  createSolidMaterial,
  type SkinLook,
} from './layers'
import type {
  AtlasBodyDto,
  AtlasEventMap,
  AtlasEventName,
  AtlasFailureReason,
  AtlasLayerDto,
  AtlasLayerKey,
  AtlasLayerStatus,
  AtlasOrganDto,
  AtlasSex,
  BodyAtlasOptions,
  Unsubscribe,
} from './types'

/**
 * Default framing: crown to mid-thigh. Every organ sits between the pelvis and
 * the crown, so a full-length figure would spend a third of the stage on legs
 * and leave the organs small; the legs are one scroll away.
 */
const CAMERA_FOV = 32
/** Height of the orbit target in the default framing; exported for the tests. */
export const HOME_TARGET_Y = 1.55
const DEFAULT_TARGET = new Vector3(0, HOME_TARGET_Y, 0)
const DEFAULT_POSITION = new Vector3(0, 1.95, 14.2)
const MIN_CAMERA_DISTANCE = 0.8
const MAX_CAMERA_DISTANCE = 32

/** Pan is allowed, but never so far that the body leaves the stage. */
const TARGET_BOUNDS = new Box3(new Vector3(-3, -5.5, -3), new Vector3(3, 5.5, 3))

/** How close a focus gets, as a multiple of the organ's bounding radius. */
const FOCUS_RADIUS_FACTOR = 5.4
const FOCUS_MIN_DISTANCE = 1.3

const SETTLE_MS = 450
const CAMERA_TWEEN_S = 0.8

/** Other systems while one is isolated: present as context, never in the way. */
export const FADED_OPACITY = 0.08
/** The organs layer under X-ray; re-exported for the tests. */
export const XRAY_ORGAN_OPACITY = XRAY_LAYER_OPACITY.organs
const XRAY_SELECTED_OPACITY = 0.95
/** Unselected parts while something is selected. Colour, not alpha: they stay solid. */
const DIMMED_BRIGHTNESS = 0.7

const HOVER_EMISSIVE = 0.24
/** Selection glow, in `--color-hotspot` — the platform's "this is the one" colour. */
const SELECT_EMISSIVE_COLOR = MARKER_RESTING
const SELECT_EMISSIVE = 0.4
const SKIN_HOVER_GLOW = 0.06
const SKIN_SELECT_GLOW = 0.12

/** Tissue tint for an organ placed from its own (textured) model. */
const MODEL_TINT_STRENGTH = 0.14
const MODEL_TINT_SATURATION = 0.35

/** Below this a part is see-through: a click passes on to what lies behind it. */
const SEE_THROUGH_ALPHA = 0.6

const CLICK_SLOP_PX = 6
const CLICK_TIMEOUT_MS = 700
/** One raycast per ~frame of pointer travel, trailing call included. */
export const HOVER_THROTTLE_MS = 60
/** Crossing the gap between two organs should not blink the chip. */
const HOVER_CLEAR_DEBOUNCE_MS = 100

export const LAYER_OBJECT_PREFIX = 'atlas-layer:'
export const MODEL_OBJECT_PREFIX = 'atlas-organ:'

/**
 * Test seams, as in `ViewerDependencies`. Production callers omit them; jsdom
 * has no WebGL and no network.
 */
export interface BodyAtlasDependencies {
  readonly createRenderer?: (canvas: HTMLCanvasElement) => WebGLRenderer
  readonly createLoader?: () => ModelLoader
  readonly probeWebGL?: () => WebGLProbe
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

/** One part: a layer child node, or an organ placed from its own model. */
interface PartGroup {
  /** null for an organ placed from its own model (it lives with the organs layer). */
  readonly layer: AtlasLayerKey | null
  readonly node: string
  readonly owner: OrganEntry | null
  readonly system: string | null
  readonly sex: AtlasSex | null
  readonly redundant: boolean
  readonly isSkin: boolean
  readonly objects: Object3D[]
  readonly materials: MaterialRecord[]
  /** Current alpha, for picking. */
  alpha: number
}

interface LayerEntry {
  readonly dto: AtlasLayerDto
  status: AtlasLayerStatus
  visible: boolean
  /** Byte progress of the request, 0..1. */
  progress: number
  /** Part of the initial load (reported by `load:progress` and `ready`). */
  initial: boolean
  root: Group | null
  groups: PartGroup[]
  loading: Promise<boolean> | null
}

type ModelStatus = 'none' | 'loading' | 'loaded' | 'failed'

interface OrganEntry {
  /** Replaced by `relabel` when only the copy changed (a language switch). */
  dto: AtlasOrganDto
  readonly groups: PartGroup[]
  hidden: boolean
  /** Only for `source.kind === 'model'`. */
  assets: AnatomyAssetManager | null
  modelStatus: ModelStatus
  modelProgress: number
}

export class BodyAtlasViewer {
  readonly #container: HTMLElement
  readonly #options: BodyAtlasOptions
  readonly #deps: BodyAtlasDependencies
  readonly #emitter = new AtlasEmitter()
  readonly #reducedMotion: boolean

  readonly #scene = new Scene()
  readonly #camera: PerspectiveCamera
  readonly #bodyGroup = new Group()
  readonly #raycaster = new Raycaster()

  #renderer: WebGLRenderer | null = null
  #canvas: HTMLCanvasElement | null = null
  #controls: OrbitControls | null = null
  #environment: Texture | null = null
  #floor: Mesh | null = null
  #fallbackShell: BodyShell | null = null
  #skinLook: SkinLook | null = null
  #loader: Promise<ModelLoader> | null = null

  readonly #layers = new Map<AtlasLayerKey, LayerEntry>()
  readonly #organs = new Map<string, OrganEntry>()
  /** `${layer}/${node}` → the organ that owns that part. */
  readonly #partOwners = new Map<string, OrganEntry>()
  /** Every mesh the atlas can hit, back to its part. */
  readonly #meshGroups = new WeakMap<Object3D, PartGroup>()
  #loadToken = 0

  #selected: string | null = null
  #hovered: string | null = null
  #isolatedSystem: string | null = null
  readonly #hiddenSystems = new Set<string>()
  #sex: AtlasSex = 'male'
  #xray = false
  #bodyOpacity = DEFAULT_BODY_OPACITY

  #rafId: number | null = null
  #dirty = true
  #busyUntil = 0
  #visible = true
  #tweens = 0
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
    options: BodyAtlasOptions = {},
    deps: BodyAtlasDependencies = {},
  ) {
    this.#container = container
    this.#options = options
    this.#deps = deps
    this.#reducedMotion = options.reducedMotion === true

    this.#camera = new PerspectiveCamera(CAMERA_FOV, 1, 0.05, 120)
    this.#camera.position.copy(DEFAULT_POSITION)
    this.#camera.lookAt(DEFAULT_TARGET)

    const probe = (deps.probeWebGL ?? probeWebGL)()
    this.#available = probe.available && this.#buildScene()

    if (!this.#available) {
      const detail =
        probe.detail !== ''
          ? probe.detail
          : 'This device could not start 3D rendering. The organ list is still available.'
      // Deferred: nobody can have subscribed before the constructor returns.
      queueMicrotask(() => {
        if (this.#disposed) return
        this.#emitFatal(detail)
      })
    }
  }

  // ---------------------------------------------------------------- content

  /**
   * Loads the visible layers and every model-placed organ in parallel.
   *
   * **Never rejects.** A failed layer emits `load:failed` with its key and the
   * rest carry on (a failed skin is replaced by the procedural body shell);
   * `ready` fires once the initial set has settled. Hidden layers download on
   * first show. Calling it again replaces the whole body (selection, hover,
   * isolation and hidden organs reset; X-ray, body opacity and sex persist,
   * since they are view settings, not content).
   */
  async loadBody(body: AtlasBodyDto): Promise<void> {
    if (this.#disposed) return
    if (!this.#available) {
      this.#emitFatal(
        'The 3D atlas cannot be shown on this device; the organ list is still available.',
      )
      return
    }

    this.#clearBody()
    const token = ++this.#loadToken

    for (const dto of body.organs) {
      // Slugs address every other method; a duplicate would make two organs
      // answer to one name. First one wins.
      if (this.#organs.has(dto.slug)) continue
      const entry: OrganEntry = {
        dto,
        groups: [],
        hidden: false,
        assets: null,
        modelStatus: dto.source.kind === 'model' ? 'loading' : 'none',
        modelProgress: 0,
      }
      this.#organs.set(dto.slug, entry)
      if (dto.source.kind === 'layer') {
        for (const part of dto.source.parts) {
          const key = partKey(part.layer, part.node)
          if (!this.#partOwners.has(key)) this.#partOwners.set(key, entry)
        }
      }
    }

    for (const dto of body.layers) {
      if (this.#layers.has(dto.key)) continue
      this.#layers.set(dto.key, {
        dto,
        status: 'idle',
        visible: dto.visible,
        progress: 0,
        initial: dto.visible,
        root: null,
        groups: [],
        loading: null,
      })
    }

    // No skin in the body at all: the procedural silhouette stands in, so the
    // organs never float in empty space.
    if (!this.#layers.has('skin')) this.#mountFallbackShell()

    const pending: Promise<boolean>[] = []
    for (const layer of this.#layers.values()) {
      if (layer.visible) pending.push(this.#ensureLayer(layer, token))
    }
    for (const entry of this.#organs.values()) {
      if (entry.dto.source.kind === 'model') pending.push(this.#loadModelOrgan(entry, token))
    }

    if (pending.length === 0) {
      this.#emitter.emit('ready', { loaded: 0, failed: 0 })
      return
    }

    this.#emitProgress()
    const results = await Promise.all(pending)
    if (this.#disposed || token !== this.#loadToken) return

    const loaded = results.filter(Boolean).length
    this.#requestRender()
    this.#emitter.emit('ready', { loaded, failed: results.length - loaded })
  }

  // ----------------------------------------------------------------- layers

  /**
   * Shows or hides a layer. The first show of a layer downloads it; the
   * promise resolves when it is drawn (true) or has failed (false).
   */
  setLayerVisible(key: AtlasLayerKey, visible: boolean): Promise<boolean> {
    if (this.#disposed) return Promise.resolve(false)
    const layer = this.#layers.get(key)
    if (layer === undefined) return Promise.resolve(false)

    if (layer.visible !== visible) {
      layer.visible = visible
      if (layer.root !== null) layer.root.visible = visible
      if (!visible) {
        if (this.#selected !== null && this.#ownerOnlyIn(this.#selected, key)) {
          this.selectOrgan(null)
        }
        if (this.#hovered !== null && this.#ownerOnlyIn(this.#hovered, key)) this.#setHovered(null)
      }
      this.#emitLayer(layer)
      this.#applyAllVisuals()
    }

    if (!visible) return Promise.resolve(layer.status === 'loaded')
    return this.#ensureLayer(layer, this.#loadToken)
  }

  isLayerVisible(key: AtlasLayerKey): boolean {
    return this.#layers.get(key)?.visible ?? false
  }

  layerStatus(key: AtlasLayerKey): AtlasLayerStatus | null {
    return this.#layers.get(key)?.status ?? null
  }

  /**
   * Takes new names (and system names and colours) for organs already in the
   * body, without reloading anything — a language switch changes the copy,
   * not the anatomy. Organs not in the body are ignored; the source of an
   * organ never changes here.
   */
  relabel(organs: readonly AtlasOrganDto[]): void {
    if (this.#disposed) return
    for (const dto of organs) {
      const entry = this.#organs.get(dto.slug)
      if (entry === undefined) continue
      entry.dto = { ...dto, source: entry.dto.source }
    }
    if (this.#hoverChip !== null) {
      // Redraw the chip's text on its next show.
      delete this.#hoverChip.dataset['slug']
      this.#hoverChip.hidden = true
    }
  }

  // -------------------------------------------------------------- selection

  /**
   * Selects an organ (warm glow, others slightly dimmed) or clears selection.
   * An unknown, hidden or other-sex slug clears it. Selecting an organ whose
   * layer is hidden shows that layer. Emits `organ:selected` on change only.
   */
  selectOrgan(slug: string | null): void {
    if (this.#disposed) return

    const entry = slug === null ? undefined : this.#organs.get(slug)
    const next = entry !== undefined && this.#isSelectable(entry) ? entry.dto.slug : null
    if (next === this.#selected) return

    this.#selected = next
    if (entry !== undefined && next !== null) void this.#revealLayersOf(entry)
    this.#applyAllVisuals()
    this.#emitter.emit('organ:selected', { slug: next })
  }

  /** Programmatic hover — a list row under the mouse lighting its organ up. No chip. */
  hoverOrgan(slug: string | null): void {
    if (this.#disposed) return
    const entry = slug === null ? undefined : this.#organs.get(slug)
    this.#setHovered(entry !== undefined && this.#isSelectable(entry) ? entry : null)
  }

  setOrganVisible(slug: string, visible: boolean): void {
    if (this.#disposed) return
    const entry = this.#organs.get(slug)
    if (entry === undefined || entry.hidden === !visible) return

    entry.hidden = !visible
    if (!visible) {
      if (this.#hovered === slug) this.#setHovered(null)
      if (this.#selected === slug) this.selectOrgan(null)
    }
    this.#applyAllVisuals()
  }

  /** Hides or shows every part of one system, owned or not. */
  setSystemVisible(systemSlug: string, visible: boolean): void {
    if (this.#disposed) return
    if (visible) this.#hiddenSystems.delete(systemSlug)
    else this.#hiddenSystems.add(systemSlug)

    if (!visible) {
      const selected = this.#selected === null ? undefined : this.#organs.get(this.#selected)
      if (selected !== undefined && !this.#isSelectable(selected)) this.selectOrgan(null)
      const hovered = this.#hovered === null ? undefined : this.#organs.get(this.#hovered)
      if (hovered !== undefined && !this.#isSelectable(hovered)) this.#setHovered(null)
    }
    this.#applyAllVisuals()
  }

  /**
   * Fades every part outside `systemSlug` to FADED_OPACITY; null restores.
   * Faded parts stay visible as context but stop answering the pointer. The
   * layers that carry the system are shown (and downloaded) if they were
   * hidden — isolating the nervous system with the nerves layer off would
   * otherwise show nothing at all.
   */
  isolateSystem(systemSlug: string | null): void {
    if (this.#disposed) return
    this.#isolatedSystem = systemSlug

    if (systemSlug !== null) {
      for (const layer of this.#layers.values()) {
        if (!layer.visible && this.#layerCarries(layer, systemSlug)) {
          void this.setLayerVisible(layer.dto.key, true)
        }
      }
    }

    const hovered = this.#hovered === null ? undefined : this.#organs.get(this.#hovered)
    if (hovered !== undefined && this.#isOrganFaded(hovered)) this.#setHovered(null)

    this.#applyAllVisuals()
  }

  /**
   * Which reproductive set is drawn. BodyParts3D is a male body and the female
   * organs are illustrative in the same pelvis, so the two never show together.
   */
  setSex(sex: AtlasSex): void {
    if (this.#disposed || sex === this.#sex) return
    this.#sex = sex
    const selected = this.#selected === null ? undefined : this.#organs.get(this.#selected)
    if (selected !== undefined && !this.#isSelectable(selected)) this.selectOrgan(null)
    const hovered = this.#hovered === null ? undefined : this.#organs.get(this.#hovered)
    if (hovered !== undefined && !this.#isSelectable(hovered)) this.#setHovered(null)
    this.#applyAllVisuals()
  }

  get sex(): AtlasSex {
    return this.#sex
  }

  // ------------------------------------------------------------------- look

  /** 0 hides the skin, the default is a clear warm film, 1 is opaque skin. */
  setBodyOpacity(opacity: number): void {
    if (this.#disposed) return
    this.#bodyOpacity = Number.isFinite(opacity) ? Math.min(1, Math.max(0, opacity)) : 1
    this.#fallbackShell?.setOpacity(this.#bodyOpacity)
    this.#applyAllVisuals()
  }

  /** Skin to an outline, skeleton and muscles translucent, organs half-transparent. */
  setXray(enabled: boolean): void {
    if (this.#disposed) return
    this.#xray = enabled
    this.#fallbackShell?.setXray(enabled)
    this.#applyAllVisuals()
  }

  // ------------------------------------------------------------------- view

  /**
   * Flies to an organ. Waits for its layer when that is still downloading.
   * Resolves when the camera arrives — immediately under reduced motion, or
   * for an unknown, hidden or unloaded organ. Never rejects.
   */
  async focusOrgan(slug: string): Promise<void> {
    if (this.#disposed || this.#controls === null) return
    const entry = this.#organs.get(slug)
    if (entry === undefined || !this.#isSelectable(entry)) return

    await this.#revealLayersOf(entry)
    if (this.#disposed || this.#controls === null) return

    const bounds = new Box3()
    for (const group of entry.groups) {
      if (!this.#groupVisible(group)) continue
      for (const object of group.objects) bounds.expandByObject(object)
    }
    if (bounds.isEmpty()) return

    const centre = bounds.getCenter(new Vector3())
    const radius = bounds.getSize(new Vector3()).length() / 2
    // A portrait stage (a phone, or the tall desktop column) is the narrow side.
    const aspect = Math.min(1, Math.max(0.4, this.#camera.aspect))
    const distance = Math.min(
      MAX_CAMERA_DISTANCE,
      Math.max(FOCUS_MIN_DISTANCE, radius * FOCUS_RADIUS_FACTOR) / aspect,
    )

    // Keep the current viewing direction, so a focus from the back stays there.
    const direction = this.#camera.position.clone().sub(this.#controls.target).normalize()
    if (direction.lengthSq() === 0) direction.set(0, 0, 1)

    TARGET_BOUNDS.clampPoint(centre, centre)
    await this.#flyTo(centre, centre.clone().addScaledVector(direction, distance))
  }

  resetView(): void {
    if (this.#disposed) return
    void this.#flyTo(DEFAULT_TARGET.clone(), DEFAULT_POSITION.clone())
  }

  /** Refused under reduced motion, as in the organ viewer: the preference wins. */
  setAutoRotate(enabled: boolean): void {
    if (this.#disposed || this.#controls === null) return
    this.#controls.autoRotate = enabled && !this.#reducedMotion
    this.#requestRender()
  }

  // ----------------------------------------------------------------- events

  on<E extends AtlasEventName>(
    event: E,
    handler: (payload: AtlasEventMap[E]) => void,
  ): Unsubscribe {
    return this.#emitter.on(event, handler)
  }

  // -------------------------------------------------------------- lifecycle

  /**
   * Frees every GPU resource, listener, observer, timer and tween this atlas
   * created. The test suite asserts geometry and texture counts return to zero.
   */
  dispose(): void {
    if (this.#disposed) return
    this.#disposed = true
    this.#loadToken += 1

    if (this.#rafId !== null) cancelAnimationFrame(this.#rafId)
    this.#rafId = null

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

    this.#clearBody()

    if (this.#floor !== null) disposeObject3D(this.#floor)
    this.#floor = null

    this.#environment?.dispose()
    this.#environment = null
    this.#scene.environment = null
    this.#scene.clear()

    this.#renderer?.dispose()
    // Drop the context now, not at the next GC: browsers cap live contexts per page.
    this.#renderer?.forceContextLoss()
    this.#renderer = null

    this.#canvas?.remove()
    this.#canvas = null

    this.#emitter.clear()
  }

  // ------------------------------------------------------------- internals

  #emitFatal(detail: string): void {
    this.#emitter.emit('load:failed', {
      reason: 'webgl-unavailable',
      detail,
      layer: null,
      slug: null,
    })
  }

  /** Returns false when the renderer cannot be created; the caller reports it. */
  #buildScene(): boolean {
    const canvas = document.createElement('canvas')
    canvas.className = 'body-atlas__canvas'
    canvas.style.display = 'block'
    canvas.style.width = '100%'
    canvas.style.height = '100%'
    canvas.style.touchAction = 'none'
    canvas.style.cursor = 'grab'
    canvas.setAttribute('role', 'img')
    canvas.setAttribute('aria-label', this.#options.canvasLabel ?? 'Interactive 3D body atlas')

    let renderer: WebGLRenderer
    try {
      renderer =
        this.#deps.createRenderer?.(canvas) ??
        createDefaultRenderer(canvas, this.#options.lowPower === true)
    } catch {
      // The probe said yes and the driver said no — a blocklisted GPU or a
      // context cap. Same outcome as no WebGL at all, and it must not throw.
      return false
    }

    this.#container.append(canvas)
    this.#canvas = canvas
    configureColorPipeline(renderer)
    this.#renderer = renderer

    this.#scene.add(this.#bodyGroup)
    this.#buildLighting(renderer)

    const floor = createFloorDisc()
    this.#scene.add(floor)
    this.#floor = floor

    const controls = new OrbitControls(this.#camera, canvas)
    controls.target.copy(DEFAULT_TARGET)
    controls.enableDamping = true
    controls.dampingFactor = 0.08
    controls.enablePan = true
    controls.screenSpacePanning = true
    controls.minDistance = MIN_CAMERA_DISTANCE
    controls.maxDistance = MAX_CAMERA_DISTANCE
    // Never straight down on the crown, never far under the floor.
    controls.minPolarAngle = 0.18
    controls.maxPolarAngle = Math.PI / 2 + 0.38
    controls.autoRotate = false
    controls.autoRotateSpeed = 0.5
    controls.addEventListener('change', () => {
      TARGET_BOUNDS.clampPoint(controls.target, controls.target)
      this.#dirty = true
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
    this.#startLoop()
    return true
  }

  #buildLighting(renderer: WebGLRenderer): void {
    // Warm sky, warmer ground bounce: the Atelier room, not a lab.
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
      // No float render targets (low-end GPUs, every headless test). The
      // analytic lights above are the floor this falls back to.
    } finally {
      disposeObject3D(room)
    }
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

  /** Loads a layer once; later calls share the same promise. Never rejects. */
  #ensureLayer(layer: LayerEntry, token: number): Promise<boolean> {
    if (layer.status === 'loaded') return Promise.resolve(true)
    if (layer.status === 'failed') return Promise.resolve(false)
    if (layer.loading !== null) return layer.loading
    layer.loading = this.#loadLayer(layer, token)
    return layer.loading
  }

  async #loadLayer(layer: LayerEntry, token: number): Promise<boolean> {
    layer.status = 'loading'
    this.#emitLayer(layer)

    let scene: Group
    try {
      const loader = await this.#resolveLoader()
      scene = await new Promise<Group>((resolve, reject) => {
        loader.load(
          layer.dto.url,
          (gltf) => resolve(gltf.scene),
          (event) => {
            if (token !== this.#loadToken) return
            layer.progress = event.total > 0 ? Math.min(1, event.loaded / event.total) : 0
            if (layer.initial) this.#emitProgress()
          },
          (error) => reject(error instanceof Error ? error : new Error(String(error))),
        )
      })
    } catch (error) {
      if (this.#disposed || token !== this.#loadToken) return false
      layer.status = 'failed'
      layer.progress = 1
      layer.loading = null
      this.#emitter.emit('load:failed', {
        ...classifyLoadFailure(error),
        layer: layer.dto.key,
        slug: null,
      })
      if (layer.dto.key === 'skin') this.#mountFallbackShell()
      this.#emitLayer(layer)
      if (layer.initial) this.#emitProgress()
      return false
    }

    if (this.#disposed || token !== this.#loadToken) {
      disposeObject3D(scene)
      return false
    }

    this.#mountLayer(layer, scene)
    layer.status = 'loaded'
    layer.progress = 1
    layer.loading = null
    this.#emitLayer(layer)
    if (layer.initial) this.#emitProgress()
    this.#applyAllVisuals()
    return true
  }

  #mountLayer(layer: LayerEntry, scene: Group): void {
    const key = layer.dto.key
    scene.name = `${LAYER_OBJECT_PREFIX}${key}`
    scene.visible = layer.visible
    layer.root = scene

    const parts = [...layerContainer(scene, key).children]
    const redundant = new Set(layer.dto.redundantNodes ?? [])
    const originals = new Set<Material>()
    const renderOrder = LAYER_RENDER_ORDER[key]

    if (key === 'skin') {
      this.#skinLook?.dispose()
      this.#skinLook = createSkinLook()
    }

    for (const part of parts) {
      const node = part.name
      const owner = this.#partOwners.get(partKey(key, node)) ?? null
      const system =
        owner?.dto.system.slug ?? layer.dto.nodeSystems?.[node] ?? layer.dto.system ?? null
      const sex = layer.dto.sexNodes?.[node] ?? owner?.dto.sex ?? null

      const group: PartGroup = {
        layer: key,
        node,
        owner,
        system,
        sex,
        redundant: redundant.has(node),
        isSkin: key === 'skin',
        objects: [part],
        materials: [],
        alpha: 1,
      }

      if (key === 'skin') {
        const skin = this.#skinLook!
        this.#eachMesh(part, (mesh) => {
          for (const m of meshMaterials(mesh)) originals.add(m)
          mesh.material = skin.material
        })
      } else if (key === 'organs') {
        // Each part gets its own copies of the tissue materials A1 baked in,
        // so a glow on one organ never lights a neighbour that shared one.
        const clones = new Map<Material, Material>()
        this.#eachMesh(part, (mesh) => {
          const swap = (material: Material): Material => {
            originals.add(material)
            let clone = clones.get(material)
            if (clone === undefined) {
              clone = material.clone()
              clones.set(material, clone)
            }
            return clone
          }
          mesh.material = Array.isArray(mesh.material)
            ? (mesh.material as Material[]).map(swap)
            : swap(mesh.material as Material)
        })
        group.materials.push(...[...clones.values()].map((m) => recordMaterial(m)))
      } else {
        const material = createSolidMaterial(key)
        this.#eachMesh(part, (mesh) => {
          for (const m of meshMaterials(mesh)) originals.add(m)
          mesh.material = material
        })
        group.materials.push(recordMaterial(material))
      }

      this.#eachMesh(part, (mesh) => {
        mesh.renderOrder = renderOrder
        mesh.castShadow = false
        mesh.receiveShadow = false
        this.#meshGroups.set(mesh, group)
      })

      layer.groups.push(group)
      owner?.groups.push(group)
    }

    // The GLB's own materials are unreferenced now. Organ clones share their
    // textures, so only a replaced (non-organ) layer frees textures too.
    for (const material of originals) {
      if (key === 'organs') material.dispose()
      else disposeMaterial(material)
    }

    if (key === 'skin' && this.#fallbackShell !== null) {
      this.#fallbackShell.dispose()
      this.#fallbackShell = null
    }

    this.#bodyGroup.add(scene)
    scene.updateMatrixWorld(true)
  }

  #eachMesh(root: Object3D, visit: (mesh: Mesh) => void): void {
    root.traverse((object) => {
      if (object instanceof Mesh) visit(object)
    })
  }

  #mountFallbackShell(): void {
    if (this.#fallbackShell !== null || this.#disposed) return
    const shell = createBodyShell()
    shell.setOpacity(this.#bodyOpacity)
    shell.setXray(this.#xray)
    this.#scene.add(shell.group)
    this.#fallbackShell = shell
    this.#requestRender()
  }

  /** An organ the manifest does not know, from its own FIT-space GLB. */
  async #loadModelOrgan(entry: OrganEntry, token: number): Promise<boolean> {
    const source = entry.dto.source
    if (source.kind !== 'model') return false

    const assets = new AnatomyAssetManager({
      createLoader: this.#deps.createLoader,
      maxAnisotropy: this.#renderer?.capabilities.getMaxAnisotropy() ?? 1,
    })
    entry.assets = assets

    try {
      const model = await assets.load(source.url, (loaded, total) => {
        if (token !== this.#loadToken) return
        entry.modelProgress = total > 0 ? Math.min(1, loaded / total) : 0
        this.#emitProgress()
      })
      if (this.#disposed || token !== this.#loadToken) return false

      const primary = new Group()
      primary.name = `${MODEL_OBJECT_PREFIX}${entry.dto.slug}`
      primary.add(model.root)
      applyPlacement(primary, source.placement)
      const objects: Object3D[] = [primary]

      if (source.placement.mirror === true) {
        // A clone shares geometry and materials, so the second eye costs a
        // draw call and nothing else.
        const mirror = new Group()
        mirror.name = `${MODEL_OBJECT_PREFIX}${entry.dto.slug}:mirror`
        mirror.add(model.root.clone())
        applyPlacement(mirror, source.placement, true)
        objects.push(mirror)
      }

      const group: PartGroup = {
        layer: null,
        node: entry.dto.slug,
        owner: entry,
        system: entry.dto.system.slug,
        sex: entry.dto.sex,
        redundant: false,
        isSkin: false,
        objects,
        materials: collectTintedMaterials(model.root, entry.dto.accentColor),
        alpha: 1,
      }
      for (const object of objects) {
        this.#eachMesh(object, (mesh) => {
          mesh.renderOrder = LAYER_RENDER_ORDER.organs
          this.#meshGroups.set(mesh, group)
        })
        this.#bodyGroup.add(object)
      }
      entry.groups.push(group)
      entry.modelStatus = 'loaded'
      entry.modelProgress = 1
      this.#emitProgress()
      this.#applyAllVisuals()
      return true
    } catch (error) {
      // A disposal or a replacing loadBody raced the response: not a failure.
      if (this.#disposed || token !== this.#loadToken) return false
      entry.modelStatus = 'failed'
      entry.modelProgress = 1
      this.#emitter.emit('load:failed', {
        ...classifyLoadFailure(error),
        layer: null,
        slug: entry.dto.slug,
      })
      this.#emitProgress()
      return false
    }
  }

  #clearBody(): void {
    for (const layer of this.#layers.values()) {
      if (layer.root !== null) disposeObject3D(layer.root)
      layer.root = null
      layer.groups = []
    }
    this.#layers.clear()

    for (const entry of this.#organs.values()) {
      for (const group of entry.groups) {
        if (group.layer !== null) continue
        for (const object of group.objects) {
          object.removeFromParent()
          object.clear()
        }
      }
      // The manager owns a placed model's geometry, materials and textures,
      // and a request still in flight is freed the moment it lands.
      entry.assets?.dispose()
      entry.assets = null
    }
    this.#organs.clear()
    this.#partOwners.clear()

    this.#skinLook?.dispose()
    this.#skinLook = null
    this.#fallbackShell?.dispose()
    this.#fallbackShell = null

    this.#selected = null
    this.#hovered = null
    this.#isolatedSystem = null
    this.#hiddenSystems.clear()
    if (this.#hoverChip !== null) this.#hoverChip.hidden = true
    this.#requestRender()
  }

  #emitProgress(): void {
    let total = 0
    let settled = 0
    let sum = 0
    for (const layer of this.#layers.values()) {
      if (!layer.initial) continue
      total += 1
      const done = layer.status === 'loaded' || layer.status === 'failed'
      if (done) settled += 1
      sum += done ? 1 : layer.progress
    }
    for (const entry of this.#organs.values()) {
      if (entry.dto.source.kind !== 'model') continue
      total += 1
      const done = entry.modelStatus === 'loaded' || entry.modelStatus === 'failed'
      if (done) settled += 1
      sum += done ? 1 : entry.modelProgress
    }
    if (total === 0) return
    this.#emitter.emit('load:progress', { loaded: settled, total, fraction: sum / total })
  }

  #emitLayer(layer: LayerEntry): void {
    this.#emitter.emit('layer:changed', {
      key: layer.dto.key,
      visible: layer.visible,
      status: layer.status,
    })
  }

  // ------------------------------------------------------------ state rules

  /** The layers an organ lives in (model-placed organs live with the organs layer). */
  #layersOf(entry: OrganEntry): AtlasLayerKey[] {
    if (entry.dto.source.kind === 'model') return ['organs']
    return [...new Set(entry.dto.source.parts.map((part) => part.layer))]
  }

  /** True when every layer the organ lives in is `key`. */
  #ownerOnlyIn(slug: string, key: AtlasLayerKey): boolean {
    const entry = this.#organs.get(slug)
    if (entry === undefined) return false
    return this.#layersOf(entry).every((layer) => layer === key)
  }

  /** Shows the organ's layers; resolves once they have settled. */
  #revealLayersOf(entry: OrganEntry): Promise<unknown> {
    const layers = this.#layersOf(entry).filter((key) => this.#layers.has(key))
    if (layers.some((key) => this.#layers.get(key)?.visible === true)) {
      // Already on screen through one of its layers; still wait for downloads.
      return Promise.all(
        layers
          .map((key) => this.#layers.get(key)!)
          .filter((layer) => layer.visible)
          .map((layer) => this.#ensureLayer(layer, this.#loadToken)),
      )
    }
    return Promise.all(layers.map((key) => this.setLayerVisible(key, true)))
  }

  #layerCarries(layer: LayerEntry, systemSlug: string): boolean {
    if (layer.dto.key === 'skin') return false
    if (layer.dto.system === systemSlug) return true
    if (Object.values(layer.dto.nodeSystems ?? {}).includes(systemSlug)) return true
    for (const entry of this.#organs.values()) {
      if (entry.dto.system.slug !== systemSlug || entry.dto.source.kind !== 'layer') continue
      if (entry.dto.source.parts.some((part) => part.layer === layer.dto.key)) return true
    }
    return false
  }

  /** Could this organ be selected at all right now (ignoring layer visibility)? */
  #isSelectable(entry: OrganEntry): boolean {
    if (entry.hidden) return false
    if (entry.dto.sex !== null && entry.dto.sex !== this.#sex) return false
    if (this.#hiddenSystems.has(entry.dto.system.slug)) return false
    if (entry.dto.source.kind === 'model') return entry.modelStatus !== 'failed'
    // Every layer it lives in failed: there is nothing to show.
    const layers = this.#layersOf(entry).map((key) => this.#layers.get(key))
    return layers.some((layer) => layer !== undefined && layer.status !== 'failed')
  }

  #isOrganFaded(entry: OrganEntry): boolean {
    return this.#isolatedSystem !== null && entry.dto.system.slug !== this.#isolatedSystem
  }

  #isGroupFaded(group: PartGroup): boolean {
    return this.#isolatedSystem !== null && group.system !== this.#isolatedSystem
  }

  #groupVisible(group: PartGroup): boolean {
    const layerKey = group.layer ?? 'organs'
    const layer = this.#layers.get(layerKey)
    // A model-placed organ with no organs layer in the body is always shown.
    if (layer !== undefined && !layer.visible) return false
    if (group.sex !== null && group.sex !== this.#sex) return false
    if (group.redundant) {
      const organs = this.#layers.get('organs')
      if (organs !== undefined && organs.visible && organs.status === 'loaded') return false
    }
    if (group.owner?.hidden === true) return false
    if (group.system !== null && this.#hiddenSystems.has(group.system)) return false
    if (group.isSkin && this.#bodyOpacity <= 0) return false
    return true
  }

  #applyAllVisuals(): void {
    for (const layer of this.#layers.values()) {
      for (const group of layer.groups) this.#applyGroupVisuals(group)
    }
    for (const entry of this.#organs.values()) {
      for (const group of entry.groups) if (group.layer === null) this.#applyGroupVisuals(group)
    }
    this.#requestRender()
  }

  /**
   * Derives a part's whole look from the atlas state, every time, from the
   * baseline taken at load. Nothing is toggled incrementally, so no order of
   * isolate / select / X-ray / hover / sex can leave a part in a state the
   * current settings do not describe.
   */
  #applyGroupVisuals(group: PartGroup): void {
    const visible = this.#groupVisible(group)
    for (const object of group.objects) object.visible = visible

    const slug = group.owner?.dto.slug ?? null
    const faded = this.#isGroupFaded(group)
    const selected = slug !== null && this.#selected === slug
    const hovered = slug !== null && this.#hovered === slug
    const dimmed = this.#selected !== null && !selected && !faded

    if (group.isSkin) {
      const skin = this.#skinLook
      if (skin === null) return
      skin.apply({
        opacity: this.#bodyOpacity,
        xray: this.#xray,
        faded,
        highlight: selected
          ? { color: SELECT_EMISSIVE_COLOR, strength: SKIN_SELECT_GLOW }
          : hovered
            ? {
                color: group.owner?.dto.accentColor ?? SELECT_EMISSIVE_COLOR,
                strength: SKIN_HOVER_GLOW,
              }
            : null,
      })
      group.alpha = skin.centreAlpha
      return
    }

    const layerKey = group.layer ?? 'organs'
    let opacity = 1
    if (faded) opacity = FADED_OPACITY
    else if (this.#xray && layerKey !== 'skin') {
      opacity = selected ? XRAY_SELECTED_OPACITY : XRAY_LAYER_OPACITY[layerKey]
    }
    group.alpha = opacity

    const selectGlow = new Color(SELECT_EMISSIVE_COLOR)
    const hoverGlow = new Color(group.owner?.dto.accentColor ?? SELECT_EMISSIVE_COLOR)

    for (const record of group.materials) {
      const material = record.material
      const transparent = opacity < 1 || record.transparent
      if (material.transparent !== transparent) material.needsUpdate = true

      material.transparent = transparent
      material.opacity = record.opacity * opacity
      // A translucent part that writes depth hides whatever is behind it,
      // which is exactly what X-ray exists to show.
      material.depthWrite = opacity >= 1 ? record.depthWrite : false

      if (material.color !== undefined && record.color !== null) {
        material.color.copy(record.color)
        if (dimmed) material.color.multiplyScalar(DIMMED_BRIGHTNESS)
      }

      if (material.emissive !== undefined) {
        if (selected) {
          material.emissive.copy(selectGlow)
          material.emissiveIntensity = SELECT_EMISSIVE + (hovered ? 0.1 : 0)
        } else if (hovered) {
          material.emissive.copy(hoverGlow)
          material.emissiveIntensity = HOVER_EMISSIVE
        } else {
          material.emissive.copy(record.emissive ?? new Color(0x000000))
          material.emissiveIntensity = record.emissiveIntensity
        }
      }
    }
  }

  #setHovered(entry: OrganEntry | null): void {
    const next = entry?.dto.slug ?? null
    if (next === this.#hovered) return

    this.#hovered = next
    this.#applyAllVisuals()

    this.#emitter.emit(
      'organ:hovered',
      entry === null ? { slug: null } : { slug: entry.dto.slug, name: entry.dto.name },
    )
  }

  // ------------------------------------------------------------------ loop

  #startLoop(): void {
    const tick = (): void => {
      this.#rafId = requestAnimationFrame(tick)
      this.#renderFrame()
    }
    this.#rafId = requestAnimationFrame(tick)
  }

  #renderFrame(): void {
    const renderer = this.#renderer
    const controls = this.#controls
    if (renderer === null || controls === null) return
    if (!this.#visible) return
    if (typeof document !== 'undefined' && document.hidden) return

    const busy = nowMs() < this.#busyUntil
    const animating = controls.autoRotate || this.#tweens > 0
    if (!this.#dirty && !busy && !animating) return

    controls.update()
    renderer.render(this.#scene, this.#camera)
    this.#dirty = false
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
    this.#camera.aspect = width / height
    this.#camera.updateProjectionMatrix()
    this.#requestRender()
  }

  #handleVisibilityChange = (): void => {
    if (typeof document !== 'undefined' && !document.hidden) this.#keepAwake(SETTLE_MS)
  }

  /** Eases camera and target together; resolves on arrival or interruption. */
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
          onUpdate: () => this.#requestRender(),
          onComplete: done,
          onInterrupt: done,
        })
      })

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
    this.#pointerDown = { x: event.clientX, y: event.clientY, at: nowMs() }
  }

  #handlePointerUp = (event: PointerEvent): void => {
    const down = this.#pointerDown
    this.#pointerDown = null
    if (down === null) return

    const travelled = Math.hypot(event.clientX - down.x, event.clientY - down.y)
    if (travelled > CLICK_SLOP_PX || nowMs() - down.at > CLICK_TIMEOUT_MS) return

    const entry = this.#pickAt({ x: event.clientX, y: event.clientY })
    this.selectOrgan(entry?.dto.slug ?? null)
  }

  /**
   * Hover, throttled to one raycast per HOVER_THROTTLE_MS with a trailing call,
   * so the position the pointer stopped at is always the one resolved. Fine
   * pointers only: on touch a "move" is the start of a tap or a drag.
   */
  #handlePointerMove = (event: PointerEvent): void => {
    if (this.#canvas === null || !this.#hoverEnabled(event)) return

    const client = { x: event.clientX, y: event.clientY }
    const elapsed = nowMs() - this.#hoverAt

    if (elapsed >= HOVER_THROTTLE_MS) {
      this.#resolveHover(client)
      return
    }

    if (this.#hoverTimer !== null) clearTimeout(this.#hoverTimer)
    this.#hoverTimer = setTimeout(() => this.#resolveHover(client), HOVER_THROTTLE_MS - elapsed)
  }

  #resolveHover(client: { x: number; y: number }): void {
    if (this.#disposed || this.#canvas === null) return
    this.#hoverAt = nowMs()
    this.#hoverTimer = null

    const entry = this.#pickAt(client)
    this.#canvas.style.cursor = entry === null ? 'grab' : 'pointer'

    if (entry === null) {
      if (this.#hovered === null) return
      this.#scheduleHoverClear()
      return
    }

    this.#cancelHoverClear()
    this.#setHovered(entry)
    this.#showHoverChip(entry, client)
  }

  #scheduleHoverClear(): void {
    if (this.#hoverClearTimer !== null) return
    this.#hoverClearTimer = setTimeout(() => {
      this.#hoverClearTimer = null
      if (this.#disposed) return
      this.#setHovered(null)
      if (this.#hoverChip !== null) this.#hoverChip.hidden = true
    }, HOVER_CLEAR_DEBOUNCE_MS)
  }

  #cancelHoverClear(): void {
    if (this.#hoverClearTimer === null) return
    clearTimeout(this.#hoverClearTimer)
    this.#hoverClearTimer = null
  }

  #handlePointerLeave = (): void => {
    this.#pointerDown = null
    if (this.#hoverTimer !== null) {
      clearTimeout(this.#hoverTimer)
      this.#hoverTimer = null
    }
    this.#cancelHoverClear()
    if (this.#hoverChip !== null) this.#hoverChip.hidden = true
    if (this.#canvas !== null) this.#canvas.style.cursor = 'grab'
    this.#setHovered(null)
  }

  #hoverEnabled(event: PointerEvent): boolean {
    if (event.pointerType === 'touch' || event.pointerType === 'pen') return false
    if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') return true
    return window.matchMedia('(hover: hover)').matches
  }

  /**
   * The chip is the atlas's own DOM, positioned imperatively — binding it to
   * reactive state would re-render the page on every pick. It inherits the
   * host's font (so Bangla gets the Bangla face); the host may restyle
   * `.body-atlas__hover-chip` and must give the container `position: relative`.
   */
  #showHoverChip(entry: OrganEntry, client: { x: number; y: number }): void {
    let chip = this.#hoverChip
    if (chip === null) {
      chip = document.createElement('div')
      chip.className = 'body-atlas__hover-chip'
      // Decorative: the organ list announces names; a live region firing on
      // every mouse move would be noise.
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
        fontFamily: 'inherit',
        fontSize: '12px',
        fontWeight: '500',
        lineHeight: '1.5',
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
        background: entry.dto.system.color,
        flex: 'none',
      } satisfies Partial<CSSStyleDeclaration>)
      const label = document.createElement('span')
      label.textContent = entry.dto.name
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
   * What the student clicked: the nearest part they can actually see.
   *
   * - A hidden or faded part is ignored entirely.
   * - A see-through part (the default skin, anything under X-ray) lets the
   *   click pass on, but is remembered as a fallback — so clicking the body
   *   where no organ lies still selects the skin, and a click on the X-rayed
   *   rib cage in front of nothing still selects the rib cage.
   * - An opaque part nobody owns (the femur, the chest muscles) stops the click:
   *   what you see is what you pick.
   *
   * The skin, one 90k-triangle mesh in front of everything, is only
   * raycast when nothing else answered.
   */

  #pickAt(client: { x: number; y: number }): OrganEntry | null {
    const canvas = this.#canvas
    if (canvas === null) return null

    const rect = canvas.getBoundingClientRect()
    const width = canvas.clientWidth || rect.width || 1
    const height = canvas.clientHeight || rect.height || 1
    const ndc = new Vector2(
      ((client.x - rect.left) / width) * 2 - 1,
      -((client.y - rect.top) / height) * 2 + 1,
    )

    const roots: Object3D[] = []
    let skinRoot: Object3D | null = null
    for (const layer of this.#layers.values()) {
      if (layer.root === null || !layer.visible) continue
      if (layer.dto.key === 'skin') skinRoot = layer.root
      else roots.push(layer.root)
    }
    for (const entry of this.#organs.values()) {
      for (const group of entry.groups) if (group.layer === null) roots.push(...group.objects)
    }

    this.#camera.updateMatrixWorld()
    this.#raycaster.setFromCamera(ndc, this.#camera)

    // A holder, not a `let`: the closure below assigns it.
    const seen: { fallback: OrganEntry | null } = { fallback: null }
    const consider = (hits: Intersection[]): OrganEntry | null | undefined => {
      for (const hit of hits) {
        const group = this.#meshGroups.get(hit.object)
        if (group === undefined || !this.#groupVisible(group) || this.#isGroupFaded(group)) continue
        if (!isShown(hit.object)) continue
        const owner = group.owner !== null && this.#isSelectable(group.owner) ? group.owner : null
        if (group.alpha < SEE_THROUGH_ALPHA) {
          if (seen.fallback === null && owner !== null) seen.fallback = owner
          continue
        }
        // An opaque part: it is what was clicked, owned or not.
        return owner
      }
      return undefined
    }

    const inner =
      roots.length > 0 ? consider(this.#raycaster.intersectObjects(roots, true)) : undefined
    if (inner !== undefined) return inner
    if (seen.fallback !== null) return seen.fallback
    if (skinRoot !== null) {
      const skin = consider(this.#raycaster.intersectObject(skinRoot, true))
      if (skin !== undefined) return skin
    }
    return seen.fallback
  }
}

/**
 * C1 layers are scene → `<layer>` → parts. GLTFLoader renames the root node
 * `<layer>_1` when the scene already carries the name, and a GLB may also have
 * no root node at all; either way, descend through lone wrapper groups named
 * for the layer (or unnamed) to the node whose children are the parts.
 */
function layerContainer(scene: Object3D, key: AtlasLayerKey): Object3D {
  const wrapper = new RegExp(`^${key}(_\\d+)?$`)
  let container: Object3D = scene
  for (let depth = 0; depth < 4; depth += 1) {
    const only = container.children.length === 1 ? container.children[0] : undefined
    if (only === undefined || only instanceof Mesh) break
    if (only.name !== '' && !wrapper.test(only.name)) break
    container = only
  }
  return container
}

function partKey(layer: AtlasLayerKey, node: string): string {
  return `${layer}/${node}`
}

function meshMaterials(mesh: Mesh): Material[] {
  return Array.isArray(mesh.material) ? (mesh.material as Material[]) : [mesh.material as Material]
}

function recordMaterial(material: Material): MaterialRecord {
  const typed = material as TunableMaterial
  return {
    material: typed,
    color: typed.color?.clone() ?? null,
    emissive: typed.emissive?.clone() ?? null,
    emissiveIntensity: typed.emissiveIntensity ?? 1,
    opacity: typed.opacity,
    transparent: typed.transparent,
    depthWrite: typed.depthWrite,
  }
}

/** Materials of a model-placed organ, each with a muted blend of the accent. */
function collectTintedMaterials(root: Object3D, accentColor: string): MaterialRecord[] {
  const records: MaterialRecord[] = []
  const seen = new Set<Material>()
  const tint = new Color(accentColor)
  const hsl = { h: 0, s: 0, l: 0 }
  tint.getHSL(hsl)
  tint.setHSL(hsl.h, hsl.s * MODEL_TINT_SATURATION, hsl.l)

  root.traverse((object) => {
    if (!(object instanceof Mesh)) return
    for (const material of meshMaterials(object)) {
      if (seen.has(material)) continue
      seen.add(material)
      const typed = material as TunableMaterial
      if (typed.color !== undefined) {
        typed.color.lerp(tint, MODEL_TINT_STRENGTH)
        typed.needsUpdate = true
      }
      records.push(recordMaterial(typed))
    }
  })
  return records
}

/** Raycasting ignores `visible`; a hit on a hidden ancestor's child is no hit. */
function isShown(object: Object3D): boolean {
  let node: Object3D | null = object
  while (node !== null) {
    if (!node.visible) return false
    node = node.parent
  }
  return true
}

function createDefaultRenderer(canvas: HTMLCanvasElement, lowPower: boolean): WebGLRenderer {
  const renderer = new WebGLRenderer({
    canvas,
    antialias: !lowPower,
    alpha: true,
    powerPreference: lowPower ? 'low-power' : 'high-performance',
  })
  renderer.setPixelRatio(Math.min(globalThis.devicePixelRatio ?? 1, lowPower ? 1 : 2))
  return renderer
}

/** The organ viewer's colour pipeline, so an organ looks the same in both. */
function configureColorPipeline(renderer: WebGLRenderer): void {
  renderer.outputColorSpace = SRGBColorSpace
  renderer.toneMapping = ACESFilmicToneMapping
  renderer.toneMappingExposure = 1.05
}

/** Three soft panels to convolve into an environment map; see AnatomyViewer. */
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

function classifyLoadFailure(error: unknown): {
  reason: AtlasFailureReason
  detail: string
} {
  const message = error instanceof Error ? error.message : String(error)
  if (/\b404\b|not found/i.test(message)) {
    return { reason: 'model-not-found', detail: 'The 3D model is not available.' }
  }
  if (/parse|decode|invalid|unsupported|malformed/i.test(message)) {
    return { reason: 'decode-failed', detail: 'The 3D model could not be decoded.' }
  }
  return { reason: 'network', detail: 'The 3D model could not be downloaded.' }
}

function hexWithAlpha(hex: string, alpha: number): string {
  const value = Number.parseInt(hex.replace('#', ''), 16)
  const r = (value >> 16) & 255
  const g = (value >> 8) & 255
  const b = value & 255
  return `rgba(${String(r)}, ${String(g)}, ${String(b)}, ${String(alpha)})`
}

function nowMs(): number {
  return typeof performance === 'undefined' ? Date.now() : performance.now()
}
