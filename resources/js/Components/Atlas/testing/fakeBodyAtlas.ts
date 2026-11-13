/**
 * A stand-in for `BodyAtlasViewer`, for tests of the code around it — the
 * bridge composable and the Atlas page. Mirrors `resources/js/testing/fakeAnatomyViewer.ts`.
 *
 * The library has its own suite under `resources/js/anatomy/atlas/`. Above the
 * bridge the question is wiring: built once, told the right things, disposed.
 * Behaviours copied from the real atlas because tests depend on them:
 *
 * - `selectOrgan` emits `organ:selected` only when the selection changes, and an
 *   unknown or hidden slug becomes null.
 * - `setOrganVisible(slug, false)` on the selected organ clears the selection.
 * - With `webglAvailable` false the constructor schedules
 *   `load:failed {reason:'webgl-unavailable', slug:null}` in a microtask.
 * - `loadBody` never resolves on its own; the test drives progress with `emit`
 *   or `finishLoading`, which is what makes the loading overlay observable.
 */

type Handler = (payload: unknown) => void

export interface FakeBodyAtlas {
  readonly container: HTMLElement
  readonly options: { reducedMotion?: boolean; lowPower?: boolean; canvasLabel?: string }
  readonly calls: string[]
  loadedSlugs: string[]
  selected: string | null
  hidden: Set<string>
  disposeCount: number
  emit(event: string, payload: unknown): void
  /** As the real atlas: emits `organ:selected` only on change. */
  selectOrgan(slug: string | null): void
  sex: 'male' | 'female'
  /** Emits full progress and `ready`, optionally failing some layers first. */
  finishLoading(failedLayers?: readonly string[]): void
}

export const fakeAtlases: FakeBodyAtlas[] = []

/** Set before mounting to simulate a device without WebGL. */
export const fakeAtlasConfig = { webglAvailable: true }

export function resetFakeAtlases(): void {
  fakeAtlases.length = 0
  fakeAtlasConfig.webglAvailable = true
}

export function lastFakeAtlas(): FakeBodyAtlas {
  const atlas = fakeAtlases.at(-1)
  if (atlas === undefined) throw new Error('No atlas was constructed.')
  return atlas
}

/** The module body for `vi.mock('@/anatomy/atlas', …)`. */
export function createFakeAtlasModule(): {
  BodyAtlasViewer: unknown
  DEFAULT_BODY_OPACITY: number
} {
  class FakeAtlas implements FakeBodyAtlas {
    readonly handlers = new Map<string, Set<Handler>>()
    readonly calls: string[] = []
    loadedSlugs: string[] = []
    selected: string | null = null
    hidden = new Set<string>()
    sex: 'male' | 'female' = 'male'
    organSexes = new Map<string, string | null>()
    layerVisible = new Map<string, boolean>()
    disposeCount = 0

    constructor(
      readonly container: HTMLElement,
      readonly options: { reducedMotion?: boolean; lowPower?: boolean; canvasLabel?: string } = {},
    ) {
      fakeAtlases.push(this)
      if (!fakeAtlasConfig.webglAvailable) {
        queueMicrotask(() =>
          this.emit('load:failed', {
            reason: 'webgl-unavailable',
            detail: 'No WebGL in this test.',
            layer: null,
            slug: null,
          }),
        )
      }
    }

    on(event: string, handler: Handler): () => void {
      const set = this.handlers.get(event) ?? new Set<Handler>()
      set.add(handler)
      this.handlers.set(event, set)
      return () => set.delete(handler)
    }

    emit(event: string, payload: unknown): void {
      for (const handler of [...(this.handlers.get(event) ?? [])]) handler(payload)
    }

    finishLoading(failedLayers: readonly string[] = []): void {
      for (const layer of failedLayers) {
        this.emit('load:failed', {
          reason: 'model-not-found',
          detail: 'missing',
          layer,
          slug: null,
        })
      }
      const total = [...this.layerVisible.values()].filter(Boolean).length
      this.emit('load:progress', { loaded: total, total, fraction: 1 })
      this.emit('ready', { loaded: total - failedLayers.length, failed: failedLayers.length })
    }

    loadBody(body: {
      organs: readonly { slug: string; sex: string | null }[]
      layers: readonly { key: string; visible: boolean }[]
    }): Promise<void> {
      this.calls.push(`loadBody:${body.organs.map((organ) => organ.slug).join(',')}`)
      this.loadedSlugs = body.organs.map((organ) => organ.slug)
      this.organSexes = new Map(body.organs.map((organ) => [organ.slug, organ.sex]))
      this.layerVisible = new Map(body.layers.map((layer) => [layer.key, layer.visible]))
      this.selected = null
      this.hidden.clear()
      return new Promise<void>(() => undefined)
    }

    relabel(organs: readonly { slug: string }[]): void {
      this.calls.push(`relabel:${organs.map((organ) => organ.slug).join(',')}`)
    }

    setLayerVisible(key: string, visible: boolean): Promise<boolean> {
      this.calls.push(`setLayerVisible:${key}:${visible}`)
      this.layerVisible.set(key, visible)
      this.emit('layer:changed', { key, visible, status: visible ? 'loading' : 'idle' })
      return Promise.resolve(true)
    }

    setSex(sex: 'male' | 'female'): void {
      this.calls.push(`setSex:${sex}`)
      this.sex = sex
      const selectedSex = this.selected === null ? null : this.organSexes.get(this.selected)
      if (selectedSex !== null && selectedSex !== undefined && selectedSex !== sex) {
        this.selected = null
        this.emit('organ:selected', { slug: null })
      }
    }

    setSystemVisible(system: string, visible: boolean): void {
      this.calls.push(`setSystemVisible:${system}:${visible}`)
    }

    selectOrgan(slug: string | null): void {
      this.calls.push(`selectOrgan:${slug}`)
      const sex = slug === null ? null : (this.organSexes.get(slug) ?? null)
      const next =
        slug !== null &&
        this.loadedSlugs.includes(slug) &&
        !this.hidden.has(slug) &&
        (sex === null || sex === this.sex)
          ? slug
          : null
      if (next === this.selected) return
      this.selected = next
      this.emit('organ:selected', { slug: next })
    }

    hoverOrgan(slug: string | null): void {
      this.calls.push(`hoverOrgan:${slug}`)
    }

    setOrganVisible(slug: string, visible: boolean): void {
      this.calls.push(`setOrganVisible:${slug}:${visible}`)
      if (visible) this.hidden.delete(slug)
      else this.hidden.add(slug)
      if (!visible && this.selected === slug) {
        this.selected = null
        this.emit('organ:selected', { slug: null })
      }
    }

    isolateSystem(system: string | null): void {
      this.calls.push(`isolateSystem:${system}`)
    }

    setBodyOpacity(opacity: number): void {
      this.calls.push(`setBodyOpacity:${opacity}`)
    }

    setXray(enabled: boolean): void {
      this.calls.push(`setXray:${enabled}`)
    }

    focusOrgan(slug: string): Promise<void> {
      this.calls.push(`focusOrgan:${slug}`)
      return Promise.resolve()
    }

    resetView(): void {
      this.calls.push('resetView')
    }

    setAutoRotate(enabled: boolean): void {
      this.calls.push(`setAutoRotate:${enabled}`)
    }

    dispose(): void {
      this.disposeCount += 1
      this.calls.push('dispose')
    }
  }

  return { BodyAtlasViewer: FakeAtlas, DEFAULT_BODY_OPACITY: 0.3 }
}
