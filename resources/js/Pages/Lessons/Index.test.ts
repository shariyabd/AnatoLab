import { afterEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick } from 'vue'
import { mount } from '@vue/test-utils'
import Index from './Index.vue'
import { setTestLocale } from '@/Components/Lessons/testing/i18nPage'
import type { LessonCard } from '@/types/lessons'

/**
 * The lesson library (handover 18): grouped by body system, a "continue where
 * you left off" hero for the most recent unfinished lesson, and filters.
 */

const visit = vi.fn()

vi.mock('@inertiajs/vue3', async () => ({
  usePage: (await import('@/Components/Lessons/testing/i18nPage')).useTestPage,
  Head: defineComponent({ render: () => null }),
  Link: defineComponent({
    props: { href: { type: String, default: '' } },
    setup:
      (props, { slots }) =>
      () =>
        h('a', { href: props.href }, slots.default?.()),
  }),
  router: { visit: (...args: unknown[]) => visit(...args) },
}))

const CARDIO = { slug: 'cardiovascular', name: 'Cardiovascular system' }
const RESP = { slug: 'respiratory', name: 'Respiratory system' }

function card(overrides: Partial<LessonCard> & { id: string; title: string }): LessonCard {
  return {
    slug: overrides.id,
    description: null,
    objective: 'Learn.',
    difficulty: 'beginner',
    estimatedMinutes: 10,
    stepCount: 6,
    progress: null,
    organ: {
      slug: 'heart',
      name: 'Heart',
      accentColor: '#e3705a',
      thumbnailUrl: null,
      bodySystem: CARDIO,
    },
    ...overrides,
  }
}

const LESSONS: LessonCard[] = [
  card({
    id: 'a',
    title: 'Blood circulation',
    progress: {
      status: 'completed',
      progressPercent: 100,
      completedAt: 'x',
      updatedAt: '2026-09-20T10:00:00Z',
    },
  }),
  card({
    id: 'b',
    title: 'Chambers and valves',
    progress: {
      status: 'in_progress',
      progressPercent: 40,
      completedAt: null,
      updatedAt: '2026-09-21T10:00:00Z',
    },
  }),
  card({
    id: 'c',
    title: 'Airway to the lungs',
    progress: {
      status: 'in_progress',
      progressPercent: 70,
      completedAt: null,
      updatedAt: '2026-09-24T10:00:00Z',
    },
    organ: {
      slug: 'lungs',
      name: 'Lungs',
      accentColor: '#5a8de3',
      thumbnailUrl: '/images/organs/lungs.webp',
      bodySystem: RESP,
    },
  }),
]

function render(lessons: LessonCard[] = LESSONS) {
  return mount(Index, {
    props: {
      lessons,
      filters: { organ: null, system: null, difficulty: null },
      filterOptions: {
        organs: [],
        systems: [CARDIO, RESP],
        difficulties: ['beginner', 'intermediate'],
      },
    },
  })
}

describe('the lesson library', () => {
  it('groups the cards under their body system', () => {
    const page = render()
    const headings = page.findAll('h2').map((heading) => heading.text())

    expect(headings).toEqual(['Cardiovascular system', 'Respiratory system'])
  })

  it('offers to continue the most recently touched unfinished lesson', () => {
    const page = render()
    const hero = page.find('a[href="/lessons/c"]')

    expect(page.text()).toContain('Continue where you left off')
    expect(hero.exists()).toBe(true)
    expect(page.text()).toContain('70% through')
  })

  it('shows no continue card when nothing is in progress', () => {
    const page = render([LESSONS[0]!])

    expect(page.text()).not.toContain('Continue where you left off')
  })

  it("filters by the student's own progress without a server round trip", async () => {
    const page = render()

    const done = page.findAll('[role="radio"]').find((radio) => radio.text() === 'Done')
    await done?.trigger('click')
    await nextTick()

    const titles = page.findAll('h3').map((title) => title.text())
    expect(titles).toEqual(['Blood circulation'])
    expect(visit).not.toHaveBeenCalled()
  })

  it('asks the server for a body system filter, as a partial reload', async () => {
    const page = render()

    const respiratory = page
      .findAll('[role="radio"]')
      .find((radio) => radio.text() === 'Respiratory system')
    await respiratory?.trigger('click')

    expect(visit).toHaveBeenCalledWith(
      '/lessons',
      expect.objectContaining({ data: { system: 'respiratory' }, only: ['lessons', 'filters'] }),
    )
  })

  it('says so, with a way out, when nothing matches', () => {
    const page = mount(Index, {
      props: {
        lessons: [],
        filters: { organ: null, system: 'respiratory', difficulty: null },
        filterOptions: { organs: [], systems: [RESP], difficulties: [] },
      },
    })

    expect(page.text()).toContain('No lessons match those filters')
    expect(page.text()).toContain('Clear filters')
  })
})

describe('in Bangla (handover 19)', () => {
  afterEach(() => setTestLocale('en'))

  it('renders the library chrome in Bangla with Bangla digits', () => {
    setTestLocale('bn')
    const page = render()

    expect(page.text()).toContain('যেখানে থেমেছিলেন, সেখান থেকে শুরু করুন')
    expect(page.text()).toContain('৭০% সম্পন্ন')
    expect(page.text()).toContain('প্রাথমিক')
    expect(page.text()).toContain('১০ মিনিট')
    expect(page.text()).toContain('৬টি ধাপ')
    expect(page.text()).toContain('সব তন্ত্র')
    expect(page.text()).toContain('শুরু হয়নি')
    expect(page.text()).not.toMatch(/Continue|through|min\b|steps|Beginner/)
  })
})
