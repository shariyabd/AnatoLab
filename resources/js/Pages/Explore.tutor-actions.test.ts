import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import Explore from './Explore.vue'
import ViewerStage from '@/Components/Anatomy/ViewerStage.vue'
import TutorPanel from '@/Components/Tutor/TutorPanel.vue'
import { createOrgan, createStructure } from '@/anatomy/testing/fixtures'
import {
  lastFakeViewer,
  resetFakeViewers,
  type FakeAnatomyViewer,
} from '@/testing/fakeAnatomyViewer'
import type { ExploreOrganCard } from '@/types/explore'

/**
 * Handover 21, phase 5: a tutor reply moves the model on Explore. The viewer
 * is the shared fake, given the handover 21 primitives here; what is asserted
 * is the wiring — reply → panel → command runner → viewer.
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

const LV = HEART.structures[0]!.id

let replyActions: unknown[] = []

type Primitive = FakeAnatomyViewer & Record<string, unknown>

/** The shared fake predates handover 21; give this instance the primitives. */
function withPrimitives(viewer: FakeAnatomyViewer): { traceStep: () => void } {
  const target = viewer as Primitive
  let traceIds: readonly string[] = []
  target.highlightStructures = (ids: readonly string[], tone: string) =>
    viewer.calls.push(`highlightStructures:${ids.join(',')}:${tone}`)
  target.clearHighlights = () => viewer.calls.push('clearHighlights')
  target.orbitTo = () => Promise.resolve()
  target.clearTrace = () => viewer.calls.push('clearTrace')
  target.listAnimations = () => ['tour']
  target.tracePath = (ids: readonly string[]) => {
    viewer.calls.push(`tracePath:${ids.join(',')}`)
    traceIds = ids
    return Promise.resolve()
  }
  return {
    traceStep: () => {
      for (const [index, structureId] of traceIds.entries()) {
        viewer.emit('trace:step', { index, structureId })
      }
    },
  }
}

function mountPage() {
  return mount(Explore, { props: { organs: CARDS, organ: HEART }, attachTo: document.body })
}

async function askTutor(wrapper: ReturnType<typeof mountPage>, question: string): Promise<void> {
  const tab = wrapper.findAll('[role="tab"]').find((candidate) => candidate.text() === 'Tutor')
  await tab!.trigger('click')
  await wrapper.get('input[type="text"]').setValue(question)
  await wrapper.get('form').trigger('submit')
  await flushPromises()
}

beforeEach(() => {
  resetFakeViewers()
  replyActions = []
  window.history.replaceState({}, '', '/explore/heart')
  vi.stubGlobal(
    'matchMedia',
    vi.fn(() => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() })),
  )
  vi.stubGlobal(
    'fetch',
    vi.fn(async (url: string) => {
      if (url !== '/api/v1/ai/tutor/ask') throw new Error('offline')
      return new Response(
        JSON.stringify({
          data: {
            answer: 'The **Left ventricle** is the lower left chamber.',
            followUpQuestions: [],
            sources: [],
            sourceNote: null,
            conversationId: 9,
            source: 'offline',
            actions: replyActions,
          },
        }),
        { status: 200, headers: { 'Content-Type': 'application/json' } },
      )
    }),
  )
})

afterEach(() => {
  vi.unstubAllGlobals()
  document.body.replaceChildren()
})

describe('tutor actions on Explore', () => {
  it('focuses and highlights the structure an offline answer is about', async () => {
    replyActions = [
      { type: 'focus', structureId: LV },
      { type: 'highlight', structureIds: [LV], tone: 'primary' },
    ]
    const wrapper = mountPage()
    const viewer = lastFakeViewer()
    withPrimitives(viewer)

    await askTutor(wrapper, 'Where is the left ventricle?')

    expect(viewer.calls).toContain(`focusStructure:${LV}`)
    expect(viewer.calls).toContain(`highlightStructures:${LV}:primary`)
    wrapper.unmount()
  })

  it('never lets an action about another organ reach the viewer', async () => {
    replyActions = [
      { type: 'focus', structureId: 'str_bronchus' },
      { type: 'eval', code: 'alert(1)' },
    ]
    const wrapper = mountPage()
    const viewer = lastFakeViewer()
    withPrimitives(viewer)

    await askTutor(wrapper, 'Show me the bronchus')

    expect(viewer.calls.filter((call) => call.startsWith('focusStructure'))).toEqual([])
    wrapper.unmount()
  })

  it('replays the same actions from the chip, by keyboard too', async () => {
    replyActions = [{ type: 'highlight', structureIds: [LV], tone: 'secondary' }]
    const wrapper = mountPage()
    const viewer = lastFakeViewer()
    withPrimitives(viewer)

    await askTutor(wrapper, 'Where is it?')
    const replay = wrapper.get('[data-tutor-replay]')
    expect(replay.element.tagName).toBe('BUTTON')
    const before = document.activeElement

    await replay.trigger('click')
    await flushPromises()

    const highlights = viewer.calls.filter((call) => call.startsWith('highlightStructures'))
    expect(highlights).toEqual([
      `highlightStructures:${LV}:secondary`,
      `highlightStructures:${LV}:secondary`,
    ])
    // Running actions never moves keyboard focus.
    expect(document.activeElement).toBe(before)
    wrapper.unmount()
  })

  it('offers a simulation as a link and never navigates on its own', async () => {
    replyActions = [{ type: 'simulate', simulationSlug: 'heart-rate' }]
    const wrapper = mountPage()
    withPrimitives(lastFakeViewer())

    await askTutor(wrapper, 'How fast does it beat?')

    expect(wrapper.get('[data-simulation-offer]').attributes('href')).toBe(
      '/simulations/heart-rate',
    )
    expect(window.location.pathname).toBe('/explore/heart')
    wrapper.unmount()
  })

  it('re-renders no Vue component while a trace runs', async () => {
    replyActions = [{ type: 'trace', structureIds: [LV, 'str_aorta'] }]
    const wrapper = mountPage()
    const viewer = lastFakeViewer()
    const { traceStep } = withPrimitives(viewer)
    await askTutor(wrapper, 'Where does the blood flow?')
    expect(viewer.calls).toContain(`tracePath:${LV},str_aorta`)

    const renders = [Explore, ViewerStage, TutorPanel].map((component) => {
      const target = component as { render?: (...args: unknown[]) => unknown }
      const original = target.render!
      const state = { count: 0, restore: () => (target.render = original) }
      target.render = function (this: unknown, ...args: unknown[]) {
        state.count += 1
        return original.apply(this, args)
      }
      return state
    })

    try {
      for (let pass = 0; pass < 20; pass += 1) traceStep()
      await nextTick()
      expect(renders.reduce((sum, state) => sum + state.count, 0)).toBe(0)
    } finally {
      for (const state of renders) state.restore()
      wrapper.unmount()
    }
  })
})
