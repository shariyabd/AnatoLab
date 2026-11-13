/**
 * The single bridge between Vue and the Living Body (handover 19, contract C6).
 *
 * `resources/js/anatomy/living/` is framework-free and never fetches; this file
 * is the only place in `resources/js` that imports it (invariant 3). It follows
 * the same rules as `useBodyAtlas.ts`:
 *
 * - **The viewer is never reactive.** It lives in a closure variable; only
 *   plain state is exposed as refs. Vitals arrive at ~4 Hz and replace one
 *   shallow ref, so a heartbeat never walks a reactive tree.
 * - **One idempotent teardown** on every unmount path, freeing the WebGL
 *   context, every layer and every listener.
 *
 * What it adds over a pass-through:
 *
 * - It fetches the C1 manifest (the flow paths are too large for a page prop)
 *   and maps it with the library's `toLivingLoadInput`, laying the server's
 *   translated organ names over the manifest's organs.
 * - It keeps the view settings (layers, X-ray, sex, low power) as page state,
 *   because the controls must show what is applied.
 * - It pauses while the tab is hidden and resumes when it returns.
 * - **No WebGL, still alive.** When 3D cannot start, it runs the headless
 *   `PhysiologyModel` on its own clock, so the vitals and the event feed still
 *   answer the scenario buttons.
 */

import { onBeforeUnmount, onMounted, onScopeDispose, ref, shallowRef, type Ref } from 'vue'
import {
  LivingBodyViewer,
  PhysiologyModel,
  VITALS_INTERVAL_S,
  clampSpeed,
  toLivingLoadInput,
  type Bp3dManifest,
  type LivingBodyOptions,
  type LivingEvent,
  type LivingLayerKey,
  type LivingOrganDto,
  type LivingScreenPoint,
  type ScenarioKey,
  type Unsubscribe,
  type VitalsSnapshot,
} from '@/anatomy/living'
import type {
  LivingBodySex,
  LivingFailureKind,
  LivingFeedEvent,
  LivingLayer,
  LivingLayerKeyName,
  LivingOrgan,
  LivingScenarioName,
  LivingVitals,
} from '@/types/living'

/**
 * Compile-time proofs that the page types still fit the library. If either
 * side changes shape these lines stop compiling, rather than the viewer
 * silently receiving an organ it cannot place.
 */
type AssertAssignable<T extends U, U> = T
export type LivingOrganFitsDto = AssertAssignable<
  Pick<LivingOrgan, 'slug' | 'name' | 'accentColor' | 'parts'> & { sex?: LivingBodySex },
  LivingOrganDto
>
export type LivingVitalsFitSnapshot = AssertAssignable<VitalsSnapshot, LivingVitals>
export type LivingScenarioFits = AssertAssignable<LivingScenarioName, ScenarioKey>
export type LivingLayerKeyFits = AssertAssignable<LivingLayerKeyName, LivingLayerKey>

/** What the composable needs from a viewer: the real one, or a test double. */
export type LivingViewerLike = Pick<
  LivingBodyViewer,
  | 'load'
  | 'play'
  | 'pause'
  | 'setSpeed'
  | 'setScenario'
  | 'emptyBladder'
  | 'setLayerVisible'
  | 'setXray'
  | 'setSex'
  | 'setLowPower'
  | 'selectOrgan'
  | 'hoverOrgan'
  | 'focusOrgan'
  | 'resetView'
  | 'projectOrgan'
  | 'relabel'
  | 'on'
  | 'dispose'
>

export interface UseLivingBodyOptions {
  /** The element the canvas is appended to. Must be positioned and sized. */
  readonly container: Readonly<Ref<HTMLElement | null>>
  readonly organs: readonly LivingOrgan[]
  readonly layers: readonly LivingLayer[]
  readonly manifestUrl: string
  /** Forces the reduced-motion branch. Omitted, the OS preference is read. */
  readonly reducedMotion?: boolean
  /** Start in low-power mode. Omitted, a coarse pointer or ≤ 4 cores starts low. */
  readonly lowPower?: boolean
  /** Start playing once the body is ready. Default true. */
  readonly autoplay?: boolean
  /** The canvas's accessible name, already localised (the library never localises). */
  readonly canvasLabel?: string
  /** Newest events kept for the feed. Default 60. */
  readonly feedSize?: number
  /** Test seams. */
  readonly createViewer?: (container: HTMLElement, options: LivingBodyOptions) => LivingViewerLike
  readonly fetchManifest?: (url: string) => Promise<Bp3dManifest>
  readonly on?: {
    /** Every physiology event, as it happens (after it is added to the feed). */
    readonly event?: (event: LivingFeedEvent) => void
    readonly selected?: (slug: string | null) => void
    readonly ready?: (summary: { loaded: number; failed: number }) => void
  }
}

const DEFAULT_FEED_SIZE = 60
const RHYTHM_CHANNELS: ReadonlySet<string> = new Set(['heartbeat', 'breath'])
/** Layers on at first paint: the skin shell, the skeleton, blood vessels and organs. */
const INITIAL_LAYERS: Readonly<Record<LivingLayerKeyName, boolean>> = {
  skin: true,
  skeleton: true,
  muscles: false,
  arteries: true,
  veins: true,
  nerves: false,
  lymphatic: false,
  organs: true,
}

export function useLivingBody(options: UseLivingBodyOptions) {
  // Deliberately not a ref. See the file header.
  let viewer: LivingViewerLike | null = null
  let subscriptions: Unsubscribe[] = []
  let disposed = false
  let headless: HeadlessBody | null = null
  let resumeOnShow = false
  let nextEventId = 1

  const reducedMotion = options.reducedMotion ?? prefersReducedMotion()
  let organsBySlug = new Map(options.organs.map((organ) => [organ.slug, organ]))

  const isAvailable = ref(true)
  const isLoading = ref(true)
  const isReady = ref(false)
  const progress = ref(0)
  const loadedCount = ref(0)
  const totalCount = ref(0)
  const failure = shallowRef<LivingFailureKind | null>(null)
  const failedLayers = shallowRef<readonly LivingLayerKeyName[]>([])

  const playing = ref(false)
  const speed = ref(1)
  const scenario = ref<LivingScenarioName>('rest')
  const vitals = shallowRef<LivingVitals | null>(null)
  const events = shallowRef<readonly LivingFeedEvent[]>([])
  const selectedSlug = ref<string | null>(null)
  const hoveredSlug = ref<string | null>(null)
  const xray = ref(false)
  const sex = ref<LivingBodySex>('male')
  const lowPower = ref(options.lowPower ?? prefersLowPower())
  const hiddenPause = ref(false)
  const layerVisibility = ref<Record<LivingLayerKeyName, boolean>>(
    Object.fromEntries(
      options.layers.map((layer) => [layer.key, INITIAL_LAYERS[layer.key]]),
    ) as Record<LivingLayerKeyName, boolean>,
  )

  // ---------------------------------------------------------------- events

  function pushEvent(event: LivingEvent): void {
    const entry: LivingFeedEvent = {
      id: nextEventId++,
      key: event.key,
      params: event.params,
      channel: event.category,
      organ: event.organ ?? null,
      target: event.target ?? null,
      time: event.time,
    }
    const size = options.feedSize ?? DEFAULT_FEED_SIZE
    // The rhythm (every beat group, every breath) replaces its own last line
    // rather than stacking up, so a meal or a hormone is not scrolled away by
    // a dozen heartbeats.
    const kept = RHYTHM_CHANNELS.has(entry.channel)
      ? events.value.filter((existing) => existing.key !== entry.key)
      : events.value
    events.value = [entry, ...kept].slice(0, size)
    if (event.key === 'living.event.scenarioChanged') {
      const next = event.params['scenario']
      if (typeof next === 'string') scenario.value = next as LivingScenarioName
    }
    options.on?.event?.(entry)
  }

  function subscribe(instance: LivingViewerLike): void {
    subscriptions.push(
      instance.on('vitals', (snapshot) => {
        vitals.value = snapshot
        scenario.value = snapshot.scenario
      }),
      instance.on('event', pushEvent),
      instance.on('playback', (state) => {
        playing.value = state.playing
        speed.value = state.speed
      }),
      instance.on('organ:selected', ({ slug }) => {
        selectedSlug.value = slug
        options.on?.selected?.(slug)
      }),
      instance.on('organ:hovered', ({ slug }) => {
        hoveredSlug.value = slug
      }),
      // The viewer switches a layer on by itself when a selection needs it
      // (the biceps while the muscles are hidden): the switches must follow.
      instance.on('layer:changed', ({ key, visible }) => {
        if (layerVisibility.value[key] === visible) return
        layerVisibility.value = { ...layerVisibility.value, [key]: visible }
      }),
      instance.on('load:progress', (payload) => {
        loadedCount.value = payload.loaded
        totalCount.value = payload.total
        progress.value = Math.min(1, Math.max(0, payload.fraction))
      }),
      instance.on('load:failed', (payload) => {
        if (payload.reason === 'webgl-unavailable') {
          failure.value = payload.reason
          isAvailable.value = false
          isLoading.value = false
          startHeadless()
          return
        }
        if (payload.key !== null && !failedLayers.value.includes(payload.key)) {
          failedLayers.value = [...failedLayers.value, payload.key]
          if (failure.value === null) failure.value = payload.reason
        }
      }),
      instance.on('ready', (summary) => {
        isLoading.value = false
        isReady.value = true
        progress.value = 1
        options.on?.ready?.(summary)
      }),
    )
  }

  // ---------------------------------------------------------------- loading

  async function loadBody(instance: LivingViewerLike): Promise<void> {
    let manifest: Bp3dManifest
    try {
      manifest = await (options.fetchManifest ?? fetchManifestJson)(options.manifestUrl)
    } catch {
      if (disposed) return
      failure.value = 'network'
      isLoading.value = false
      return
    }
    if (disposed || viewer !== instance) return

    const input = toLivingLoadInput(manifest, {
      organs: Object.fromEntries(
        manifest.organs.map((row) => {
          const organ = organsBySlug.get(row.slug)
          return [
            row.slug,
            organ === undefined
              ? { name: prettifySlug(row.slug) }
              : {
                  name: organ.name,
                  system: organ.system,
                  accentColor: organ.accentColor,
                  ...(organ.sex === null ? {} : { sex: organ.sex }),
                  ...(organ.parts.length === 0 ? {} : { parts: organ.parts }),
                },
          ]
        }),
      ),
      visibleLayers: layerVisibility.value,
    })
    // Only the layers the page lists (and so can toggle) are loaded.
    const known = new Set(options.layers.map((layer) => layer.key))
    await instance.load({ ...input, layers: input.layers.filter((layer) => known.has(layer.key)) })
  }

  function teardown(): void {
    if (disposed) return
    disposed = true
    for (const unsubscribe of subscriptions) unsubscribe()
    subscriptions = []
    viewer?.dispose()
    viewer = null
    headless?.stop()
    headless = null
    if (typeof document !== 'undefined') {
      document.removeEventListener('visibilitychange', onVisibilityChange)
    }
  }

  onMounted(() => {
    const container = options.container.value
    if (container === null) return

    const viewerOptions: LivingBodyOptions = {
      reducedMotion,
      lowPower: lowPower.value,
      autoplay: options.autoplay ?? true,
      sex: sex.value,
      ...(options.canvasLabel === undefined ? {} : { canvasLabel: options.canvasLabel }),
    }
    const instance = (options.createViewer ?? defaultViewer)(container, viewerOptions)
    viewer = instance
    subscribe(instance)
    document.addEventListener('visibilitychange', onVisibilityChange)
    void loadBody(instance)
  })

  onBeforeUnmount(teardown)
  onScopeDispose(teardown)

  // ------------------------------------------------------- hidden tab pause

  function onVisibilityChange(): void {
    if (document.hidden) {
      if (playing.value) {
        resumeOnShow = true
        hiddenPause.value = true
        pause()
      }
      return
    }
    if (resumeOnShow) {
      resumeOnShow = false
      hiddenPause.value = false
      play()
    }
  }

  // --------------------------------------------------------------- headless

  function startHeadless(): void {
    if (headless !== null || disposed) return
    headless = new HeadlessBody(scenario.value, {
      vitals: (snapshot) => {
        vitals.value = snapshot
      },
      event: pushEvent,
    })
    headless.setSpeed(speed.value)
    headless.play()
    playing.value = true
  }

  // --------------------------------------------------------------- commands

  function play(): void {
    if (headless !== null) {
      headless.play()
      playing.value = true
      return
    }
    viewer?.play()
  }

  function pause(): void {
    if (headless !== null) {
      headless.pause()
      playing.value = false
      return
    }
    viewer?.pause()
  }

  function setSpeed(next: number): void {
    const clamped = clampSpeed(next)
    speed.value = clamped
    headless?.setSpeed(clamped)
    viewer?.setSpeed(clamped)
  }

  function setScenario(next: LivingScenarioName): void {
    scenario.value = next
    if (headless !== null) headless.setScenario(next)
    else viewer?.setScenario(next)
  }

  function setLayerVisible(key: LivingLayerKeyName, visible: boolean): void {
    layerVisibility.value = { ...layerVisibility.value, [key]: visible }
    if (key === 'organs' && !visible) selectedSlug.value = null
    viewer?.setLayerVisible(key, visible)
  }

  function setXray(enabled: boolean): void {
    xray.value = enabled
    viewer?.setXray(enabled)
  }

  function setSex(next: LivingBodySex): void {
    sex.value = next
    viewer?.setSex(next)
  }

  function setLowPower(enabled: boolean): void {
    lowPower.value = enabled
    viewer?.setLowPower(enabled)
  }

  /**
   * The same organs in another language (the locale switched without a page
   * load): the hover chip and every later hover read the new names. No model
   * is reloaded.
   */
  function relabel(organs: readonly LivingOrgan[]): void {
    organsBySlug = new Map(organs.map((organ) => [organ.slug, organ]))
    viewer?.relabel(organs.map((organ) => ({ slug: organ.slug, name: organ.name })))
  }

  return {
    // state
    isAvailable,
    isLoading,
    isReady,
    progress,
    loadedCount,
    totalCount,
    failure,
    failedLayers,
    playing,
    speed,
    scenario,
    vitals,
    events,
    selectedSlug,
    hoveredSlug,
    xray,
    sex,
    lowPower,
    layerVisibility,
    hiddenPause,
    reducedMotion,

    // commands
    play,
    pause,
    togglePlay: (): void => (playing.value ? pause() : play()),
    setSpeed,
    setScenario,
    emptyBladder: (): void => {
      if (headless !== null) headless.emptyBladder()
      else viewer?.emptyBladder()
    },
    setLayerVisible,
    setXray,
    setSex,
    setLowPower,
    relabel,
    selectOrgan: (slug: string | null): void => {
      if (viewer === null || !isAvailable.value) {
        selectedSlug.value = slug
        options.on?.selected?.(slug)
        return
      }
      viewer.selectOrgan(slug)
    },
    hoverOrgan: (slug: string | null): void => viewer?.hoverOrgan(slug),
    focusOrgan: (slug: string, distanceScale = 1): Promise<void> =>
      viewer?.focusOrgan(slug, { distanceScale }) ?? Promise.resolve(),
    resetView: (): void => viewer?.resetView(),
    projectOrgan: (slug: string): LivingScreenPoint | null => viewer?.projectOrgan(slug) ?? null,
    clearEvents: (): void => {
      events.value = []
    },
  }
}

export type LivingBody = ReturnType<typeof useLivingBody>

// ------------------------------------------------------------------ helpers

function defaultViewer(container: HTMLElement, options: LivingBodyOptions): LivingViewerLike {
  return new LivingBodyViewer(container, options)
}

async function fetchManifestJson(url: string): Promise<Bp3dManifest> {
  const response = await fetch(url, {
    headers: { Accept: 'application/json' },
    credentials: 'same-origin',
  })
  if (!response.ok) throw new Error(`HTTP ${String(response.status)}`)
  return (await response.json()) as Bp3dManifest
}

/** `urinary-bladder` → `Urinary bladder`: a readable stand-in for an organ with no row. */
export function prettifySlug(slug: string): string {
  const words = slug.replace(/-/g, ' ')
  return words.charAt(0).toUpperCase() + words.slice(1)
}

function prefersReducedMotion(): boolean {
  return (
    typeof window !== 'undefined' &&
    typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches
  )
}

/** Phones and small machines start in low power; the toggle is always there. */
function prefersLowPower(): boolean {
  if (typeof window === 'undefined') return false
  const coarse =
    typeof window.matchMedia === 'function' && window.matchMedia('(pointer: coarse)').matches
  const cores = typeof navigator !== 'undefined' ? navigator.hardwareConcurrency : undefined
  return coarse || (typeof cores === 'number' && cores > 0 && cores <= 4)
}

/**
 * The physiology without a picture: the model on a timer, for devices with no
 * WebGL. Four steps a second is plenty for numbers and captions.
 */
class HeadlessBody {
  readonly #model: PhysiologyModel
  readonly #sink: {
    vitals: (snapshot: VitalsSnapshot) => void
    event: (event: LivingEvent) => void
  }
  #timer: ReturnType<typeof setInterval> | null = null
  #speed = 1

  constructor(
    scenario: ScenarioKey,
    sink: { vitals: (snapshot: VitalsSnapshot) => void; event: (event: LivingEvent) => void },
  ) {
    this.#model = new PhysiologyModel({ scenario })
    this.#sink = sink
    sink.vitals(this.#model.snapshot())
  }

  play(): void {
    if (this.#timer !== null) return
    this.#timer = setInterval(() => this.#tick(), VITALS_INTERVAL_S * 1000)
  }

  pause(): void {
    if (this.#timer !== null) clearInterval(this.#timer)
    this.#timer = null
  }

  stop(): void {
    this.pause()
  }

  setSpeed(speed: number): void {
    this.#speed = speed
  }

  setScenario(scenario: ScenarioKey): void {
    this.#model.setScenario(scenario)
    this.#flush()
  }

  emptyBladder(): void {
    this.#model.emptyBladder()
    this.#flush()
  }

  #tick(): void {
    this.#model.step(VITALS_INTERVAL_S * this.#speed)
    this.#flush()
  }

  #flush(): void {
    for (const event of this.#model.drainEvents()) this.#sink.event(event)
    this.#sink.vitals(this.#model.snapshot())
  }
}
