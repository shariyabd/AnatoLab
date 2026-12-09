import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { flushPromises, mount, type VueWrapper } from '@vue/test-utils'
import TutorPanel from './TutorPanel.vue'
import { i18nPageProps } from '@/i18n/testing'

/** Handover 22, phase 4: the panel sends tapped questions with their context. */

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

let fetchMock: ReturnType<typeof vi.fn>
let wrapper: VueWrapper | null = null

beforeEach(() => {
  page.props = { ...i18nPageProps('en') }
  vi.stubGlobal(
    'matchMedia',
    vi.fn(() => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() })),
  )
  fetchMock = vi.fn(
    async () =>
      new Response(
        JSON.stringify({
          data: {
            answer: 'An answer.',
            followUpQuestions: [],
            sources: [],
            sourceNote: null,
            conversationId: 1,
            source: 'offline',
          },
        }),
        { status: 200, headers: { 'Content-Type': 'application/json' } },
      ),
  )
  vi.stubGlobal('fetch', fetchMock)
})

afterEach(() => {
  wrapper?.unmount()
  wrapper = null
  vi.unstubAllGlobals()
})

function sentBody(call = 0): Record<string, unknown> {
  const init = fetchMock.mock.calls[call]?.[1] as RequestInit
  return JSON.parse(String(init.body)) as Record<string, unknown>
}

const VIEW = {
  nearest_preset: 'anterior',
  isolated: false,
  layer: 'solid',
  cross_section: false,
} as const

describe('TutorPanel point-and-ask', () => {
  it('sends a pending question once, with its intent, lesson and view', async () => {
    const question = { intent: 'function', text: 'What does this structure do?' } as const
    wrapper = mount(TutorPanel, {
      props: {
        organSlug: 'heart',
        structureId: 12,
        lessonSlug: 'heart-basics',
        viewContext: () => VIEW,
        pendingQuestion: question,
      },
    })
    await flushPromises()

    expect(fetchMock).toHaveBeenCalledTimes(1)
    expect(fetchMock.mock.calls[0]?.[0]).toBe('/api/v1/ai/tutor/ask')
    expect(sentBody()).toMatchObject({
      question: 'What does this structure do?',
      structureId: 12,
      intent: 'function',
      lesson_slug: 'heart-basics',
      view: VIEW,
    })
    expect(wrapper.text()).toContain('What does this structure do?')

    // The same object again is not a new question; a new object is.
    await wrapper.setProps({ pendingQuestion: question })
    await flushPromises()
    expect(fetchMock).toHaveBeenCalledTimes(1)

    await wrapper.setProps({ pendingQuestion: { ...question } })
    await flushPromises()
    expect(fetchMock).toHaveBeenCalledTimes(2)
  })

  it('sends a typed question with no intent, and an old host sends nothing new', async () => {
    wrapper = mount(TutorPanel, { props: { organSlug: 'heart' } })
    await wrapper.get('input[type="text"]').setValue('Where is it?')
    await wrapper.get('form').trigger('submit')
    await flushPromises()

    const body = sentBody()
    expect(body.question).toBe('Where is it?')
    expect(body).not.toHaveProperty('intent')
    expect(body).not.toHaveProperty('lesson_slug')
    expect(body).not.toHaveProperty('view')
  })
})
