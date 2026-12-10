import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount, type VueWrapper } from '@vue/test-utils'
import Explore from './Explore.vue'
import { createOrgan, createStructure } from '@/anatomy/testing/fixtures'
import {
  lastFakeViewer,
  resetFakeViewers,
  type FakeAnatomyViewer,
} from '@/testing/fakeAnatomyViewer'
import type { DemonstrationScript } from '@/anatomy/commands/demonstration'
import type { ExploreOrganCard } from '@/types/explore'

/**
 * Handover 30, phase 6: "Show me" on Explore — the menu, the player driving
 * the stage through the tutor's command channel, the tutor's offer chip,
 * organ switch, selection, and the completion record.
 */
vi.mock('@/anatomy', async () => {
  const { createFakeAnatomyModule } = await import('@/testing/fakeAnatomyViewer')
  return createFakeAnatomyModule()
})

vi.mock('@inertiajs/vue3', async () => ({
  usePage: await import('@/Components/Explore/testing/i18nPage').then(
    ({ testPage }) =>
      () =>
        testPage,
  ),
  Head: defineComponent({ render: () => null }),
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href }, this.$slots.default?.() as never)
    },
  }),
  router: { visit: vi.fn() },
}))

const HEART = createOrgan({
  structures: [
    createStructure(),
    createStructure({ id: 'str_aorta', slug: 'aorta', name: 'Aorta' }),
  ],
})
const LUNGS = createOrgan({ id: 'org_lungs', slug: 'lungs', name: 'Lungs', structures: [] })
const LV = HEART.structures[0]!.id

const CARDS: ExploreOrganCard[] = [
  {
    id: 'org_heart',
    slug: 'heart',
    name: 'Heart',
    scientificName: 'Cor',
    description: null,
    accentColor: '#d1584f',
    thumbnailUrl: null,
    modelUrl: '/models/heart.glb',
    bodySystem: { slug: 'cardiovascular', name: 'Cardiovascular' },
    structureCount: 2,
    editorial: null,
  },
]

const SCRIPT: DemonstrationScript = {
  title: 'Systemic circulation',
  pathwaySlug: 'systemic-circulation',
  steps: [
    {
      kind: 'action',
      text: 'The long loop.',
      organSlug: 'heart',
      actions: [{ type: 'clear' }, { type: 'camera', preset: 'anterior' }],
    },
    {
      kind: 'action',
      text: 'The left ventricle pumps.',
      organSlug: 'heart',
      actions: [
        { type: 'clear' },
        { type: 'highlight', structureIds: [LV], tone: 'primary' },
        { type: 'focus', structureId: LV },
      ],
    },
    { kind: 'explain', text: 'Vascular system: capillaries.', organSlug: 'vascular-system' },
    {
      kind: 'action',
      text: 'The whole route.',
      organSlug: 'heart',
      actions: [{ type: 'clear' }, { type: 'trace', structureIds: [LV, 'str_aorta'] }],
    },
  ],
}

const CAMERA = {
  position: [0, 0, 6] as [number, number, number],
  target: [0, 0, 0] as [number, number, number],
  zoom: 1,
}

let fetchMock: ReturnType<typeof vi.fn>
let matchOffer: unknown = null

function json(body: unknown, status = 200): Response {
  return new Response(body === null ? null : JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

function withPrimitives(viewer: FakeAnatomyViewer): void {
  const target = viewer as FakeAnatomyViewer & Record<string, unknown>
  target.highlightStructures = (ids: readonly string[], tone: string) =>
    viewer.calls.push(`highlightStructures:${ids.join(',')}:${tone}`)
  target.clearHighlights = () => viewer.calls.push('clearHighlights')
  target.orbitTo = (orbit: { preset?: string }) => {
    viewer.calls.push(`orbitTo:${orbit.preset ?? ''}`)
    return Promise.resolve()
  }
  target.clearTrace = () => viewer.calls.push('clearTrace')
  target.listAnimations = () => ['tour']
  target.tracePath = (ids: readonly string[]) => {
    viewer.calls.push(`tracePath:${ids.join(',')}`)
    return Promise.resolve()
  }
  target.getCameraState = () => CAMERA
  target.setCameraState = (state: typeof CAMERA) => {
    viewer.calls.push(`setCameraState:${state.position.join(',')}`)
    return Promise.resolve()
  }
}

const tick = () => vi.advanceTimersByTimeAsync(0)

function mountPage(): VueWrapper {
  const wrapper = mount(Explore, {
    props: { organs: CARDS, organ: HEART },
    attachTo: document.body,
  })
  withPrimitives(lastFakeViewer())
  return wrapper
}

function structureButton(wrapper: VueWrapper, label: string) {
  const button = wrapper
    .findAll('[data-structure-list] button')
    .find((candidate) => candidate.text().includes(label))
  if (button === undefined) throw new Error(`No button labelled ${label}`)
  return button
}

async function chooseSystemic(wrapper: VueWrapper): Promise<void> {
  await tick()
  await wrapper.get('[data-show-me-button]').trigger('click')
  await wrapper.get('[data-show-me-option="systemic-circulation"]').trigger('click')
  await tick()
}

function completions(): unknown[] {
  return fetchMock.mock.calls
    .filter(([url]) => url === '/api/v1/show-me/complete')
    .map(([, init]) => JSON.parse(String((init as RequestInit).body)))
}

beforeEach(() => {
  vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'Date'] })
  resetFakeViewers()
  matchOffer = null
  window.localStorage.clear()
  window.history.replaceState({}, '', '/explore/heart')
  vi.stubGlobal(
    'matchMedia',
    vi.fn(() => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() })),
  )
  fetchMock = vi.fn(async (url: string) => {
    if (url.startsWith('/api/v1/show-me/options')) {
      return json({
        data: [
          { pathwaySlug: 'systemic-circulation', title: 'Systemic circulation', onStageSteps: 5 },
        ],
      })
    }
    if (url === '/api/v1/show-me') return json({ data: SCRIPT })
    if (url === '/api/v1/show-me/complete') return json(null, 204)
    if (url === '/api/v1/show-me/match') return json({ data: { offer: matchOffer } })
    if (url === '/api/v1/ai/tutor/ask') {
      return json({
        data: {
          answer: 'Oxygen-rich blood leaves the left ventricle.',
          followUpQuestions: [],
          sources: [],
          sourceNote: null,
          conversationId: 9,
          source: 'offline',
          actions: [],
        },
      })
    }
    throw new Error('offline')
  })
  vi.stubGlobal('fetch', fetchMock)
})

afterEach(() => {
  vi.useRealTimers()
  vi.unstubAllGlobals()
  document.body.replaceChildren()
})

describe('Show me on Explore', () => {
  it('plays systemic circulation from the menu; next, previous, pause and exit work', async () => {
    const wrapper = mountPage()
    const viewer = lastFakeViewer()

    await chooseSystemic(wrapper)

    const request = fetchMock.mock.calls.find(([url]) => url === '/api/v1/show-me')
    expect(JSON.parse(String((request?.[1] as RequestInit).body))).toEqual({
      organ_slug: 'heart',
      pathway_slug: 'systemic-circulation',
    })

    const overlay = wrapper.get('[data-demonstration-overlay]')
    expect(overlay.get('[data-caption]').text()).toContain('The long loop.')
    expect(overlay.get('[data-step-of]').text()).toBe('Step 1 of 4')
    expect(viewer.calls).toContain('clearHighlights')
    expect(viewer.calls).toContain('orbitTo:anterior')

    await overlay.get('[data-next]').trigger('click')
    await tick()
    expect(wrapper.get('[data-step-of]').text()).toBe('Step 2 of 4')
    expect(viewer.calls).toContain(`focusStructure:${LV}`)
    expect(viewer.calls).toContain(`highlightStructures:${LV}:primary`)
    // The demonstration's own focus selects the structure; that does not pause it.
    expect(wrapper.get('[data-play-pause]').attributes('aria-label')).toBe('Pause')

    await wrapper.get('[data-previous]').trigger('click')
    await tick()
    expect(wrapper.get('[data-step-of]').text()).toBe('Step 1 of 4')

    await wrapper.get('[data-play-pause]').trigger('click')
    await tick()
    expect(wrapper.get('[data-play-pause]').attributes('aria-label')).toBe('Play')

    viewer.calls.length = 0
    await wrapper.get('[data-exit]').trigger('click')
    await tick()

    expect(wrapper.find('[data-demonstration-overlay]').exists()).toBe(false)
    expect(viewer.calls).toContain('clearHighlights')
    expect(viewer.calls).toContain('clearTrace')
    expect(viewer.calls).toContain('setCameraState:0,0,6')
    expect(completions()).toEqual([])
    wrapper.unmount()
  })

  it('records exactly one completion when the demonstration reaches its end', async () => {
    const wrapper = mountPage()
    await chooseSystemic(wrapper)

    await vi.advanceTimersByTimeAsync(60_000)

    expect(wrapper.get('[data-step-of]').text()).toBe('Step 4 of 4')
    expect(lastFakeViewer().calls).toContain(`tracePath:${LV},str_aorta`)
    expect(completions()).toEqual([{ pathway_slug: 'systemic-circulation', steps_seen: 4 }])

    await vi.advanceTimersByTimeAsync(60_000)
    expect(completions()).toHaveLength(1)
    wrapper.unmount()
  })

  it('exits when the organ changes, and pauses when the student selects a structure', async () => {
    const wrapper = mountPage()
    await chooseSystemic(wrapper)
    expect(wrapper.get('[data-play-pause]').attributes('aria-label')).toBe('Pause')

    await structureButton(wrapper, 'Aorta').trigger('click')
    await tick()
    expect(wrapper.get('[data-play-pause]').attributes('aria-label')).toBe('Play')

    await wrapper.setProps({ organ: LUNGS })
    await tick()
    expect(wrapper.find('[data-demonstration-overlay]').exists()).toBe(false)
    wrapper.unmount()
  })

  it('offers a demonstration from the tutor and starts it only on click', async () => {
    matchOffer = {
      kind: 'demonstration',
      title: 'Systemic circulation',
      pathwaySlug: 'systemic-circulation',
      matchedBy: 'alias',
    }
    const wrapper = mountPage()
    await tick()

    const tab = wrapper.findAll('[role="tab"]').find((candidate) => candidate.text() === 'Tutor')
    await tab!.trigger('click')
    await wrapper.get('input[type="text"]').setValue('Show me how oxygenated blood travels')
    await wrapper.get('form').trigger('submit')
    await tick()
    await tick()

    expect(wrapper.text()).toContain('Oxygen-rich blood leaves the left ventricle.')
    const chip = wrapper.get('[data-show-me-offer="demonstration"]')
    expect(chip.text()).toBe('Watch: Systemic circulation')
    expect(wrapper.find('[data-demonstration-overlay]').exists()).toBe(false)
    expect(fetchMock.mock.calls.some(([url]) => url === '/api/v1/show-me')).toBe(false)

    await chip.trigger('click')
    await tick()
    expect(wrapper.find('[data-demonstration-overlay]').exists()).toBe(true)
    wrapper.unmount()
  })

  it('shows no chip for an ordinary question', async () => {
    const wrapper = mountPage()
    await tick()

    const tab = wrapper.findAll('[role="tab"]').find((candidate) => candidate.text() === 'Tutor')
    await tab!.trigger('click')
    await wrapper.get('input[type="text"]').setValue('What is the aorta?')
    await wrapper.get('form').trigger('submit')
    await tick()
    await tick()

    expect(wrapper.text()).toContain('Oxygen-rich blood leaves the left ventricle.')
    expect(wrapper.find('[data-show-me-offer]').exists()).toBe(false)
    wrapper.unmount()
  })
})
