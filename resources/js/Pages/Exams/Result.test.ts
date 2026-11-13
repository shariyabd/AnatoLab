import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick } from 'vue'
import { mount } from '@vue/test-utils'
import { i18nPageProps } from '@/i18n/testing'
import Result from './Result.vue'
import type { ExamResult } from '@/types/exams'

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

const RESULT: ExamResult = {
  id: 'abc-123',
  title: 'Heart exam',
  mode: 'exam',
  score: 8,
  maxScore: 10,
  percent: 80,
  passed: true,
  passMark: 70,
  durationSeconds: 372,
  byOrgan: [{ slug: 'heart', name: 'Heart', correct: 8, total: 10, percent: 80 }],
  weakStructures: [{ id: '7', name: 'Left Ventricle', organSlug: 'heart', missed: 2 }],
  integrity: { eventCount: 2, byType: { tab_hidden: 2 }, flagged: false },
  review: [
    {
      questionId: '11',
      question: 'Which chamber pumps blood into the aorta?',
      type: 'mcq',
      yourAnswer: 'Right atrium',
      correctLabel: 'Left ventricle',
      wasCorrect: false,
      explanation: 'The left ventricle feeds the aorta.',
    },
    {
      questionId: '12',
      question: 'Find the mitral valve.',
      type: 'spatial',
      yourAnswer: 'Mitral valve',
      correctLabel: 'Mitral valve',
      wasCorrect: true,
      explanation: null,
    },
  ],
  certificate: { code: 'ANL-7Q2X', url: '/certificates/ANL-7Q2X' },
}

function stubFetch(handler: (url: string) => Response) {
  const fetcher = vi.fn((url: string) => Promise.resolve(handler(url)))
  vi.stubGlobal('fetch', fetcher)

  return fetcher
}

async function settle(): Promise<void> {
  for (let i = 0; i < 8; i += 1) await Promise.resolve()
  await nextTick()
}

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('Exams/Result', () => {
  it('renders the score, the breakdown and the full review', async () => {
    stubFetch(() => new Response('{}', { status: 404 }))
    const page = mount(Result, { props: { result: RESULT } })

    expect(page.find('[role="progressbar"]').attributes('aria-valuenow')).toBe('80')
    expect(page.text()).toContain('Passed')
    expect(page.text()).toContain('6m 12s')
    expect(page.text()).toContain('Which chamber pumps blood into the aorta?')
    expect(page.text()).toContain('Right atrium')
    expect(page.text()).toContain('Left ventricle')
    expect(page.text()).toContain('The left ventricle feeds the aorta.')
    expect(page.text()).toContain('Left the tab')
    expect(page.find('a[href="/certificates/ANL-7Q2X"]').exists()).toBe(true)
    expect(page.find('a[href="/explore/heart?structure=7"]').exists()).toBe(true)

    await settle()
  })

  it('hides the debrief card when the endpoint is missing', async () => {
    const fetcher = stubFetch(() => new Response('{}', { status: 404 }))
    const page = mount(Result, { props: { result: RESULT } })

    expect(page.text()).toContain('Examiner’s debrief')
    await settle()

    expect(fetcher).toHaveBeenCalledWith('/api/v1/assessments/abc-123/debrief', expect.anything())
    expect(page.text()).not.toContain('Examiner’s debrief')
  })

  it('shows the debrief once it arrives', async () => {
    stubFetch(
      () =>
        new Response(
          JSON.stringify({
            data: {
              summary: 'Strong on chambers, shaky on valves.',
              strengths: ['Chambers'],
              focus: ['Valves'],
              nextSteps: [{ title: 'Review the heart', href: '/explore/heart' }],
            },
          }),
          { status: 200 },
        ),
    )
    const page = mount(Result, { props: { result: RESULT } })
    await settle()

    expect(page.text()).toContain('Strong on chambers, shaky on valves.')
    expect(page.text()).toContain('Review the heart')
  })

  it('adds a weak structure to flashcards, and hides the action if the endpoint 404s', async () => {
    let flashcardsStatus = 201
    const fetcher = stubFetch((url) =>
      url.includes('flashcards')
        ? new Response('{"data":{}}', { status: flashcardsStatus })
        : new Response('{}', { status: 500 }),
    )
    const page = mount(Result, { props: { result: RESULT } })
    await settle()

    const add = () => page.findAll('button').find((b) => b.text().includes('flashcards'))
    await add()!.trigger('click')
    await settle()

    const call = fetcher.mock.calls.find(([url]) => url === '/api/v1/flashcards') as
      [string, RequestInit] | undefined
    expect(JSON.parse(String(call?.[1].body))).toEqual({ structure_id: 7 })
    expect(add()?.text()).toContain('In flashcards')

    // A build without the flashcards lane: the button disappears rather than failing.
    flashcardsStatus = 404
    const second = mount(Result, { props: { result: RESULT } })
    await settle()
    await second
      .findAll('button')
      .find((b) => b.text().includes('flashcards'))!
      .trigger('click')
    await settle()
    expect(second.findAll('button').some((b) => b.text().includes('flashcards'))).toBe(false)
  })

  it('renders an empty state when nothing was missed', () => {
    stubFetch(() => new Response('{}', { status: 404 }))
    const page = mount(Result, {
      props: { result: { ...RESULT, weakStructures: [], certificate: null } },
    })

    expect(page.text()).toContain('No weak spots')
    expect(page.text()).toContain('Certificates are issued')
  })

  it('reads the result in Bangla, with Bangla digits', async () => {
    stubFetch(() => new Response('', { status: 404 }))
    pageState.props = { ...i18nPageProps('bn') }
    const page = mount(Result, { props: { result: RESULT } })
    await settle()
    const text = page.text()

    expect(text).toContain('চমৎকার হয়েছে।')
    expect(text).toContain('৮০%')
    expect(text).toContain('১০-এর মধ্যে ৮ নম্বর')
    expect(text).toContain('৬ মি ১২ সে')
    expect(text).toContain('২ বার ভুল')
    expect(text).toContain('২টি সততা-সংক্রান্ত ঘটনা')
    expect(text).not.toMatch(/exams\.[a-z_.]+/)
  })
})
