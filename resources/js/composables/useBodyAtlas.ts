/**
 * The single bridge between Vue and the Body Atlas (handover 18 C6; the
 * BodyParts3D body from handover 19, lane B-ATLAS-V2).
 *
 * `resources/js/anatomy/atlas/` is framework-free and never fetches; this file
 * is the only place in `resources/js` that imports it (invariant 3), exactly as
 * `useAnatomyViewer.ts` is for the organ viewer. It follows the same two rules:
 *
 * - **The atlas instance is never reactive.** It lives in a closure variable;
 *   only plain, serialisable state is exposed as refs.
 * - **Disposal on every unmount path.** `onBeforeUnmount` and `onScopeDispose`
 *   share one idempotent teardown, so the WebGL context, every decoded layer,
 *   and every listener are freed however the page goes away.
 *
 * The composable also keeps the view settings (layers, X-ray, body opacity,
 * sex, hidden organs and systems, isolated system) as page state, so the
 * controls can show what is applied. Layer state comes back from the library
 * as events, because showing an organ can switch its layer on.
 */

import { onBeforeUnmount, onMounted, onScopeDispose, ref, shallowRef, watch, type Ref } from 'vue'
import { BodyAtlasViewer, DEFAULT_BODY_OPACITY } from '@/anatomy/atlas'
import type { AtlasBodyDto, AtlasLayerDto, AtlasOrganDto, Unsubscribe } from '@/anatomy/atlas'
import {
  ATLAS_LAYER_ORDER,
  type AtlasFailure,
  type AtlasLayer,
  type AtlasLayerKey,
  type AtlasLayerStatus,
  type AtlasOrgan,
  type AtlasSex,
} from '@/types/atlas'

/**
 * Compile-time proof that the page types are still the library's DTOs. If
 * either side changes shape, these lines stop compiling rather than the atlas
 * silently receiving an object it cannot draw.
 */
type AssertOrgan<T extends AtlasOrganDto> = T
type AssertLayer<T extends AtlasLayerDto> = T
export type AtlasOrganForViewer = AssertOrgan<AtlasOrgan>
export type AtlasLayerForViewer = AssertLayer<AtlasLayer>

export interface UseBodyAtlasOptions {
  /** The element the canvas is appended to. Must be positioned and sized. */
  readonly container: Readonly<Ref<HTMLElement | null>>
  /** Loaded on mount, and again whenever either array changes identity. */
  readonly organs: Readonly<Ref<readonly AtlasOrgan[]>>
  readonly layers: Readonly<Ref<readonly AtlasLayer[]>>
  /** Accessible name of the canvas, already translated. */
  readonly canvasLabel?: string
  /** Forces the reduced-motion branch. Omitted, the OS preference is read. */
  readonly reducedMotion?: boolean
  readonly lowPower?: boolean
  readonly on?: {
    /** Selection changed, from the canvas or a command. */
    readonly selected?: (slug: string | null) => void
    /** The initial load settled. `failed` counts layers and models that did not load. */
    readonly ready?: (summary: { loaded: number; failed: number }) => void
  }
}

type LayerFlags<T> = Record<AtlasLayerKey, T>

function layerRecord<T>(value: T): LayerFlags<T> {
  return Object.fromEntries(ATLAS_LAYER_ORDER.map((key) => [key, value])) as LayerFlags<T>
}

export function useBodyAtlas(options: UseBodyAtlasOptions) {
  // Deliberately not a ref. See the file header.
  let atlas: BodyAtlasViewer | null = null
  let subscriptions: Unsubscribe[] = []
  let disposed = false
  let requested: {
    organs: readonly AtlasOrgan[]
    layers: readonly AtlasLayer[]
    signature: string
  } | null = null

  const reducedMotion = prefersReducedMotion(options.reducedMotion)

  const isReady = ref(false)
  /** False once the atlas reports it cannot draw at all (no WebGL). */
  const isAvailable = ref(true)
  const isLoading = ref(false)
  /** 0..1 over the initial load, byte progress folded in. */
  const progress = ref(0)
  const loadedCount = ref(0)
  const totalCount = ref(0)
  const failure = shallowRef<AtlasFailure | null>(null)
  /** Layers whose download failed; the rest of the body still draws. */
  const failedLayers = shallowRef<readonly AtlasLayerKey[]>([])
  /** Organs placed from their own model whose model failed. */
  const failedSlugs = shallowRef<readonly string[]>([])
  const layerVisible = ref<LayerFlags<boolean>>(layerRecord(false))
  const layerStatus = ref<LayerFlags<AtlasLayerStatus>>(layerRecord<AtlasLayerStatus>('idle'))
  const selectedSlug = ref<string | null>(null)
  const hoveredSlug = ref<string | null>(null)
  const hiddenSlugs = shallowRef<readonly string[]>([])
  const hiddenSystems = shallowRef<readonly string[]>([])
  const isolatedSystem = ref<string | null>(null)
  const sex = ref<AtlasSex>('male')
  const xray = ref(false)
  const bodyOpacity = ref(DEFAULT_BODY_OPACITY)
  const autoRotate = ref(false)

  function subscribe(instance: BodyAtlasViewer): void {
    subscriptions.push(
      instance.on('organ:selected', ({ slug }) => {
        selectedSlug.value = slug
        options.on?.selected?.(slug)
      }),
      instance.on('organ:hovered', ({ slug }) => {
        hoveredSlug.value = slug
      }),
      instance.on('load:progress', (payload) => {
        loadedCount.value = payload.loaded
        totalCount.value = payload.total
        progress.value = Math.min(1, Math.max(0, payload.fraction))
      }),
      instance.on('layer:changed', ({ key, visible, status }) => {
        layerVisible.value = { ...layerVisible.value, [key]: visible }
        layerStatus.value = { ...layerStatus.value, [key]: status }
      }),
      instance.on('load:failed', (payload) => {
        if (payload.layer === null && payload.slug === null) {
          isAvailable.value = payload.reason !== 'webgl-unavailable' && isAvailable.value
          isLoading.value = false
          failure.value = { reason: payload.reason, detail: payload.detail }
          return
        }
        if (payload.layer !== null && !failedLayers.value.includes(payload.layer)) {
          failedLayers.value = [...failedLayers.value, payload.layer]
        }
        if (payload.slug !== null && !failedSlugs.value.includes(payload.slug)) {
          failedSlugs.value = [...failedSlugs.value, payload.slug]
        }
      }),
      instance.on('ready', (summary) => {
        isLoading.value = false
        progress.value = 1
        options.on?.ready?.(summary)
      }),
    )
  }

  function loadBody(organs: readonly AtlasOrgan[], layers: readonly AtlasLayer[]): Promise<void> {
    if (atlas === null || !isAvailable.value) return Promise.resolve()
    if (requested !== null && requested.organs === organs && requested.layers === layers) {
      return Promise.resolve()
    }

    // A language switch re-renders the page with new arrays that describe the
    // same body: relabel it rather than download and decode it again.
    const signature = bodySignature(organs, layers)
    const previous = requested
    requested = { organs, layers, signature }
    if (previous !== null && previous.signature === signature) {
      atlas.relabel(organs)
      return Promise.resolve()
    }

    const initial = layers.filter((layer) => layer.visible).length
    const models = organs.filter((organ) => organ.source.kind === 'model').length
    const total = initial + models

    isLoading.value = total > 0
    progress.value = total > 0 ? 0 : 1
    loadedCount.value = 0
    totalCount.value = total
    failedLayers.value = []
    failedSlugs.value = []
    const visible = layerRecord(false)
    for (const layer of layers) visible[layer.key] = layer.visible
    layerVisible.value = visible
    layerStatus.value = layerRecord<AtlasLayerStatus>('idle')
    // The library resets selection, hover, isolation and hidden organs on a
    // new body; mirror it. Sex, X-ray and opacity are view settings and stay.
    selectedSlug.value = null
    hoveredSlug.value = null
    hiddenSlugs.value = []
    hiddenSystems.value = []
    isolatedSystem.value = null

    const body: AtlasBodyDto = { organs, layers }
    return atlas.loadBody(body)
  }

  function teardown(): void {
    if (disposed) return
    disposed = true
    for (const unsubscribe of subscriptions) unsubscribe()
    subscriptions = []
    atlas?.dispose()
    atlas = null
    isReady.value = false
  }

  onMounted(() => {
    const container = options.container.value
    if (container === null) return

    atlas = new BodyAtlasViewer(container, {
      reducedMotion,
      lowPower: options.lowPower ?? false,
      ...(options.canvasLabel === undefined ? {} : { canvasLabel: options.canvasLabel }),
    })
    subscribe(atlas)
    isReady.value = true
    void loadBody(options.organs.value, options.layers.value)
  })

  watch([options.organs, options.layers], ([organs, layers]) => {
    void loadBody(organs, layers)
  })

  onBeforeUnmount(teardown)
  onScopeDispose(teardown)

  function setOrganVisible(slug: string, visible: boolean): void {
    atlas?.setOrganVisible(slug, visible)
    const hidden = hiddenSlugs.value.filter((candidate) => candidate !== slug)
    hiddenSlugs.value = visible ? hidden : [...hidden, slug]
  }

  function setSystemVisible(systemSlug: string, visible: boolean): void {
    atlas?.setSystemVisible(systemSlug, visible)
    const hidden = hiddenSystems.value.filter((candidate) => candidate !== systemSlug)
    hiddenSystems.value = visible ? hidden : [...hidden, systemSlug]
  }

  return {
    // state
    isReady,
    isAvailable,
    isLoading,
    progress,
    loadedCount,
    totalCount,
    failure,
    failedLayers,
    failedSlugs,
    layerVisible,
    layerStatus,
    selectedSlug,
    hoveredSlug,
    hiddenSlugs,
    hiddenSystems,
    isolatedSystem,
    sex,
    xray,
    bodyOpacity,
    autoRotate,
    /** Whether auto-rotate can do anything here; the library refuses it under reduced motion. */
    canAutoRotate: !reducedMotion,
    reducedMotion,

    // commands — thin pass-throughs; the atlas owns every 3D state
    loadBody,
    selectOrgan: (slug: string | null): void => atlas?.selectOrgan(slug),
    hoverOrgan: (slug: string | null): void => atlas?.hoverOrgan(slug),
    setOrganVisible,
    setSystemVisible,
    isolateSystem: (systemSlug: string | null): void => {
      atlas?.isolateSystem(systemSlug)
      isolatedSystem.value = systemSlug
    },
    setLayerVisible: (key: AtlasLayerKey, visible: boolean): Promise<boolean> => {
      // Mirror at once so the toggle answers the tap; the library's
      // `layer:changed` confirms it (and reports the download).
      layerVisible.value = { ...layerVisible.value, [key]: visible }
      return atlas?.setLayerVisible(key, visible) ?? Promise.resolve(false)
    },
    setSex: (next: AtlasSex): void => {
      atlas?.setSex(next)
      sex.value = next
    },
    setBodyOpacity: (opacity: number): void => {
      const clamped = Number.isFinite(opacity) ? Math.min(1, Math.max(0, opacity)) : 1
      atlas?.setBodyOpacity(clamped)
      bodyOpacity.value = clamped
    },
    setXray: (enabled: boolean): void => {
      atlas?.setXray(enabled)
      xray.value = enabled
    },
    setAutoRotate: (enabled: boolean): void => {
      atlas?.setAutoRotate(enabled)
      autoRotate.value = enabled && !reducedMotion
    },
    focusOrgan: (slug: string): Promise<void> => atlas?.focusOrgan(slug) ?? Promise.resolve(),
    resetView: (): void => atlas?.resetView(),
  }
}

/** What the atlas actually draws: layer files and each organ's parts or model. */
function bodySignature(organs: readonly AtlasOrgan[], layers: readonly AtlasLayer[]): string {
  return JSON.stringify([
    layers.map((layer) => [layer.key, layer.url, layer.visible]),
    organs.map((organ) => [organ.slug, organ.sex, organ.source]),
  ])
}

function prefersReducedMotion(forced: boolean | undefined): boolean {
  if (forced !== undefined) return forced
  if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') return false
  return window.matchMedia('(prefers-reduced-motion: reduce)').matches
}
