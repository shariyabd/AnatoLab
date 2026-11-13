import { afterEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import AccuracyTrend from './AccuracyTrend.vue'
import AchievementGrid from './AchievementGrid.vue'
import ActivityHeatmap from './ActivityHeatmap.vue'
import type { AchievementStatusDto } from '@/types/progress'

const pageLocale = vi.hoisted(() => ({ value: 'en' as 'en' | 'bn' }))

vi.mock('@inertiajs/vue3', async () => {
  const { i18nPageProps } = await import('@/i18n/testing')
  return {
    Link: defineComponent({
      props: { href: { type: String, required: true } },
      render(this: { href: string; $slots: { default?: () => unknown } }) {
        return h('a', { href: this.href }, this.$slots.default?.() as never)
      },
    }),
    usePage: () => ({ props: i18nPageProps(pageLocale.value) }),
    router: { visit: vi.fn() },
  }
})

afterEach(() => {
  pageLocale.value = 'en'
})

const days = Array.from({ length: 14 }, (_, i) => ({
  date: `2026-09-${String(12 + i).padStart(2, '0')}`,
  count: i % 3,
}))

describe('ActivityHeatmap', () => {
  it('draws one cell per day and offers the same data as a table', async () => {
    const wrapper = mount(ActivityHeatmap, { props: { days } })

    expect(wrapper.findAll('rect')).toHaveLength(14)
    expect(wrapper.text()).toContain('9 active days')

    await wrapper.get('button').trigger('click')

    expect(wrapper.find('svg').exists()).toBe(false)
    expect(wrapper.findAll('tbody tr')).toHaveLength(14)
  })
})

describe('AccuracyTrend', () => {
  it('plots only the days with answers', () => {
    const wrapper = mount(AccuracyTrend, {
      props: {
        days: [
          { date: '2026-09-24', attempts: 4, correct: 3 },
          { date: '2026-09-25', attempts: 0, correct: 0 },
        ],
      },
    })

    expect(wrapper.text()).toContain('75%')
    // One marker + one hit target for the single answered day.
    expect(wrapper.findAll('circle')).toHaveLength(2)
  })

  it('shows an empty state instead of a flat zero line', () => {
    const wrapper = mount(AccuracyTrend, {
      props: { days: [{ date: '2026-09-25', attempts: 0, correct: 0 }] },
    })

    expect(wrapper.find('svg').exists()).toBe(false)
    expect(wrapper.text()).toContain('Take a quiz')
  })
})

describe('AchievementGrid', () => {
  const badges: AchievementStatusDto[] = [
    {
      slug: 'first-look',
      name: 'First Look',
      description: 'Explored a structure.',
      icon: 'eye',
      earned: true,
      earnedAt: '2026-09-20T10:00:00Z',
      progress: { current: 1, target: 1, percent: 100 },
    },
    {
      slug: 'flash-fluent',
      name: 'Flash Fluent',
      description: 'Reviewed fifty flashcards.',
      icon: 'cards',
      earned: false,
      earnedAt: null,
      progress: { current: 12, target: 50, percent: 24 },
    },
    {
      slug: 'broken',
      name: 'Broken',
      description: 'Unwinnable.',
      icon: 'star',
      earned: false,
      earnedAt: null,
      progress: null,
    },
  ]

  it('shows earned and locked badges, with progress toward the locked ones', () => {
    const wrapper = mount(AchievementGrid, { props: { achievements: badges } })

    expect(wrapper.text()).toContain('1 of 3 earned')
    expect(wrapper.findAll('[data-earned="true"]')).toHaveLength(1)
    expect(wrapper.findAll('[data-earned="false"]')).toHaveLength(2)
    expect(wrapper.text()).toContain('12 / 50')

    const bars = wrapper.findAll('[role="progressbar"]')
    expect(bars).toHaveLength(1)
    expect(bars[0]?.attributes('aria-valuenow')).toBe('12')
  })
})

describe('in Bangla', () => {
  it('labels the charts in Bangla with Bangla digits and weekdays', async () => {
    pageLocale.value = 'bn'
    const heatmap = mount(ActivityHeatmap, { props: { days } })

    expect(heatmap.text()).toContain('৯ দিন সক্রিয়')
    expect(heatmap.text()).toContain('সোম')
    expect(heatmap.text()).not.toMatch(/Mon|active|Less/)

    const trend = mount(AccuracyTrend, {
      props: { days: [{ date: '2026-09-24', attempts: 4, correct: 3 }] },
    })
    expect(trend.text()).toContain('৪টি উত্তরের ৭৫% সঠিক')
    expect(trend.text()).toContain('টেবিল আকারে দেখান')

    await trend.get('button').trigger('click')
    expect(trend.get('th').text()).toBe('দিন')
  })

  it('counts badges in Bangla', () => {
    pageLocale.value = 'bn'
    const grid = mount(AchievementGrid, {
      props: {
        achievements: [
          {
            slug: 'flash-fluent',
            name: 'Flash Fluent',
            description: 'x',
            icon: 'cards',
            earned: false,
            earnedAt: null,
            progress: { current: 12, target: 50, percent: 24 },
          },
        ],
      },
    })

    expect(grid.text()).toContain('১টির মধ্যে ০টি অর্জিত')
    expect(grid.text()).toContain('১২ / ৫০')
  })
})
