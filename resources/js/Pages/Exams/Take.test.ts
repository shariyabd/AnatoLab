import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick } from 'vue'
import { mount } from '@vue/test-utils'
import { i18nPageProps } from '@/i18n/testing'
import Take from './Take.vue'
import { createOrgan, createStructure } from '@/anatomy/testing/fixtures'
import { lastFakeViewer, resetFakeViewers } from '@/testing/fakeAnatomyViewer'
import type { ExamSession } from '@/types/exams'

vi.mock('@/anatomy', async () => {
  const { createFakeAnatomyModule } = await import('@/testing/fakeAnatomyViewer')
  return createFakeAnatomyModule()
})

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

const LV = createStructure({ id: '7', name: 'Left Ventricle' })
const RA = createStructure({ id: '8', slug: 'right-atrium', name: 'Right Atrium' })

function session(overrides: Partial<ExamSession> = {}): ExamSession {
  return {
    id: 'abc-123',
    title: 'Heart exam',
    mode: 'exam',
    status: 'in_progress',
    passMark: 70,
    timeLimitSeconds: 600,
    startedAt: '2026-09-25T10:00:00Z',
    expiresAt: '2026-09-25T10:10:00Z',
    remainingSeconds: 600,
    proctored: false,
    questions: [
      {
        id: '11',
        type: 'mcq',
        question: 'Which chamber pumps blood into the aorta?',
        difficulty: 1,
        organSlug: 'heart',
        options: [
          { id: '101', label: 'Left ventricle', value: 'lv' },
          { id: '102', label: 'Right atrium', value: 'ra' },
        ],
      },
      {
        id: '12',
        type: 'spatial',
        question: 'Find the left ventricle.',
        difficulty: 2,
        organSlug: 'heart',
        options: [],
      },
    ],
    organs: { heart: createOrgan({ slug: 'heart', name: 'Heart', structures: [LV, RA] }) },
    answers: {},
    ...overrides,
  }
}

function stubFetch(body: unknown = { data: { recorded: true } }) {
  const fetcher = vi.fn((_url: string, _init?: RequestInit) =>
    Promise.resolve(new Response(JSON.stringify(body), { status: 200 })),
  )
  vi.stubGlobal('fetch', fetcher)

  return fetcher
}

async function settle(): Promise<void> {
  for (let i = 0; i < 6; i += 1) await Promise.resolve()
  await nextTick()
}

beforeEach(() => {
  resetFakeViewers()
})

afterEach(() => {
  vi.unstubAllGlobals()
  document.body.innerHTML = ''
})

describe('Exams/Take', () => {
  it('renders the MCQ, the timer and the navigator', () => {
    stubFetch()
    const page = mount(Take, { props: { session: session() }, attachTo: document.body })

    expect(page.text()).toContain('Which chamber pumps blood into the aorta?')
    expect(page.text()).toContain('Left ventricle')
    expect(page.find('[role="timer"]').text()).toContain('10:00')

    const tiles = page.findAll('nav[aria-label="Question navigator"] ol button')
    expect(tiles).toHaveLength(2)
    expect(tiles[0]?.attributes('aria-label')).toBe('Question 1, not answered, current')
    expect(tiles[0]?.attributes('aria-current')).toBe('step')

    page.unmount()
  })

  it('answers with the number keys and marks the tile answered', async () => {
    const fetcher = stubFetch()
    const page = mount(Take, { props: { session: session() }, attachTo: document.body })

    window.dispatchEvent(new KeyboardEvent('keydown', { key: '1' }))
    await settle()

    expect(fetcher).toHaveBeenCalledTimes(1)
    const [url, init] = fetcher.mock.calls[0]!
    expect(url).toBe('/api/v1/assessments/abc-123/answers')
    expect(JSON.parse(String(init?.body))).toMatchObject({
      question_id: 11,
      selected_option_id: 101,
    })

    const first = page.find('nav[aria-label="Question navigator"] ol button')
    expect(first.attributes('aria-label')).toContain('answered')
    expect(first.attributes('aria-label')).not.toContain('not answered')

    page.unmount()
  })

  it('moves with the arrow keys and flags with F', async () => {
    stubFetch()
    const page = mount(Take, { props: { session: session() }, attachTo: document.body })

    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight' }))
    await nextTick()
    expect(page.text()).toContain('Find the left ventricle.')

    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'f' }))
    await nextTick()
    const tiles = page.findAll('nav[aria-label="Question navigator"] ol button')
    expect(tiles[1]?.attributes('aria-label')).toContain('flagged')

    page.unmount()
  })

  it('puts the viewer in quiz mode and offers a visible structure list for spatial questions', async () => {
    const fetcher = stubFetch()
    const page = mount(Take, { props: { session: session() }, attachTo: document.body })

    expect(lastFakeViewer().options.initialMode).toBe('quiz')

    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight' }))
    await nextTick()

    const choice = page.findAll('fieldset button').find((b) => b.text().includes('Right Atrium'))
    expect(choice).toBeDefined()
    expect(choice?.element.closest('.sr-only')).toBeNull()

    await choice!.trigger('click')
    await settle()

    expect(JSON.parse(String(fetcher.mock.calls[0]?.[1]?.body))).toMatchObject({
      question_id: 12,
      selected_structure_id: 8,
    })

    page.unmount()
  })

  it('shows practice feedback with an explicit Continue — no auto-advance', async () => {
    stubFetch({
      data: {
        recorded: true,
        feedback: {
          wasCorrect: false,
          correctLabel: 'Left ventricle',
          explanation: 'It feeds the aorta.',
        },
      },
    })
    const page = mount(Take, {
      props: {
        session: session({ mode: 'practice', remainingSeconds: null, timeLimitSeconds: null }),
      },
      attachTo: document.body,
    })

    expect(page.find('[role="timer"]').exists()).toBe(false)

    await page.findAll('button[aria-pressed]')[1]!.trigger('click')
    await settle()

    expect(page.text()).toContain('Not quite')
    expect(page.text()).toContain('It feeds the aorta.')
    expect(page.text()).toContain('Which chamber pumps blood into the aorta?')

    const next = page.findAll('button').find((b) => b.text() === 'Continue')
    await next!.trigger('click')
    await nextTick()
    expect(page.text()).toContain('Find the left ventricle.')

    page.unmount()
  })

  it('opens the proctoring check before a proctored exam', async () => {
    stubFetch()
    const page = mount(Take, {
      props: { session: session({ proctored: true }) },
      attachTo: document.body,
    })
    await nextTick()

    expect(document.body.textContent).toContain('Before you begin')
    expect(document.body.textContent).toContain('No video or images are recorded')
    const begin = [...document.querySelectorAll('button')].find((b) =>
      b.textContent?.includes('Begin exam'),
    )
    expect(begin?.disabled).toBe(true)

    page.unmount()
  })

  it('holds the countdown until Begin, then starts the server clock', async () => {
    vi.useFakeTimers()
    const fetcher = stubFetch({
      data: session({ proctored: true, awaitingStart: false, remainingSeconds: 600 }),
    })
    const page = mount(Take, {
      props: {
        session: session({
          proctored: true,
          awaitingStart: true,
          expiresAt: null,
          remainingSeconds: 600,
        }),
      },
      attachTo: document.body,
    })
    await nextTick()

    // Twenty seconds reading the consent check: the clock has not moved.
    vi.advanceTimersByTime(20_000)
    await nextTick()
    expect(page.find('[role="timer"]').text()).toContain('10:00')
    expect(fetcher).not.toHaveBeenCalled()

    const consent = document.querySelector<HTMLButtonElement>('[role="switch"]')
    consent?.click()
    await nextTick()
    const begin = [...document.querySelectorAll('button')].find((b) =>
      b.textContent?.includes('Begin exam'),
    )
    begin?.click()
    await settle()
    await settle()

    const beginCall = fetcher.mock.calls.find(([url]) => url.endsWith('/begin'))
    expect(beginCall?.[0]).toBe('/api/v1/assessments/abc-123/begin')
    expect(beginCall?.[1]?.method).toBe('POST')

    vi.advanceTimersByTime(5_000)
    await nextTick()
    expect(page.find('[role="timer"]').text()).toContain('9:55')

    page.unmount()
    vi.useRealTimers()
  })

  it('sits the paper in Bangla: digits, labels and navigator names', () => {
    stubFetch()
    pageState.props = { ...i18nPageProps('bn') }
    const page = mount(Take, { props: { session: session() }, attachTo: document.body })

    expect(page.find('[role="timer"]').text()).toContain('১০:০০')
    expect(page.text()).toContain('প্রশ্ন ১ / ২')
    expect(page.text()).toContain('বহুনির্বাচনি')
    const tiles = page.findAll('nav[aria-label="প্রশ্নের তালিকা"] ol button')
    expect(tiles[0]?.attributes('aria-label')).toBe('প্রশ্ন ১, উত্তর দেওয়া হয়নি, বর্তমান')
    expect(page.text()).not.toMatch(/exams\.[a-z_.]+/)

    page.unmount()
  })
})
