import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick, ref, type Ref } from 'vue'
import { mount } from '@vue/test-utils'
import { useBodyAtlas } from './useBodyAtlas'
import {
  fakeAtlasConfig,
  fakeAtlases,
  lastFakeAtlas,
  resetFakeAtlases,
} from '@/Components/Atlas/testing/fakeBodyAtlas'
import { ATLAS_LAYERS, ATLAS_ORGANS } from '@/Components/Atlas/testing/atlasFixtures'
import type { AtlasLayer, AtlasOrgan } from '@/types/atlas'

vi.mock('@/anatomy/atlas', async () => {
  const { createFakeAtlasModule } = await import('@/Components/Atlas/testing/fakeBodyAtlas')
  return createFakeAtlasModule()
})

type Atlas = ReturnType<typeof useBodyAtlas>

const SLUGS = ATLAS_ORGANS.map((organ) => organ.slug).join(',')

function mountAtlas(
  organs: Ref<readonly AtlasOrgan[]> = ref(ATLAS_ORGANS),
  extra: {
    reducedMotion?: boolean
    selected?: (slug: string | null) => void
    layers?: Ref<readonly AtlasLayer[]>
  } = {},
) {
  let api: Atlas | null = null
  const Host = defineComponent({
    setup() {
      const container = ref<HTMLElement | null>(null)
      api = useBodyAtlas({
        container,
        organs,
        layers: extra.layers ?? ref(ATLAS_LAYERS),
        canvasLabel: 'The body',
        reducedMotion: extra.reducedMotion ?? false,
        on: { selected: extra.selected },
      })
      return () => h('div', { ref: container, style: 'position: relative' })
    },
  })
  const wrapper = mount(Host)
  return { wrapper, atlas: api as unknown as Atlas }
}

beforeEach(() => resetFakeAtlases())
afterEach(() => resetFakeAtlases())

describe('useBodyAtlas', () => {
  it('builds one atlas on the container, loads the body, and disposes on unmount', () => {
    const { wrapper, atlas } = mountAtlas()

    expect(fakeAtlases).toHaveLength(1)
    const fake = lastFakeAtlas()
    expect(fake.container).toBe(wrapper.element)
    expect(fake.options.canvasLabel).toBe('The body')
    expect(fake.calls[0]).toBe(`loadBody:${SLUGS}`)
    expect(atlas.isLoading.value).toBe(true)
    // skin, skeleton and organs are shown on load; nerves waits for its first show.
    expect(atlas.totalCount.value).toBe(3)
    expect(atlas.layerVisible.value.nerves).toBe(false)
    expect(atlas.layerVisible.value.skeleton).toBe(true)

    wrapper.unmount()
    expect(fake.disposeCount).toBe(1)
  })

  it('tracks progress, layer failures and readiness', () => {
    const { atlas } = mountAtlas()
    const fake = lastFakeAtlas()

    fake.emit('load:progress', { loaded: 1, total: 3, fraction: 0.55 })
    expect(atlas.progress.value).toBe(0.55)
    expect(atlas.loadedCount.value).toBe(1)

    fake.finishLoading(['skeleton'])
    expect(atlas.failedLayers.value).toEqual(['skeleton'])
    expect(atlas.isLoading.value).toBe(false)
    expect(atlas.isAvailable.value).toBe(true)
    expect(atlas.progress.value).toBe(1)
  })

  it('records a model-placed organ that failed separately from layers', () => {
    const { atlas } = mountAtlas()
    lastFakeAtlas().emit('load:failed', {
      reason: 'network',
      detail: 'x',
      layer: null,
      slug: 'heart',
    })
    expect(atlas.failedSlugs.value).toEqual(['heart'])
    expect(atlas.failedLayers.value).toEqual([])
    expect(atlas.isAvailable.value).toBe(true)
  })

  it('reports an atlas that cannot draw at all', async () => {
    fakeAtlasConfig.webglAvailable = false
    const { atlas } = mountAtlas()
    await Promise.resolve()

    expect(atlas.isAvailable.value).toBe(false)
    expect(atlas.isLoading.value).toBe(false)
    expect(atlas.failure.value?.reason).toBe('webgl-unavailable')
  })

  it('mirrors selection and hover from the atlas and calls back', () => {
    const selected = vi.fn()
    const { atlas } = mountAtlas(undefined, { selected })

    atlas.selectOrgan('lungs')
    expect(atlas.selectedSlug.value).toBe('lungs')
    expect(selected).toHaveBeenCalledWith('lungs')

    lastFakeAtlas().emit('organ:hovered', { slug: 'heart', name: 'Heart' })
    expect(atlas.hoveredSlug.value).toBe('heart')
  })

  it('keeps hidden organs and hidden systems', () => {
    const { atlas } = mountAtlas()
    const fake = lastFakeAtlas()

    atlas.setOrganVisible('heart', false)
    expect(atlas.hiddenSlugs.value).toEqual(['heart'])
    atlas.setOrganVisible('heart', true)
    expect(atlas.hiddenSlugs.value).toEqual([])

    atlas.setSystemVisible('digestive', false)
    expect(fake.calls).toContain('setSystemVisible:digestive:false')
    expect(atlas.hiddenSystems.value).toEqual(['digestive'])
    atlas.setSystemVisible('digestive', true)
    expect(atlas.hiddenSystems.value).toEqual([])
  })

  it('switches layers and follows the library when it shows one itself', () => {
    const { atlas } = mountAtlas()
    const fake = lastFakeAtlas()

    void atlas.setLayerVisible('nerves', true)
    expect(fake.calls).toContain('setLayerVisible:nerves:true')
    expect(atlas.layerVisible.value.nerves).toBe(true)
    expect(atlas.layerStatus.value.nerves).toBe('loading')

    // Selecting a skeleton organ shows the skeleton: the library says so.
    fake.emit('layer:changed', { key: 'skeleton', visible: false, status: 'loaded' })
    expect(atlas.layerVisible.value.skeleton).toBe(false)
    expect(atlas.layerStatus.value.skeleton).toBe('loaded')
  })

  it('passes view settings through and remembers what is applied', () => {
    const { atlas } = mountAtlas()
    const fake = lastFakeAtlas()

    expect(atlas.bodyOpacity.value).toBe(0.3)
    atlas.isolateSystem('digestive')
    atlas.setXray(true)
    atlas.setBodyOpacity(1.7)
    atlas.setAutoRotate(true)
    atlas.setSex('female')
    atlas.resetView()

    expect(fake.calls).toEqual(
      expect.arrayContaining([
        'isolateSystem:digestive',
        'setXray:true',
        'setBodyOpacity:1',
        'setAutoRotate:true',
        'setSex:female',
        'resetView',
      ]),
    )
    expect(atlas.isolatedSystem.value).toBe('digestive')
    expect(atlas.xray.value).toBe(true)
    expect(atlas.bodyOpacity.value).toBe(1)
    expect(atlas.autoRotate.value).toBe(true)
    expect(atlas.sex.value).toBe('female')
  })

  it('never claims auto-rotate under reduced motion', () => {
    const { atlas } = mountAtlas(undefined, { reducedMotion: true })

    expect(lastFakeAtlas().options.reducedMotion).toBe(true)
    expect(atlas.canAutoRotate).toBe(false)
    atlas.setAutoRotate(true)
    expect(atlas.autoRotate.value).toBe(false)
  })

  it('reloads a different body and resets content state', async () => {
    const organs = ref<readonly AtlasOrgan[]>(ATLAS_ORGANS)
    const { atlas } = mountAtlas(organs)
    const fake = lastFakeAtlas()
    atlas.setOrganVisible('heart', false)
    atlas.isolateSystem('digestive')

    organs.value = ATLAS_ORGANS.slice(0, 2)
    await nextTick()

    expect(fake.calls.at(-1)).toBe('loadBody:heart,lungs')
    expect(atlas.hiddenSlugs.value).toEqual([])
    expect(atlas.isolatedSystem.value).toBeNull()
    expect(fakeAtlases).toHaveLength(1)
  })

  it('relabels, without reloading, when only the copy changed (a language switch)', async () => {
    const organs = ref<readonly AtlasOrgan[]>(ATLAS_ORGANS)
    const { atlas } = mountAtlas(organs)
    const fake = lastFakeAtlas()
    atlas.setOrganVisible('heart', false)

    organs.value = ATLAS_ORGANS.map((organ) => ({ ...organ, name: `${organ.name} (bn)` }))
    await nextTick()

    expect(fake.calls.at(-1)).toBe(`relabel:${SLUGS}`)
    expect(fake.calls.filter((call) => call.startsWith('loadBody'))).toHaveLength(1)
    expect(atlas.hiddenSlugs.value).toEqual(['heart'])
  })
})
