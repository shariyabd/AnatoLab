import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import Explore from './Explore.vue'
import { clearRelationGraphCache } from '@/composables/useRelationshipGraph'
import { createOrgan, createStructure } from '@/anatomy/testing/fixtures'
import {
  lastFakeViewer,
  resetFakeViewers,
  type FakeAnatomyViewer,
} from '@/testing/fakeAnatomyViewer'
import type { ExploreOrganCard } from '@/types/explore'

/**
 * Handover 22, phases 4–5 on Explore: a tapped chip asks the tutor with its
 * intent; `relate` highlights the graph neighbours and opens Connections; a
 * node chosen there is focused on the model.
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
const AORTA = 'str_aorta'

let replyActions: unknown[] = []
const sent: Array<{ url: string; body: Record<string, unknown> | null }> = []

function withPrimitives(viewer: FakeAnatomyViewer): void {
  const target = viewer as FakeAnatomyViewer & Record<string, unknown>
  target.highlightStructures = (ids: readonly string[], tone: string) =>
    viewer.calls.push(`highlightStructures:${ids.join(',')}:${tone}`)
  target.clearHighlights = () => viewer.calls.push('clearHighlights')
  target.orbitTo = () => Promise.resolve()
  target.clearTrace = () => undefined
  target.listAnimations = () => ['tour']
  target.tracePath = () => Promise.resolve()
  target.getCameraState = () => ({ position: [0, 0, 6], target: [0, 0, 0], zoom: 1 })
}

function mountPage() {
  return mount(Explore, { props: { organs: CARDS, organ: HEART }, attachTo: document.body })
}

function tab(wrapper: ReturnType<typeof mountPage>, label: string) {
  return wrapper.findAll('[role="tab"]').find((candidate) => candidate.text() === label)!
}

async function selectLeftVentricle(wrapper: ReturnType<typeof mountPage>): Promise<void> {
  const row = wrapper
    .findAll('[data-structure-list] button')
    .find((button) => button.text().includes('Left ventricle'))!
  await row.trigger('click')
  await flushPromises()
}

beforeEach(() => {
  resetFakeViewers()
  clearRelationGraphCache()
  replyActions = []
  sent.length = 0
  window.history.replaceState({}, '', '/explore/heart')
  vi.stubGlobal(
    'matchMedia',
    vi.fn(() => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() })),
  )
  vi.stubGlobal(
    'fetch',
    vi.fn(async (url: string, init?: RequestInit) => {
      sent.push({
        url,
        body: init?.body ? (JSON.parse(String(init.body)) as Record<string, unknown>) : null,
      })

      if (url.startsWith(`/api/v1/structures/${LV}/graph`)) {
        return new Response(
          JSON.stringify({
            data: {
              root: { id: LV, name: 'Left ventricle', organSlug: 'heart' },
              nodes: [
                { id: LV, name: 'Left ventricle', organSlug: 'heart', kind: 'structure' },
                { id: AORTA, name: 'Aorta', organSlug: 'heart', kind: 'structure' },
                {
                  id: '99',
                  name: 'Coronary vessels',
                  organSlug: 'vascular-system',
                  kind: 'structure',
                },
              ],
              edges: [
                { from: LV, to: AORTA, type: 'flows_into', label: 'Flows into' },
                { from: '99', to: LV, type: 'supplies', label: 'Supplies blood to' },
              ],
            },
          }),
          { status: 200, headers: { 'Content-Type': 'application/json' } },
        )
      }

      if (url !== '/api/v1/ai/tutor/ask') throw new Error('offline')

      return new Response(
        JSON.stringify({
          data: {
            answer: 'It is connected to the aorta.',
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

describe('point-and-ask on Explore', () => {
  it('shows no chips until a structure is selected, then six', async () => {
    const wrapper = mountPage()
    withPrimitives(lastFakeViewer())
    await tab(wrapper, 'Structure').trigger('click')
    expect(wrapper.find('[data-point-ask]').exists()).toBe(false)

    await selectLeftVentricle(wrapper)

    expect(wrapper.findAll('[data-point-ask] button')).toHaveLength(6)
    wrapper.unmount()
  })

  it('sends the tapped intent with the view, opens the tutor, and relates on the model', async () => {
    replyActions = [{ type: 'relate', structureId: LV }]
    const wrapper = mountPage()
    const viewer = lastFakeViewer()
    withPrimitives(viewer)
    await selectLeftVentricle(wrapper)

    await wrapper.get('[data-point-ask] [data-intent="connections"]').trigger('click')
    await flushPromises()
    await flushPromises()

    const ask = sent.find((request) => request.url === '/api/v1/ai/tutor/ask')
    expect(ask?.body).toMatchObject({
      question: 'What is this structure connected to?',
      intent: 'connections',
    })
    expect(ask?.body?.view).toMatchObject({ isolated: false, layer: 'solid', cross_section: false })

    // relate: the root in the primary tone, its neighbours on this organ secondary.
    expect(viewer.calls).toContain(`highlightStructures:${LV}:primary`)
    expect(viewer.calls).toContain(`highlightStructures:${AORTA}:secondary`)
    expect(viewer.calls.join('\n')).not.toContain('99')

    // …and the Connections tab is open on the graph.
    expect(tab(wrapper, 'Connections').attributes('aria-selected')).toBe('true')
    expect(wrapper.find('[role="tree"]').exists()).toBe(true)
    wrapper.unmount()
  })

  it('focuses a part chosen in the Connections tree', async () => {
    const wrapper = mountPage()
    const viewer = lastFakeViewer()
    withPrimitives(viewer)
    await selectLeftVentricle(wrapper)

    await tab(wrapper, 'Connections').trigger('click')
    await flushPromises()
    await wrapper.get(`[role="treeitem"][data-node-id="${AORTA}"]`).trigger('click')
    await flushPromises()

    expect(viewer.calls).toContain(`focusStructure:${AORTA}`)
    expect(viewer.calls).toContain(`highlightStructures:${AORTA}:primary`)
    wrapper.unmount()
  })
})
