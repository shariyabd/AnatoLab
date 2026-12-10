import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount, type VueWrapper } from '@vue/test-utils'
import { router } from '@inertiajs/vue3'
import Explore from '@/Pages/Explore.vue'
import { createOrgan, createStructure } from '@/anatomy/testing/fixtures'
import { resetFakeViewers } from '@/testing/fakeAnatomyViewer'
import type { ExploreOrganCard } from '@/types/explore'

/**
 * Handover 31, phase 6: the tour entry points on Explore — the overview's
 * "Take the 5-minute tour" link, and the tutor's "Open: …" chip for
 * "Let's explore the heart in five minutes", which navigates only on click.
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
  router: { visit: vi.fn(), reload: vi.fn() },
}))

const HEART = createOrgan({ structures: [createStructure()] })
const LUNGS = createOrgan({ id: 'org_lungs', slug: 'lungs', name: 'Lungs', structures: [] })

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
    structureCount: 1,
    editorial: null,
  },
]

const HEART_TOUR = {
  slug: 'heart-in-five-minutes',
  title: 'The heart in five minutes',
  summary: null,
  organSlug: 'heart',
  estimatedSeconds: 275,
  stopCount: 6,
}

let fetchMock: ReturnType<typeof vi.fn>

function json(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

const tick = () => vi.advanceTimersByTimeAsync(0)

function mountPage(organ = HEART): VueWrapper {
  return mount(Explore, { props: { organs: CARDS, organ }, attachTo: document.body })
}

beforeEach(() => {
  vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'Date'] })
  resetFakeViewers()
  window.localStorage.clear()
  window.history.replaceState({}, '', '/explore/heart')
  vi.stubGlobal(
    'matchMedia',
    vi.fn(() => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() })),
  )
  fetchMock = vi.fn(async (url: string) => {
    if (url.startsWith('/api/v1/tours?')) {
      const organ = new URL(url, 'http://localhost').searchParams.get('organ')
      return json({ data: organ === 'heart' ? [HEART_TOUR] : [] })
    }
    if (url.startsWith('/api/v1/show-me/options')) return json({ data: [] })
    if (url === '/api/v1/show-me/match') {
      return json({
        data: {
          offer: {
            kind: 'link',
            title: 'The heart in five minutes',
            href: '/tours/heart-in-five-minutes',
            matchedBy: 'tour',
          },
        },
      })
    }
    if (url === '/api/v1/ai/tutor/ask') {
      return json({
        data: {
          answer: 'Sure — there is a guided tour of the heart.',
          followUpQuestions: [],
          sources: [],
          sourceNote: null,
          conversationId: 4,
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

describe('Tour entry points on Explore', () => {
  it("shows the heart's tour on the overview, and nothing for the lungs", async () => {
    const wrapper = mountPage()
    await tick()
    await tick()

    const link = wrapper.get('[data-tour-entry]')
    expect(link.text()).toBe('Take the 5-minute tour')
    expect(link.attributes('href')).toBe('/tours/heart-in-five-minutes')

    await wrapper.setProps({ organ: LUNGS })
    await tick()
    await tick()
    expect(wrapper.find('[data-tour-entry]').exists()).toBe(false)
    wrapper.unmount()
  })

  it('offers the tour from the tutor as a link that navigates only when clicked', async () => {
    const wrapper = mountPage()
    await tick()

    const tab = wrapper.findAll('[role="tab"]').find((candidate) => candidate.text() === 'Tutor')
    await tab!.trigger('click')
    await wrapper.get('input[type="text"]').setValue("Let's explore the heart in five minutes")
    await wrapper.get('form').trigger('submit')
    await tick()
    await tick()

    const chip = wrapper.get('[data-show-me-offer="link"]')
    expect(chip.text()).toBe('Open: The heart in five minutes')
    expect(
      chip.find('a').exists() ? chip.get('a').attributes('href') : chip.attributes('href'),
    ).toBe('/tours/heart-in-five-minutes')
    expect(router.visit).not.toHaveBeenCalled()
    expect(wrapper.find('[data-demonstration-overlay]').exists()).toBe(false)
    wrapper.unmount()
  })
})
