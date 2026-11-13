import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import LivingBody from './LivingBody.vue'
import {
  FAKE_MANIFEST,
  FakeLivingViewer,
  restingVitals,
} from '@/Components/Living/testing/fakeLivingViewer'
import type { LivingLayer, LivingOrgan } from '@/types/living'

/**
 * The Living Body page against a fake viewer: every control reaches the
 * viewer through the composable, viewer events come back as translated text,
 * numbers and arcs, and the page tears the viewer down when it goes.
 */

const viewers = vi.hoisted(() => ({ list: [] as unknown[] }))
const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@/anatomy/living', async (importOriginal) => {
  const original = await importOriginal<typeof import('@/anatomy/living')>()
  const { FakeLivingViewer: Fake } = await import('@/Components/Living/testing/fakeLivingViewer')
  class RecordedFake extends Fake {
    constructor(...args: ConstructorParameters<typeof Fake>) {
      super(...args)
      viewers.list.push(this)
    }
  }
  return { ...original, LivingBodyViewer: RecordedFake }
})

vi.mock('@inertiajs/vue3', () => ({
  Head: defineComponent({ render: () => null }),
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href }, this.$slots.default?.() as never)
    },
  }),
  usePage: () => page,
}))

const ORGANS: LivingOrgan[] = [
  {
    slug: 'heart',
    name: 'Heart',
    system: { slug: 'cardiovascular', name: 'Cardiovascular system', color: '#d1584f' },
    accentColor: '#E5484D',
    sex: null,
    parts: [],
    tagline: 'The body’s tireless pump.',
    published: true,
    hasStory: true,
    narration: 'I am your heart. I beat about 100,000 times a day.',
    exploreUrl: '/explore/heart',
  },
  {
    slug: 'pancreas',
    name: 'Pancreas',
    system: { slug: 'digestive', name: 'Digestive system', color: '#c89a4a' },
    accentColor: '#E0B080',
    sex: null,
    parts: [],
    tagline: null,
    published: false,
    hasStory: false,
    narration: null,
    exploreUrl: null,
  },
  {
    slug: 'liver',
    name: 'Liver',
    system: { slug: 'digestive', name: 'Digestive system', color: '#c89a4a' },
    accentColor: '#8A3B2E',
    sex: null,
    parts: [],
    tagline: null,
    published: false,
    hasStory: false,
    narration: null,
    exploreUrl: null,
  },
  {
    slug: 'uterus',
    name: 'Uterus',
    system: { slug: 'reproductive', name: 'Reproductive system', color: '#c77da0' },
    accentColor: '#C77DA0',
    sex: 'female',
    parts: [],
    tagline: null,
    published: false,
    hasStory: false,
    narration: null,
    exploreUrl: null,
  },
]

const LAYERS: LivingLayer[] = [
  { key: 'skin', url: '/models/bp3d/body/skin.glb', bytes: 371_632, triangles: 90_000 },
  { key: 'skeleton', url: '/models/bp3d/body/skeleton.glb', bytes: 856_156, triangles: 179_684 },
  { key: 'muscles', url: '/models/bp3d/body/muscles.glb', bytes: 1_087_004, triangles: 239_624 },
  { key: 'organs', url: '/models/bp3d/body/organs.glb', bytes: 2_238_884, triangles: 390_248 },
]

const STORY = {
  data: {
    organ: { slug: 'heart', name: 'Heart' },
    story: {
      howItWorks: 'Four chambers pump blood in two circuits.',
      needs: [{ icon: 'droplet', title: 'Exercise', detail: 'It keeps the muscle strong.' }],
      harms: [{ icon: 'flame', title: 'Smoking', detail: 'It narrows the arteries.' }],
      communication: [
        { partner: 'Brain', organ: 'brain', channel: 'nerve', message: 'Speeds me up.' },
      ],
      narration: 'I am your heart, from the story.',
      dailyNumbers: [{ label: 'Beats', value: '100,000' }],
    },
    conditions: [],
  },
}

let fetchMock: ReturnType<typeof vi.fn>
const mounted: { unmount: () => void }[] = []

function setViewport(desktop: boolean): void {
  window.matchMedia = vi.fn((query: string) => ({
    matches: query.includes('min-width') ? desktop : false,
    media: query,
    onchange: null,
    addEventListener: vi.fn(),
    removeEventListener: vi.fn(),
    addListener: vi.fn(),
    removeListener: vi.fn(),
    dispatchEvent: vi.fn(),
  })) as unknown as typeof window.matchMedia
}

async function setLocale(locale: 'en' | 'bn'): Promise<void> {
  const { i18nPageProps } = await import('@/i18n/testing')
  page.props = { ...i18nPageProps(locale) }
}

async function mountPage(props: { organs?: LivingOrgan[]; layers?: LivingLayer[] } = {}) {
  const wrapper = mount(LivingBody, {
    props: {
      organs: props.organs ?? ORGANS,
      layers: props.layers ?? LAYERS,
      manifestUrl: '/models/bp3d/manifest.json',
    },
    attachTo: document.body,
  })
  mounted.push(wrapper)
  await flushPromises()
  return wrapper
}

function viewer(): FakeLivingViewer {
  const last = viewers.list.at(-1)
  if (!(last instanceof FakeLivingViewer)) throw new Error('No viewer was created')
  return last
}

beforeEach(async () => {
  viewers.list.length = 0
  setViewport(true)
  await setLocale('en')
  fetchMock = vi.fn(async (url: string) => {
    if (url.endsWith('manifest.json')) return new Response(JSON.stringify(FAKE_MANIFEST))
    if (url.includes('/story')) return new Response(JSON.stringify(STORY))
    return new Response('', { status: 404 })
  })
  vi.stubGlobal('fetch', fetchMock)
  // jsdom has no 2D canvas; the monitor traces simply do not draw.
  vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockReturnValue(null)
})

afterEach(() => {
  for (const wrapper of mounted.splice(0)) {
    try {
      wrapper.unmount()
    } catch {
      // Already unmounted by the test.
    }
  }
  document.body.innerHTML = ''
  vi.unstubAllGlobals()
  vi.restoreAllMocks()
})

describe('LivingBody page — loading', () => {
  it('fetches the manifest and loads the page’s layers with the server’s organ names', async () => {
    await mountPage()
    expect(fetchMock).toHaveBeenCalledWith('/models/bp3d/manifest.json', expect.anything())
    const input = viewer().loaded
    expect(input).not.toBeNull()
    expect(input!.layers.map((layer) => layer.key)).toEqual([
      'skin',
      'skeleton',
      'muscles',
      'organs',
    ])
    // Muscles start hidden (lazy), the rest visible.
    expect(input!.layers.find((layer) => layer.key === 'muscles')?.visible).toBe(false)
    expect(input!.layers.find((layer) => layer.key === 'organs')?.visible).toBe(true)

    const bySlug = new Map(input!.organs.map((organ) => [organ.slug, organ]))
    expect(bySlug.get('heart')).toMatchObject({ name: 'Heart', accentColor: '#E5484D' })
    expect(bySlug.get('uterus')?.sex).toBe('female')
    // A drawn organ with no database row still gets a readable name.
    expect(bySlug.get('spleen')?.name).toBe('Spleen')
    expect(input!.networks?.systemicArterial?.map((line) => line.id)).toEqual(['main', 'left-arm'])
    expect(viewer().options).toMatchObject({ autoplay: true, sex: 'male' })
    // The library never localises: the page hands the canvas its accessible name.
    expect(viewer().options.canvasLabel).toBe('Interactive 3D living body')
  })

  it('shows an empty state and creates no viewer when no layers exist', async () => {
    const wrapper = await mountPage({ layers: [] })
    expect(wrapper.find('[data-testid="living-empty"]').exists()).toBe(true)
    expect(viewers.list).toHaveLength(0)
  })

  it('disposes the viewer when the page goes away', async () => {
    const wrapper = await mountPage()
    const instance = viewer()
    wrapper.unmount()
    expect(instance.disposed).toBe(true)
  })
})

describe('LivingBody page — controls reach the viewer', () => {
  it('scenario, play/pause, speed, layers, X-ray, sex and low power', async () => {
    const wrapper = await mountPage()
    const instance = viewer()

    await wrapper.get('[data-testid="living-scenario-run"]').trigger('click')
    expect(instance.calls).toContain('setScenario:run')
    expect(wrapper.get('[data-testid="living-scenario-run"]').attributes('aria-checked')).toBe(
      'true',
    )
    expect(wrapper.get('[data-testid="living-scenario-hint"]').text()).toContain('Running hard')

    expect(instance.calls).toContain('play')
    await wrapper.get('[data-testid="living-play"]').trigger('click')
    expect(instance.calls.at(-1)).toBe('pause')

    await wrapper.get('[data-testid="living-speed-up"]').trigger('click')
    expect(instance.calls).toContain('setSpeed:2')

    await wrapper.get('[data-testid="living-layer-muscles"]').trigger('click')
    expect(instance.calls).toContain('setLayerVisible:muscles:true')
    expect(wrapper.get('[data-testid="living-layer-muscles"]').attributes('aria-checked')).toBe(
      'true',
    )

    await wrapper.get('[data-testid="living-xray"]').trigger('click')
    expect(instance.calls).toContain('setXray:true')

    await wrapper.get('[data-testid="living-sex-female"]').trigger('click')
    expect(instance.calls).toContain('setSex:female')

    await wrapper.get('[data-testid="living-low-power"]').trigger('click')
    expect(instance.calls.some((call) => call.startsWith('setLowPower:'))).toBe(true)

    await wrapper.get('[data-testid="living-empty-bladder"]').trigger('click')
    expect(instance.calls).toContain('emptyBladder')
  })

  it('pauses while the tab is hidden and resumes when it returns', async () => {
    await mountPage()
    const instance = viewer()
    const hidden = vi.spyOn(document, 'hidden', 'get')

    hidden.mockReturnValue(true)
    document.dispatchEvent(new Event('visibilitychange'))
    expect(instance.calls.at(-1)).toBe('pause')

    hidden.mockReturnValue(false)
    document.dispatchEvent(new Event('visibilitychange'))
    expect(instance.calls.at(-1)).toBe('play')
    hidden.mockRestore()
  })
})

describe('LivingBody page — the body talks back', () => {
  it('shows live vitals', async () => {
    const wrapper = await mountPage()
    viewer().emit(
      'vitals',
      restingVitals({ heartRate: 158.6, respiratoryRate: 34.2, systolic: 168 }),
    )
    await flushPromises()
    expect(wrapper.get('[data-testid="living-heart-rate"]').text()).toBe('159')
    expect(wrapper.get('[data-testid="living-breath-rate"]').text()).toBe('34')
    expect(wrapper.get('[data-testid="living-vital-bp"]').text()).toContain('168')
  })

  it('shows Bangla digits and Bangla event text in Bangla', async () => {
    await setLocale('bn')
    const wrapper = await mountPage()
    viewer().emit('vitals', restingVitals({ heartRate: 72 }))
    viewer().emit('event', {
      key: 'living.event.bladder.firstUrge',
      params: { organ: 'urinary-bladder', volume: 152 },
      category: 'urinary',
      time: 12,
      organ: 'urinary-bladder',
    })
    await flushPromises()
    expect(wrapper.get('[data-testid="living-heart-rate"]').text()).toBe('৭২')
    expect(wrapper.get('[data-testid="living-feed-item"]').text()).toContain(
      'মূত্রথলি এখন ১৫২ মিলি মূত্র ধরে আছে',
    )
  })

  it('puts events in the feed, newest first, and draws a labelled arc for a hormone', async () => {
    const wrapper = await mountPage()
    viewer().emit('event', {
      key: 'living.event.digestion.enteredStomach',
      params: { organ: 'stomach' },
      category: 'digestion',
      time: 3,
      organ: 'stomach',
    })
    viewer().emit('event', {
      key: 'living.event.insulinReleased',
      params: { organ: 'pancreas', target: 'liver', glucose: 142 },
      category: 'hormone',
      time: 4,
      organ: 'pancreas',
      target: 'liver',
    })
    await flushPromises()

    const items = wrapper.findAll('[data-testid="living-feed-item"]')
    expect(items).toHaveLength(2)
    expect(items[0]!.text()).toContain(
      'Your pancreas released insulin, telling your liver to store glucose',
    )
    expect(items[1]!.text()).toContain('Food reaches your stomach')
    expect(items[0]!.attributes('data-channel')).toBe('hormone')

    await new Promise((resolve) => requestAnimationFrame(resolve))
    await flushPromises()
    expect(wrapper.get('[data-testid="living-link-label"]').text()).toBe('Insulin')

    await wrapper.get('[data-testid="living-feed-filter-nerve"]').trigger('click')
    expect(wrapper.findAll('[data-testid="living-feed-item"]')).toHaveLength(0)
  })

  it('opens the organ drawer on selection with its story, what it is doing now, and narration', async () => {
    const wrapper = await mountPage()
    viewer().emit('vitals', restingVitals({ heartRate: 71 }))
    viewer().emit('organ:selected', { slug: 'heart' })
    await flushPromises()

    const drawer = wrapper.get('[data-testid="living-organ-drawer"]')
    expect(drawer.text()).toContain('Heart')
    expect(drawer.text()).toContain('The body’s tireless pump.')
    expect(wrapper.get('[data-testid="living-organ-now"]').text()).toContain(
      'Beating a calm 71 times a minute',
    )
    expect(fetchMock).toHaveBeenCalledWith('/api/v1/organs/heart/story', expect.anything())
    expect(wrapper.get('[data-testid="living-story"]').text()).toContain('Four chambers pump blood')
    expect(drawer.text()).toContain('Speeds me up.')
    expect(drawer.find('a[href="/explore/heart"]').exists()).toBe(true)

    // No speech synthesis in jsdom: captions run and say why it is silent.
    await wrapper.get('[data-testid="living-speak"]').trigger('click')
    expect(wrapper.get('[data-testid="living-captions"]').text()).toContain(
      'I am your heart, from the story.',
    )
    expect(wrapper.get('[data-testid="living-captions"]').text()).toContain('cannot read aloud')

    // The drawer covers the layers panel, so it carries the X-ray switch too.
    const xray = wrapper.get('[data-testid="living-organ-xray"]')
    expect(xray.attributes('aria-pressed')).toBe('false')
    await xray.trigger('click')
    expect(viewer().calls).toContain('setXray:true')
    expect(wrapper.get('[data-testid="living-organ-xray"]').attributes('aria-pressed')).toBe('true')

    await wrapper.get('[data-testid="living-organ-close"]').trigger('click')
    expect(viewer().calls).toContain('selectOrgan:null')
    expect(wrapper.find('[data-testid="living-organ-drawer"]').exists()).toBe(false)
  })

  it('does not fetch a story for a draft organ', async () => {
    const wrapper = await mountPage()
    viewer().emit('organ:selected', { slug: 'pancreas' })
    await flushPromises()
    expect(wrapper.find('[data-testid="living-story-draft"]').exists()).toBe(true)
    expect(fetchMock).not.toHaveBeenCalledWith('/api/v1/organs/pancreas/story', expect.anything())
  })
})

describe("LivingBody page — every organ reachable, in the reader's language", () => {
  it('opens ?organ=<slug> once the body is ready: selects it and flies to it', async () => {
    window.history.replaceState({}, '', '/living-body?organ=liver')
    try {
      await mountPage()
      expect(viewer().calls).toEqual(
        expect.arrayContaining(['selectOrgan:liver', 'focusOrgan:liver']),
      )
    } finally {
      window.history.replaceState({}, '', '/')
    }
  })

  it('shows the female body first for a female organ deep link, and ignores unknown slugs', async () => {
    window.history.replaceState({}, '', '/living-body?organ=uterus')
    try {
      await mountPage()
      const calls = viewer().calls
      expect(calls.indexOf('setSex:female')).toBeGreaterThan(-1)
      expect(calls.indexOf('setSex:female')).toBeLessThan(calls.indexOf('selectOrgan:uterus'))
    } finally {
      window.history.replaceState({}, '', '/')
    }
    window.history.replaceState({}, '', '/living-body?organ=not-an-organ')
    try {
      await mountPage()
      expect(viewer().calls.some((call) => call.startsWith('selectOrgan:'))).toBe(false)
    } finally {
      window.history.replaceState({}, '', '/')
    }
  })

  it('relabels the 3D hover chip when a language switch sends new props, without reloading', async () => {
    const wrapper = await mountPage()
    await wrapper.setProps({
      organs: ORGANS.map((organ) =>
        organ.slug === 'heart' ? { ...organ, name: 'হৃৎপিণ্ড' } : organ,
      ),
    })
    await flushPromises()
    const relabel = viewer().calls.find((call) => call.startsWith('relabel:'))
    expect(relabel).toContain('heart=হৃৎপিণ্ড')
    expect(viewer().calls.filter((call) => call === 'load')).toHaveLength(1)
  })
})

describe('LivingBody page — guided tours', () => {
  it('follows a meal: sets the scenario, flies organ to organ, and leaves cleanly', async () => {
    const wrapper = await mountPage()
    const instance = viewer()

    await wrapper.get('[data-testid="living-tour-meal"]').trigger('click')
    expect(instance.calls).toContain('setScenario:eat')
    // Tours look through the ribs.
    expect(instance.calls).toContain('setXray:true')
    expect(instance.calls).toContain('focusOrgan:tongue')
    expect(instance.calls).toContain('hoverOrgan:tongue')
    expect(wrapper.get('[data-testid="living-tour-title"]').text()).toBe('Mouth')

    await wrapper.get('[data-testid="living-tour-next"]').trigger('click')
    expect(instance.calls).toContain('focusOrgan:esophagus')
    expect(wrapper.get('[data-testid="living-tour-title"]').text()).toBe('Oesophagus')

    await wrapper.get('[data-testid="living-tour-exit"]').trigger('click')
    expect(instance.calls.slice(-3)).toEqual(['setXray:false', 'hoverOrgan:null', 'resetView'])
    expect(wrapper.find('[data-testid="living-tour-card"]').exists()).toBe(false)
  })
})

describe('LivingBody page — phone layout', () => {
  it('puts the stage first and the panels in tabs, jumping to the organ tab on selection', async () => {
    setViewport(false)
    const wrapper = await mountPage()
    expect(wrapper.find('[data-testid="living-mobile-panels"]').exists()).toBe(true)
    expect(wrapper.find('[data-testid="living-vitals"]').exists()).toBe(true)
    expect(wrapper.find('[data-testid="living-tab-organ"]').exists()).toBe(false)

    await wrapper.get('[data-testid="living-tab-controls"]').trigger('click')
    expect(wrapper.find('[data-testid="living-layers-panel"]').exists()).toBe(true)

    viewer().emit('organ:selected', { slug: 'heart' })
    await flushPromises()
    expect(wrapper.get('[data-testid="living-tab-organ"]').attributes('aria-selected')).toBe('true')
    expect(wrapper.find('[data-testid="living-organ-drawer"]').exists()).toBe(true)
  })
})
