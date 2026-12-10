import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount, type VueWrapper } from '@vue/test-utils'
import Show from './Show.vue'
import { createOrgan, createStructure } from '@/anatomy/testing/fixtures'
import {
  lastFakeViewer,
  resetFakeViewers,
  type FakeAnatomyViewer,
} from '@/testing/fakeAnatomyViewer'
import type { ExamSession } from '@/types/exams'
import type { TourDto, TourProgressDto } from '@/types/tours'

/**
 * Handover 31, phase 5: the tour page — stops in order, health skipped,
 * resume, the tutor drawer, the check and completion. Fake fetch and the
 * fake viewer; no network, no WebGL.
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
    createStructure({ id: 'str_ra', slug: 'right-atrium', name: 'Right atrium' }),
  ],
})
const LV = HEART.structures[0]!.id

const NONE: TourProgressDto = {
  status: null,
  currentStopKey: null,
  completedStopKeys: [],
  assessmentSessionId: null,
  completedAt: null,
}

function tour(progress: TourProgressDto = NONE): TourDto {
  return {
    slug: 'heart-in-five-minutes',
    title: 'The heart in five minutes',
    summary: null,
    organSlug: 'heart',
    estimatedSeconds: 135,
    stopCount: 3,
    progress,
    stops: [
      {
        key: 'chambers',
        kind: 'structures',
        title: 'Chambers',
        estimatedSeconds: 55,
        available: true,
        script: {
          title: 'Chambers',
          steps: [
            {
              kind: 'action',
              text: 'The right atrium collects blood.',
              organSlug: 'heart',
              actions: [
                { type: 'clear' },
                { type: 'highlight', structureIds: ['str_ra'], tone: 'primary' },
                { type: 'focus', structureId: 'str_ra' },
              ],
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
          ],
        },
      },
      {
        key: 'health',
        kind: 'health',
        title: 'Common health concepts',
        estimatedSeconds: 25,
        available: false,
        script: null,
      },
      {
        key: 'function',
        kind: 'story',
        title: 'Heart function',
        estimatedSeconds: 35,
        available: true,
        script: {
          title: 'Heart function',
          steps: [{ kind: 'explain', text: 'The heart is two pumps.', organSlug: 'heart' }],
        },
      },
      {
        key: 'check',
        kind: 'assessment',
        title: 'Short check',
        estimatedSeconds: 45,
        available: true,
        script: null,
        questionCount: 1,
      },
    ],
  }
}

const SESSION: ExamSession = {
  id: '11111111-2222-3333-4444-555555555555',
  title: 'Tour check: The heart in five minutes',
  mode: 'practice',
  status: 'in_progress',
  passMark: 70,
  timeLimitSeconds: null,
  startedAt: '2026-12-10T00:00:00Z',
  expiresAt: null,
  remainingSeconds: null,
  proctored: false,
  questions: [
    {
      id: '7',
      type: 'mcq',
      question: 'How many chambers does the human heart have?',
      difficulty: 1,
      organSlug: 'heart',
      options: [
        { id: '70', label: 'Two', value: 'a' },
        { id: '71', label: 'Four', value: 'b' },
      ],
    },
  ],
  organs: { heart: HEART },
  answers: { '7': { answered: false, flagged: false } },
}

let fetchMock: ReturnType<typeof vi.fn>
let serverProgress: TourProgressDto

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
  target.orbitTo = () => Promise.resolve()
  target.clearTrace = () => viewer.calls.push('clearTrace')
  target.listAnimations = () => []
  target.tracePath = () => Promise.resolve()
  target.getCameraState = () => ({ position: [0, 0, 6], target: [0, 0, 0], zoom: 1 })
  target.setCameraState = () => Promise.resolve()
}

const tick = () => vi.advanceTimersByTimeAsync(0)

function mountPage(dto: TourDto = tour()): VueWrapper {
  const wrapper = mount(Show, { props: { tour: dto, organ: HEART }, attachTo: document.body })
  withPrimitives(lastFakeViewer())
  return wrapper
}

function bodies(url: string, method = 'PUT'): unknown[] {
  return fetchMock.mock.calls
    .filter(([called, init]) => called === url && (init as RequestInit).method === method)
    .map(([, init]) => JSON.parse(String((init as RequestInit).body)))
}

function railKeys(wrapper: VueWrapper): string[] {
  return wrapper.findAll('[data-tour-stop]').map((item) => item.attributes('data-tour-stop')!)
}

beforeEach(() => {
  vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'Date'] })
  resetFakeViewers()
  window.localStorage.clear()
  serverProgress = { ...NONE }
  vi.stubGlobal(
    'matchMedia',
    vi.fn(() => ({ matches: false, addEventListener: vi.fn(), removeEventListener: vi.fn() })),
  )
  fetchMock = vi.fn(async (url: string, init?: RequestInit) => {
    const body = init?.body ? JSON.parse(String(init.body)) : {}
    if (url === '/api/v1/tours/heart-in-five-minutes/progress') {
      if (body.event === 'start') {
        serverProgress = { ...serverProgress, status: 'in_progress', currentStopKey: 'chambers' }
      } else if (body.event === 'reached') {
        serverProgress = { ...serverProgress, status: 'in_progress', currentStopKey: body.stop_key }
      } else {
        serverProgress = {
          ...serverProgress,
          completedStopKeys: [...new Set([...serverProgress.completedStopKeys, body.stop_key])],
        }
      }
      return json({ data: serverProgress })
    }
    if (url === '/api/v1/tours/heart-in-five-minutes/assessment') return json({ data: SESSION })
    if (url === `/api/v1/assessments/${SESSION.id}/answers`) {
      return json({
        data: {
          recorded: true,
          feedback: { wasCorrect: true, correctLabel: 'Four', explanation: null },
        },
      })
    }
    if (url === `/api/v1/assessments/${SESSION.id}/submit`) {
      return json({ data: { id: SESSION.id, score: 1, maxScore: 1, percent: 100 } })
    }
    if (url === '/api/v1/tours/heart-in-five-minutes/complete') {
      return json({
        data: { ...serverProgress, status: 'completed', completedAt: '2026-12-10T00:05:00Z' },
      })
    }
    if (url === '/api/v1/ai/tutor/ask') {
      return json({
        data: {
          answer: 'The left ventricle has the thickest wall.',
          followUpQuestions: [],
          sources: [],
          sourceNote: null,
          conversationId: 3,
          source: 'offline',
          actions: [{ type: 'highlight', structureIds: [LV], tone: 'secondary' }],
        },
      })
    }
    throw new Error(`unexpected ${url}`)
  })
  vi.stubGlobal('fetch', fetchMock)
})

afterEach(() => {
  vi.useRealTimers()
  vi.unstubAllGlobals()
  document.body.replaceChildren()
})

describe('Tours/Show', () => {
  it('walks the available stops in order, waits for Continue, then runs the check and completes', async () => {
    const wrapper = mountPage()
    const viewer = lastFakeViewer()
    await tick()

    // Health is unavailable today: it is not on the rail at all.
    expect(railKeys(wrapper)).toEqual(['chambers', 'function', 'check'])
    expect(wrapper.text()).toContain('About 3 min')

    await wrapper.get('[data-tour-start]').trigger('click')
    await tick()
    await tick()

    expect(bodies('/api/v1/tours/heart-in-five-minutes/progress')[0]).toEqual({ event: 'start' })
    expect(wrapper.get('[data-caption]').text()).toContain('The right atrium collects blood.')
    expect(viewer.calls).toContain('highlightStructures:str_ra:primary')
    expect(wrapper.get('[aria-current="step"]').attributes('data-tour-stop')).toBe('chambers')

    await vi.advanceTimersByTimeAsync(60_000)

    // Ended: completed is recorded, and the rail offers the next stop. No auto-jump.
    expect(bodies('/api/v1/tours/heart-in-five-minutes/progress')).toContainEqual({
      event: 'completed',
      stop_key: 'chambers',
    })
    expect(wrapper.get('[data-tour-next]').text()).toContain('Next: Heart function · ~35 s')
    expect(wrapper.get('[aria-current="step"]').attributes('data-tour-stop')).toBe('chambers')
    expect(wrapper.get('[data-tour-stop="chambers"]').attributes('data-done')).toBe('true')

    await wrapper.get('[data-tour-continue]').trigger('click')
    await tick()
    expect(wrapper.get('[data-caption]').text()).toContain('The heart is two pumps.')

    await vi.advanceTimersByTimeAsync(60_000)
    await wrapper.get('[data-tour-continue]').trigger('click')
    await tick()
    await tick()

    // The check: the session comes from the tour API; the verdict from `answer`.
    expect(wrapper.find('[data-demonstration-overlay]').exists()).toBe(false)
    expect(wrapper.get('[data-tour-assessment]').text()).toContain(
      'How many chambers does the human heart have?',
    )
    await wrapper.get('[data-option-key="2"]').trigger('click')
    await tick()
    expect(bodies(`/api/v1/assessments/${SESSION.id}/answers`, 'POST')[0]).toMatchObject({
      question_id: 7,
      selected_option_id: 71,
    })

    const finish = wrapper
      .findAll('button')
      .find((button) => button.text().includes('Finish') || button.text().includes('See results'))
    await (finish ?? wrapper.get('.exam-feedback button')).trigger('click')
    await tick()
    await tick()
    await tick()

    expect(bodies(`/api/v1/assessments/${SESSION.id}/submit`, 'POST')).toHaveLength(1)
    expect(bodies('/api/v1/tours/heart-in-five-minutes/progress')).toContainEqual({
      event: 'completed',
      stop_key: 'check',
    })
    expect(bodies('/api/v1/tours/heart-in-five-minutes/complete', 'POST')).toHaveLength(1)
    expect(wrapper.get('[data-tour-finished]').text()).toContain('Tour complete')
    wrapper.unmount()
  })

  it('offers Resume after a reload and continues at the saved stop', async () => {
    serverProgress = {
      ...NONE,
      status: 'in_progress',
      currentStopKey: 'function',
      completedStopKeys: ['chambers'],
    }
    const wrapper = mountPage(tour(serverProgress))
    await tick()

    expect(wrapper.get('[data-tour-resume]').text()).toContain('You stopped at Heart function.')
    expect(wrapper.find('[data-tour-start]').exists()).toBe(false)
    expect(wrapper.get('[data-tour-stop="chambers"]').attributes('data-done')).toBe('true')

    await wrapper.get('[data-tour-resume-button]').trigger('click')
    await tick()

    expect(wrapper.get('[data-caption]').text()).toContain('The heart is two pumps.')
    expect(bodies('/api/v1/tours/heart-in-five-minutes/progress')).toContainEqual({
      event: 'reached',
      stop_key: 'function',
    })
    wrapper.unmount()
  })

  it('pauses for the tutor, runs its actions, and resumes the same stop on Back or Esc', async () => {
    const wrapper = mountPage()
    const viewer = lastFakeViewer()
    await tick()
    await wrapper.get('[data-tour-start]').trigger('click')
    await tick()
    await tick()
    await wrapper.get('[data-next]').trigger('click')
    await tick()
    expect(wrapper.get('[data-step-of]').text()).toBe('Step 2 of 2')

    await wrapper.get('[data-tour-ask-tutor]').trigger('click')
    await tick()

    expect(wrapper.get('[data-play-pause]').attributes('aria-label')).toBe('Play')
    const drawer = wrapper.get('[data-tour-drawer]')
    expect(drawer.attributes('role')).toBe('dialog')
    expect(drawer.classes()).toContain('tour-drawer-motion')
    expect(drawer.element.contains(document.activeElement)).toBe(true)

    await drawer.get('input[type="text"]').setValue('Which wall is thickest?')
    await drawer.get('form').trigger('submit')
    await tick()
    await tick()

    const ask = fetchMock.mock.calls.find(([url]) => url === '/api/v1/ai/tutor/ask')
    expect(JSON.parse(String((ask?.[1] as RequestInit).body))).toMatchObject({
      organSlug: 'heart',
      question: 'Which wall is thickest?',
    })
    expect(viewer.calls).toContain(`highlightStructures:${LV}:secondary`)

    viewer.calls.length = 0
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }))
    await tick()

    expect(wrapper.find('[data-tour-drawer]').exists()).toBe(false)
    expect(wrapper.get('[data-step-of]').text()).toBe('Step 2 of 2')
    expect(wrapper.get('[data-play-pause]').attributes('aria-label')).toBe('Pause')
    expect(viewer.calls).toContain(`highlightStructures:${LV}:primary`)
    expect(wrapper.get('[aria-current="step"]').attributes('data-tour-stop')).toBe('chambers')

    await wrapper.get('[data-tour-ask-tutor]').trigger('click')
    await tick()
    await wrapper.get('[data-tour-back]').trigger('click')
    await tick()
    expect(wrapper.find('[data-tour-drawer]').exists()).toBe(false)
    expect(wrapper.get('[data-play-pause]').attributes('aria-label')).toBe('Pause')
    wrapper.unmount()
  })

  it('drops the drawer transition under reduced motion', async () => {
    vi.stubGlobal(
      'matchMedia',
      vi.fn(() => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() })),
    )
    const wrapper = mountPage()
    await tick()
    await wrapper.get('[data-tour-start]').trigger('click')
    await tick()
    await wrapper.get('[data-tour-ask-tutor]').trigger('click')
    await tick()

    expect(wrapper.get('[data-tour-drawer]').classes()).not.toContain('tour-drawer-motion')
    wrapper.unmount()
  })

  it('reports a server refusal to complete instead of claiming success', async () => {
    const wrapper = mountPage(tour({ ...NONE, status: 'in_progress', currentStopKey: 'check' }))
    await tick()
    await wrapper.get('[data-tour-resume-button]').trigger('click')
    await tick()
    await tick()

    fetchMock.mockImplementation(async (url: string) =>
      url.endsWith('/complete')
        ? json({ message: 'nope', code: 'tours.errors.not_finished' }, 409)
        : url.endsWith('/submit')
          ? json({ data: { id: SESSION.id, score: 0, maxScore: 1, percent: 0 } })
          : url.endsWith('/answers')
            ? json({
                data: {
                  recorded: true,
                  feedback: { wasCorrect: false, correctLabel: 'Four', explanation: null },
                },
              })
            : json({ data: serverProgress }),
    )

    await wrapper.get('[data-option-key="1"]').trigger('click')
    await tick()
    await wrapper.get('.exam-feedback button').trigger('click')
    await tick()
    await tick()
    await tick()

    expect(wrapper.find('[data-tour-finished]').exists()).toBe(false)
    expect(wrapper.get('[data-tour-error]').text()).toBe(
      'Finish every stop and the check before completing the tour.',
    )
    wrapper.unmount()
  })
})
