import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { flushPromises, mount, type VueWrapper } from '@vue/test-utils'
import TutorPanel from './TutorPanel.vue'
import { i18nPageProps } from '@/i18n/testing'

/**
 * Handover 30, phase 6: the tutor offers a demonstration for a free-text
 * show-me question, beside its normal reply, and never starts one itself.
 */

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({
  usePage: () => page,
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href }, this.$slots.default?.() as never)
    },
  }),
  router: { visit: vi.fn() },
}))

vi.mock('@/composables/useSound', () => ({
  useSound: () => ({
    play: vi.fn(),
    muted: { value: false },
    toggleMute: vi.fn(),
    setMuted: vi.fn(),
  }),
}))

const OFFER = {
  kind: 'demonstration',
  title: 'Systemic circulation',
  pathwaySlug: 'systemic-circulation',
  matchedBy: 'alias',
}

let offer: unknown = null
let matchFails = false
let releaseMatch: (() => void) | null = null
let fetchMock: ReturnType<typeof vi.fn>
let wrapper: VueWrapper | null = null

function json(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

beforeEach(() => {
  page.props = { ...i18nPageProps('en') }
  offer = null
  matchFails = false
  releaseMatch = null
  vi.stubGlobal(
    'matchMedia',
    vi.fn(() => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() })),
  )
  fetchMock = vi.fn(async (url: string) => {
    if (url === '/api/v1/show-me/match') {
      if (releaseMatch === null) {
        await new Promise<void>((resolve) => {
          releaseMatch = resolve
        })
      }
      if (matchFails) throw new Error('offline')
      return json({ data: { offer } })
    }

    return json({
      data: {
        answer: 'Blood leaves the left ventricle through the aorta.',
        followUpQuestions: [],
        sources: [],
        sourceNote: null,
        conversationId: 1,
        source: 'offline',
      },
    })
  })
  vi.stubGlobal('fetch', fetchMock)
})

afterEach(() => {
  wrapper?.unmount()
  wrapper = null
  vi.unstubAllGlobals()
})

function mountPanel(showMeOffers = true) {
  wrapper = mount(TutorPanel, {
    props: {
      organSlug: 'heart',
      organName: 'Heart',
      viewerActions: true,
      showMeOffers,
      structureId: 4,
    },
    attachTo: document.body,
  })
  return wrapper
}

async function ask(panel: VueWrapper, question: string): Promise<void> {
  await panel.get('input[type="text"]').setValue(question)
  await panel.get('form').trigger('submit')
  await flushPromises()
}

async function finishMatch(): Promise<void> {
  releaseMatch?.()
  releaseMatch = () => undefined
  await flushPromises()
}

describe('TutorPanel show-me offers', () => {
  it('shows the normal reply first, then a Watch chip; nothing plays until it is pressed', async () => {
    offer = OFFER
    const panel = mountPanel()

    await ask(panel, 'Show me how oxygenated blood travels')

    // The reply did not wait for the match.
    expect(panel.text()).toContain('Blood leaves the left ventricle through the aorta.')
    expect(panel.find('[data-show-me-row]').exists()).toBe(false)
    expect(fetchMock.mock.calls[0]?.[0]).toBe('/api/v1/ai/tutor/ask')
    const match = fetchMock.mock.calls[1]
    expect(match?.[0]).toBe('/api/v1/show-me/match')
    expect(JSON.parse(String((match?.[1] as RequestInit).body))).toEqual({
      query: 'Show me how oxygenated blood travels',
      organ_slug: 'heart',
      structure_id: 4,
    })

    await finishMatch()
    const chip = panel.get('[data-show-me-offer="demonstration"]')
    expect(chip.text()).toBe('Watch: Systemic circulation')
    expect(panel.emitted('show-me')).toBeUndefined()

    await chip.trigger('click')
    expect(panel.emitted('show-me')).toEqual([[OFFER]])
  })

  it('shows no chip for an ordinary question, or when the match fails', async () => {
    const panel = mountPanel()

    await ask(panel, 'What is the aorta?')
    await finishMatch()
    expect(panel.find('[data-show-me-row]').exists()).toBe(false)
    expect(panel.text()).toContain('Blood leaves the left ventricle')

    matchFails = true
    offer = OFFER
    await ask(panel, 'Show me the blood flow')
    expect(panel.find('[data-show-me-row]').exists()).toBe(false)
  })

  it('clears the offer on the next question', async () => {
    offer = OFFER
    const panel = mountPanel()
    await ask(panel, 'Show me how oxygenated blood travels')
    await finishMatch()
    expect(panel.find('[data-show-me-row]').exists()).toBe(true)

    offer = null
    await ask(panel, 'Thanks, and the aorta?')
    expect(panel.find('[data-show-me-row]').exists()).toBe(false)
  })

  it('never asks for an intent chip, or when the host has no demonstrations', async () => {
    offer = OFFER
    releaseMatch = () => undefined
    const panel = mountPanel(false)
    await ask(panel, 'Show me how oxygenated blood travels')

    expect(fetchMock.mock.calls.map((call) => call[0])).toEqual(['/api/v1/ai/tutor/ask'])

    const withOffers = mountPanel(true)
    fetchMock.mockClear()
    await (
      withOffers.vm as unknown as { askIntent: (intent: string, text: string) => Promise<void> }
    ).askIntent('function', 'Show me what this structure does')
    await flushPromises()
    expect(fetchMock.mock.calls.map((call) => call[0])).toEqual(['/api/v1/ai/tutor/ask'])
    panel.unmount()
  })
})
