import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick } from 'vue'
import { mount } from '@vue/test-utils'
import { i18nPageProps } from '@/i18n/testing'
import { router } from '@inertiajs/vue3'
import Index from './Index.vue'
import type { ExamScopes, HistoryItem } from '@/types/exams'

const pageState = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({
  usePage: () => pageState,
  Head: defineComponent({ render: () => null }),
  Link: defineComponent({
    props: { href: { type: String, default: '' } },
    setup:
      (props, { slots }) =>
      () =>
        h('a', { href: props.href }, slots.default?.()),
  }),
  router: { visit: vi.fn() },
}))

beforeEach(() => {
  pageState.props = { ...i18nPageProps() }
})

const SCOPES: ExamScopes = {
  organs: [
    {
      slug: 'heart',
      name: 'Heart',
      system: { slug: 'cardiovascular', name: 'Cardiovascular' },
      questionCount: 24,
      thumbnailUrl: '/images/organs/heart.webp',
      accentColor: '#e3705a',
    },
  ],
  systems: [{ slug: 'cardiovascular', name: 'Cardiovascular', organCount: 1, questionCount: 24 }],
}

const HISTORY: HistoryItem[] = [
  {
    id: 'abc-123',
    title: 'Heart exam',
    mode: 'exam',
    status: 'submitted',
    percent: 82,
    passed: true,
    submittedAt: '2026-09-20T10:00:00Z',
    questionCount: 20,
  },
]

const STATS = { taken: 1, passed: 1, averagePercent: 82, certificates: 1 }

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('Exams/Index', () => {
  it('renders the builder, the stats and the history', () => {
    const page = mount(Index, { props: { scopes: SCOPES, history: HISTORY, stats: STATS } })

    expect(page.text()).toContain('Exams & practice')
    expect(page.find('img[src="/images/organs/heart.webp"]').exists()).toBe(true)
    expect(page.text()).toContain('82%')
    expect(page.find('a[href="/exams/abc-123/result"]').exists()).toBe(true)
  })

  it('starts a session and visits it', async () => {
    const fetcher = vi.fn(() =>
      Promise.resolve(new Response(JSON.stringify({ data: { id: 'new-1' } }), { status: 201 })),
    )
    vi.stubGlobal('fetch', fetcher)
    const page = mount(Index, { props: { scopes: SCOPES, history: [], stats: STATS } })

    await page
      .findAll('button')
      .find((b) => b.text() === 'Start practice')!
      .trigger('click')
    for (let i = 0; i < 6; i += 1) await Promise.resolve()
    await nextTick()

    expect(fetcher).toHaveBeenCalledTimes(1)
    expect(router.visit).toHaveBeenCalledWith('/exams/new-1', expect.anything())
    expect(page.text()).toContain('No sessions yet')
  })

  it('shows an empty state when the bank has no questions', () => {
    const page = mount(Index, {
      props: { scopes: { organs: [], systems: [] }, history: [], stats: STATS },
    })

    expect(page.text()).toContain('No questions yet')
  })

  it('builds the page in Bangla with Bangla digits and no raw keys', () => {
    pageState.props = { ...i18nPageProps('bn') }
    const page = mount(Index, { props: { scopes: SCOPES, history: HISTORY, stats: STATS } })
    const text = page.text()

    expect(text).toContain('পরীক্ষা ও অনুশীলন')
    expect(text).toContain('অনুশীলন শুরু করুন')
    expect(text).toContain('৮২%')
    expect(text).toContain('২৪টি প্রশ্ন')
    expect(text).toContain('৭০%')
    expect(text).not.toMatch(/exams\.[a-z_.]+/)
  })

  it('translates a client-side start failure', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(() => Promise.reject(new TypeError('offline'))),
    )
    pageState.props = { ...i18nPageProps('bn') }
    const page = mount(Index, { props: { scopes: SCOPES, history: [], stats: STATS } })

    await page
      .findAll('button')
      .find((b) => b.text() === 'অনুশীলন শুরু করুন')!
      .trigger('click')
    for (let i = 0; i < 6; i += 1) await Promise.resolve()
    await nextTick()

    expect(page.find('[role="alert"]').text()).toContain('সার্ভারের সঙ্গে যোগাযোগ করা গেল না')
  })
})
