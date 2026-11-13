import { afterEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, ref } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import { useLivingBody, type LivingBody } from './useLivingBody'
import { FAKE_MANIFEST, fakeViewerFactory } from '@/Components/Living/testing/fakeLivingViewer'
import type { LivingLayer } from '@/types/living'

/**
 * useLivingBody beyond what the page test covers: the no-WebGL path keeps the
 * physiology alive on its own clock, and a manifest that cannot be fetched is
 * reported instead of hanging on "loading".
 */

const LAYERS: LivingLayer[] = [
  { key: 'skin', url: '/models/bp3d/body/skin.glb', bytes: 1, triangles: 1 },
  { key: 'organs', url: '/models/bp3d/body/organs.glb', bytes: 1, triangles: 1 },
]

function harness(fetchManifest: (url: string) => Promise<typeof FAKE_MANIFEST>) {
  const factory = fakeViewerFactory()
  let body: LivingBody | null = null
  const wrapper = mount(
    defineComponent({
      setup() {
        const container = ref<HTMLElement | null>(null)
        body = useLivingBody({
          container,
          organs: [],
          layers: LAYERS,
          manifestUrl: '/manifest.json',
          lowPower: false,
          reducedMotion: true,
          createViewer: factory.create,
          fetchManifest,
        })
        return () => h('div', { ref: container })
      },
    }),
  )
  return { wrapper, factory, body: body! }
}

afterEach(() => {
  vi.useRealTimers()
})

describe('useLivingBody', () => {
  it('runs the physiology headless when WebGL is unavailable, and still answers the scenario', async () => {
    vi.useFakeTimers()
    const { wrapper, factory, body } = harness(async () => FAKE_MANIFEST)
    await flushPromises()

    factory.last!.emit('load:failed', {
      reason: 'webgl-unavailable',
      detail: 'no webgl',
      key: null,
      slug: null,
    })
    expect(body.isAvailable.value).toBe(false)
    expect(body.failure.value).toBe('webgl-unavailable')
    expect(body.playing.value).toBe(true)
    expect(body.vitals.value?.heartRate).toBe(70)

    body.setScenario('run')
    // Newest first: the scenario change, then the sympathetic signal it triggers.
    expect(body.events.value.map((event) => event.key)).toEqual([
      'living.event.nerve.sympathetic',
      'living.event.scenarioChanged',
    ])
    body.setSpeed(8)
    vi.advanceTimersByTime(60_000)
    expect(body.vitals.value!.heartRate).toBeGreaterThan(120)
    // The fake viewer was not asked to change: the headless model owns the body now.
    expect(factory.last!.calls).not.toContain('setScenario:run')

    body.pause()
    const frozen = body.vitals.value!.time
    vi.advanceTimersByTime(5_000)
    expect(body.vitals.value!.time).toBe(frozen)

    wrapper.unmount()
    expect(factory.last!.disposed).toBe(true)
  })

  it('reports a manifest that cannot be fetched instead of loading forever', async () => {
    const { body, factory } = harness(async () => {
      throw new Error('HTTP 404')
    })
    await flushPromises()
    expect(body.isLoading.value).toBe(false)
    expect(body.failure.value).toBe('network')
    expect(factory.last!.calls).not.toContain('load')
  })

  it('lets each heartbeat and breath line replace its last one, so rarer events stay in view', async () => {
    const { body, factory } = harness(async () => FAKE_MANIFEST)
    await flushPromises()
    const beat = (time: number) =>
      factory.last!.emit('event', {
        key: 'living.event.heartbeat.diastole',
        params: { organ: 'heart', bpm: 70 },
        category: 'heartbeat',
        time,
        organ: 'heart',
      })
    beat(1)
    factory.last!.emit('event', {
      key: 'living.event.insulinReleased',
      params: { organ: 'pancreas', target: 'liver', glucose: 140 },
      category: 'hormone',
      time: 2,
      organ: 'pancreas',
      target: 'liver',
    })
    beat(3)
    beat(4)
    expect(body.events.value.map((event) => [event.key, event.time])).toEqual([
      ['living.event.heartbeat.diastole', 4],
      ['living.event.insulinReleased', 2],
    ])
  })

  it('keeps the view state it applied, for the controls to show', async () => {
    const { body, factory } = harness(async () => FAKE_MANIFEST)
    await flushPromises()
    body.setLayerVisible('skin', false)
    body.setSex('female')
    body.setXray(true)
    expect(body.layerVisibility.value).toEqual({ skin: false, organs: true })
    expect(body.sex.value).toBe('female')
    expect(body.xray.value).toBe(true)
    expect(factory.last!.calls).toEqual(
      expect.arrayContaining(['setLayerVisible:skin:false', 'setSex:female', 'setXray:true']),
    )
  })

  it('follows a layer the viewer switched on itself, and relabels without reloading', async () => {
    const { body, factory } = harness(async () => FAKE_MANIFEST)
    await flushPromises()
    factory.last!.emit('layer:changed', { key: 'skin', visible: false })
    expect(body.layerVisibility.value).toEqual({ skin: false, organs: true })

    body.relabel([
      {
        slug: 'heart',
        name: 'হৃৎপিণ্ড',
        system: { slug: 'cardiovascular', name: 'রক্তসংবহনতন্ত্র', color: '#d1584f' },
        accentColor: '#E5484D',
        sex: null,
        parts: [],
        tagline: null,
        published: true,
        hasStory: false,
        narration: null,
        exploreUrl: null,
      },
    ])
    expect(factory.last!.calls).toContain('relabel:heart=হৃৎপিণ্ড')
    expect(factory.last!.calls.filter((call) => call === 'load')).toHaveLength(1)
  })

  it('hands the viewer the layer parts of organs another layer draws', async () => {
    const factory = fakeViewerFactory()
    mount(
      defineComponent({
        setup() {
          const container = ref<HTMLElement | null>(null)
          useLivingBody({
            container,
            organs: [
              {
                slug: 'spleen',
                name: 'Spleen',
                system: { slug: 'lymphatic', name: 'Lymphatic', color: '#5fae6a' },
                accentColor: '#7a3b5e',
                sex: null,
                parts: [{ layer: 'skeleton', node: 'skeleton__spleen-home' }],
                tagline: null,
                published: false,
                hasStory: false,
                narration: null,
                exploreUrl: null,
              },
            ],
            layers: LAYERS,
            manifestUrl: '/manifest.json',
            lowPower: false,
            reducedMotion: true,
            createViewer: factory.create,
            fetchManifest: async () => FAKE_MANIFEST,
          })
          return () => h('div', { ref: container })
        },
      }),
    )
    await flushPromises()
    const spleen = factory.last!.loaded!.organs.find((organ) => organ.slug === 'spleen')
    expect(spleen?.parts).toEqual([{ layer: 'skeleton', node: 'skeleton__spleen-home' }])
    const heart = factory.last!.loaded!.organs.find((organ) => organ.slug === 'heart')
    expect(heart?.parts).toBeUndefined()
  })
})
