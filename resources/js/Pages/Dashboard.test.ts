import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import Dashboard from './Dashboard.vue'
import type { DashboardInsightsDto, ProgressDto } from '@/types/progress'

/*
| The redesigned dashboard (handover 18): the summary paints at once, the
| deferred insights tier shows skeletons, then its charts, and an error with a
| retry if it never arrives.
*/

const state = vi.hoisted(() => ({ loaded: false }))
const reload = vi.hoisted(() => vi.fn())
const pageLocale = vi.hoisted(() => ({ value: 'en' as 'en' | 'bn' }))

vi.mock('@inertiajs/vue3', async () => {
  const { i18nPageProps } = await import('@/i18n/testing')
  return {
    Head: defineComponent({ render: () => null }),
    Link: defineComponent({
      props: { href: { type: String, required: true } },
      render(this: { href: string; $slots: { default?: () => unknown } }) {
        return h('a', { href: this.href }, this.$slots.default?.() as never)
      },
    }),
    // Mirrors Inertia's <Deferred>: the fallback until the prop exists.
    Deferred: defineComponent({
      props: { data: { type: String, required: true } },
      setup(_, { slots }) {
        return () => (state.loaded ? slots.default?.() : slots.fallback?.())
      },
    }),
    usePage: () => ({
      props: { auth: { user: { name: 'Ada Lovelace' } }, ...i18nPageProps(pageLocale.value) },
    }),
    router: { visit: vi.fn(), reload },
  }
})

vi.mock('@/composables/useSound', () => ({
  useSound: () => ({
    play: vi.fn(),
    muted: { value: false },
    toggleMute: vi.fn(),
    setMuted: vi.fn(),
  }),
}))

const PROGRESS: ProgressDto = {
  overallScore: 62.4,
  systems: [
    {
      id: '1',
      slug: 'cardiovascular',
      name: 'Cardiovascular',
      score: 62.4,
      attempts: 10,
      correctAttempts: 7,
      coveredStructures: 3,
      totalStructures: 9,
      lastActivityAt: null,
    },
  ],
  strongest: null,
  needsPractice: null,
  lessonsCompleted: 2,
  quiz: { attempts: 10, correctAttempts: 7, accuracyPercent: 70 },
  gamification: {
    xp: 180,
    level: 2,
    xpIntoLevel: 80,
    xpForLevel: 300,
    streakDays: 4,
    achievements: [],
  },
  recentActivity: [
    {
      type: 'flashcard_reviewed',
      label: 'Reviewed a flashcard · Aorta',
      occurredAt: '2026-09-25T08:00:00Z',
    },
  ],
  recommendation: {
    organSlug: 'heart',
    organName: 'Heart',
    activity: 'quiz',
    activityLabel: 'Quiz',
    title: 'Heart quiz',
    href: '/quizzes/heart',
    reason: 'You are strong on function but need more practice identifying structures.',
    weakestFactor: 'coverage',
    score: 40,
  },
}

const INSIGHTS: DashboardInsightsDto = {
  activity: Array.from({ length: 82 }, (_, i) => ({ date: `d${i}`, count: i % 4 })),
  accuracy: Array.from({ length: 14 }, (_, i) => ({
    date: `2026-09-${String(12 + i).padStart(2, '0')}`,
    attempts: i % 2 ? 4 : 0,
    correct: i % 2 ? 3 : 0,
  })),
  weakStructures: [
    {
      id: '5',
      name: 'Aorta',
      organSlug: 'heart',
      organName: 'Heart',
      score: 18,
      attempts: 4,
      correctAttempts: 1,
      inDeck: false,
      exploreHref: '/explore/heart?structure=5',
      tutorHref: '/tutor?organ=heart&structure=5',
    },
  ],
  achievements: [
    {
      slug: 'flash-fluent',
      name: 'Flash Fluent',
      description: 'Reviewed fifty flashcards.',
      icon: 'cards',
      earned: false,
      earnedAt: null,
      progress: { current: 12, target: 50, percent: 24 },
    },
  ],
  flashcards: { due: 3, total: 8, reviewedToday: 2, nextDueAt: null },
}

const STUDY_PLAN = {
  summary: 'Spend ten minutes on the heart today.',
  focusAreas: [
    {
      organSlug: 'heart',
      structureId: 5,
      name: 'Aorta',
      reason: 'Missed twice',
      masteryPercent: 18,
    },
  ],
  steps: [{ kind: 'review', title: 'Review your cards', detail: '3 due', href: '/review' }],
  source: 'offline',
}

beforeEach(() => {
  vi.useFakeTimers()
  reload.mockClear()
  state.loaded = false
  pageLocale.value = 'en'
  // The Study Coach card loads itself from POST /api/v1/ai/study-plan.
  vi.stubGlobal(
    'fetch',
    vi.fn(
      async () =>
        new Response(JSON.stringify({ data: STUDY_PLAN }), {
          status: 200,
          headers: { 'Content-Type': 'application/json' },
        }),
    ),
  )
})

afterEach(() => {
  vi.useRealTimers()
  vi.unstubAllGlobals()
})

describe('Dashboard', () => {
  it('paints the hero, KPIs and recommendation from the summary straight away', () => {
    const wrapper = mount(Dashboard, { props: { progress: PROGRESS } })

    expect(wrapper.text()).toContain('Ada')
    expect(wrapper.text()).toContain('4-day streak')
    expect(wrapper.text()).toContain('62%')
    expect(wrapper.text()).toContain('70%')
    expect(wrapper.text()).toContain('Heart quiz')
    expect(wrapper.find('[aria-label^="Level 2"]').exists()).toBe(true)
    expect(wrapper.find('[data-slot="dashboard-integration"]').exists()).toBe(true)
    // Deferred tier still loading.
    expect(wrapper.find('[aria-busy="true"]').exists()).toBe(true)
  })

  it('renders the insights tier once the deferred prop arrives', () => {
    state.loaded = true
    const wrapper = mount(Dashboard, { props: { progress: PROGRESS, insights: INSIGHTS } })

    expect(wrapper.text()).toContain('3 due now')
    expect(wrapper.text()).toContain('Aorta')
    expect(wrapper.text()).toContain('Flash Fluent')
    expect(wrapper.text()).toContain('12 / 50')
    expect(wrapper.findAll('rect').length).toBe(82)

    const explore = wrapper.findAll('a').find((a) => a.text().includes('Explore'))
    expect(explore?.attributes('href')).toBe('/explore/heart?structure=5')
  })

  it('turns endless skeletons into an error with a retry', async () => {
    const wrapper = mount(Dashboard, { props: { progress: PROGRESS } })

    vi.advanceTimersByTime(16_000)
    await flushPromises()

    expect(wrapper.text()).toContain('Your charts did not load')

    await wrapper
      .findAll('button')
      .find((b) => b.text().includes('Try again'))
      ?.trigger('click')

    expect(reload).toHaveBeenCalledWith(expect.objectContaining({ only: ['insights'] }))
  })

  it('shows the study plan and the last exams in the integration row', async () => {
    const wrapper = mount(Dashboard, {
      props: {
        progress: PROGRESS,
        recentExams: [
          {
            id: 'aaa',
            title: 'Heart exam',
            mode: 'exam',
            status: 'submitted',
            percent: 85,
            passed: true,
            submittedAt: '2026-09-20T10:00:00Z',
            questionCount: 10,
          },
          {
            id: 'bbb',
            title: 'Lungs practice',
            mode: 'practice',
            status: 'in_progress',
            percent: null,
            passed: null,
            submittedAt: null,
            questionCount: 8,
          },
        ],
      },
    })
    await flushPromises()

    const slot = wrapper.get('[data-slot="dashboard-integration"]')
    expect(slot.find('[data-study-plan]').exists()).toBe(true)
    expect(slot.text()).toContain('Spend ten minutes on the heart today.')
    expect(slot.text()).toContain('Heart exam')
    expect(slot.text()).toContain('Passed')
    expect(slot.find('a[href="/exams/aaa/result"]').exists()).toBe(true)
    expect(slot.find('a[href="/exams/bbb"]').exists()).toBe(true)
  })

  it('offers the exam hub when there are no exams yet', () => {
    const wrapper = mount(Dashboard, { props: { progress: PROGRESS } })

    expect(wrapper.text()).toContain('No exams yet')
    expect(wrapper.find('[data-recent-exams] a[href="/exams"]').exists()).toBe(true)
  })

  it('renders the whole page in Bangla, with Bangla digits', () => {
    pageLocale.value = 'bn'
    state.loaded = true
    // The server sends enum labels already localised (RecommendedActivity::label()).
    const progress: ProgressDto = {
      ...PROGRESS,
      recommendation: { ...PROGRESS.recommendation!, activityLabel: 'কুইজ' },
    }
    const wrapper = mount(Dashboard, { props: { progress, insights: INSIGHTS } })
    const text = wrapper.text()

    expect(text).toContain('টানা ৪ দিন')
    expect(text).toContain('৬২%')
    expect(text).toContain('শেখা চালিয়ে যান')
    expect(text).toContain('এখন ৩টি কার্ড বাকি')
    expect(text).toContain('১২ / ৫০')
    expect(text).toContain('এখনো কোনো পরীক্ষা নেই')
    expect(text).toContain('কুইজ শুরু করুন')
    expect(wrapper.find('[aria-label^="স্তর ২"]').exists()).toBe(true)
    // No English UI copy left over (content in the fixture is English on purpose).
    for (const phrase of [
      'Continue learning',
      'Weak spots',
      'Achievements',
      'System mastery',
      'Recent activity',
      'due now',
    ]) {
      expect(text).not.toContain(phrase)
    }
  })

  it('names a new student in the first-run guide, in either language', () => {
    const fresh: ProgressDto = {
      ...PROGRESS,
      lessonsCompleted: 0,
      quiz: { attempts: 0, correctAttempts: 0, accuracyPercent: 0 },
      recentActivity: [],
    }
    expect(mount(Dashboard, { props: { progress: fresh } }).text()).toContain(
      'Ada Lovelace, here is where to start',
    )

    pageLocale.value = 'bn'
    const bn = mount(Dashboard, { props: { progress: fresh } }).text()
    expect(bn).toContain('Ada Lovelace, এখান থেকে শুরু করুন')
    expect(bn).toContain('১ · এখান থেকে শুরু')
  })
})
