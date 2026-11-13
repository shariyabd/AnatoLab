import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import Index from './Index.vue'
import { resetPracticeAvailability } from '@/composables/useTutorPractice'
import { i18nPageProps } from '@/i18n/testing'

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({
  usePage: () => page,
  Head: defineComponent({ render: () => null }),
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href }, this.$slots.default?.() as never)
    },
  }),
  router: { visit: vi.fn() },
}))

vi.mock('@/lib/sound', () => ({ playCue: vi.fn() }))
vi.mock('@/composables/useSound', () => ({
  useSound: () => ({
    play: vi.fn(),
    muted: { value: false },
    toggleMute: vi.fn(),
    setMuted: vi.fn(),
  }),
}))

const ORGANS = [
  { id: '1', slug: 'heart', name: 'Heart' },
  { id: '2', slug: 'lungs', name: 'Lungs' },
]

function respond(status: number, body: unknown): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

let routes: Record<string, () => Response>

beforeEach(() => {
  page.props = { ...i18nPageProps('en') }
  resetPracticeAvailability()
  Element.prototype.scrollIntoView = vi.fn()
  routes = {
    '/api/v1/anatomy/organs/heart': () =>
      respond(200, { data: { name: 'Heart', structures: [{ id: '7', name: 'Left ventricle' }] } }),
    '/api/v1/ai/agents': () => respond(404, {}),
    '/api/v1/ai/conversations': () =>
      respond(200, {
        data: [
          {
            id: 3,
            title: 'Why is the wall thick?',
            contextType: 'structure',
            contextId: 7,
            updatedAt: new Date().toISOString(),
          },
        ],
      }),
    '/api/v1/ai/conversations/3': () =>
      respond(200, {
        data: {
          id: 3,
          title: 'Why is the wall thick?',
          contextType: 'structure',
          contextId: 7,
          updatedAt: null,
          messages: [
            { id: 1, role: 'user', content: 'Why is the wall thick?', createdAt: null },
            {
              id: 2,
              role: 'assistant',
              content: 'It pumps to the **whole body**.',
              createdAt: null,
            },
          ],
        },
      }),
    '/api/v1/ai/study-plan': () =>
      respond(200, { data: { summary: '', focusAreas: [], steps: [] } }),
  }
  vi.stubGlobal(
    'fetch',
    vi.fn(async (url: string) => routes[url]?.() ?? respond(404, {})),
  )
})

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('Tutor workspace', () => {
  it('falls back to the four built-in agents when the roster endpoint is missing', async () => {
    const wrapper = mount(Index, { props: { organs: ORGANS } })
    await flushPromises()

    expect(wrapper.findAll('[data-agent]').map((card) => card.attributes('data-agent'))).toEqual([
      'tutor',
      'quizmaster',
      'coach',
      'examiner',
    ])
    wrapper.unmount()
  })

  it('lists past conversations and restores one into the chat', async () => {
    const wrapper = mount(Index, { props: { organs: ORGANS } })
    await flushPromises()

    const item = wrapper.findAll('button').find((b) => b.text().includes('Why is the wall thick?'))
    expect(item).toBeDefined()
    await item!.trigger('click')
    await flushPromises()

    expect(wrapper.findAll('[data-role="assistant"]')).toHaveLength(1)
    expect(wrapper.get('[data-role="assistant"] strong').text()).toBe('whole body')
    expect(wrapper.get('[data-context-chip]').text()).toContain('Left ventricle · Heart')
    wrapper.unmount()
  })

  it('shows an empty history state', async () => {
    routes['/api/v1/ai/conversations'] = () => respond(200, { data: [] })
    const wrapper = mount(Index, { props: { organs: ORGANS } })
    await flushPromises()

    expect(wrapper.text()).toContain('No conversations yet')
    wrapper.unmount()
  })
})

describe('Tutor workspace in Bangla (handover 19)', () => {
  it('renders the page, the fallback agents and the history in Bangla', async () => {
    page.props = { ...i18nPageProps('bn') }
    const wrapper = mount(Index, {
      props: {
        organs: [
          { id: '1', slug: 'heart', name: 'হৃৎপিণ্ড' },
          { id: '2', slug: 'lungs', name: 'ফুসফুস' },
        ],
      },
    })
    await flushPromises()

    const text = wrapper.text()
    expect(text).toContain('আপনার শারীরস্থান টিউটর')
    expect(text).toContain('প্রসঙ্গ')
    expect(text).toContain('সাম্প্রতিক কথোপকথন')
    expect(text).toContain('এইমাত্র')
    expect(wrapper.findAll('[data-agent] h3').map((heading) => heading.text())).toEqual([
      'টিউটর',
      'কুইজমাস্টার',
      'স্টাডি কোচ',
      'পরীক্ষক',
    ])
    expect(text).toContain('পুরো অঙ্গ')
    wrapper.unmount()
  })
})
