import { beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import Index from './Index.vue'
import { i18nPageProps } from '@/i18n/testing'
import type { Paginated } from '@/types/admin'
import type { AdminHealthStatement } from '@/Components/Admin/Health/types'

/**
 * The health review table (handover 36): every row shows its review status in
 * words, its source inline, and links to the review page; filters are a URL
 * round trip.
 */
const router = vi.hoisted(() => ({ visit: vi.fn(), post: vi.fn() }))
const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({
  router,
  usePage: () => page,
  Head: defineComponent({ render: () => null }),
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href }, this.$slots.default?.() as never)
    },
  }),
}))

vi.mock('@/lib/sound', () => ({ playCue: vi.fn() }))

function paginate(data: AdminHealthStatement[]): Paginated<AdminHealthStatement> {
  return {
    data,
    links: { first: null, last: null, prev: null, next: null },
    meta: {
      current_page: 1,
      from: data.length > 0 ? 1 : null,
      to: data.length > 0 ? data.length : null,
      last_page: 1,
      per_page: 25,
      total: data.length,
    },
  }
}

const STATEMENT: AdminHealthStatement = {
  id: '7',
  key: 'fixture-key',
  body: 'Fixture statement body',
  approvedBody: null,
  nutritionRole: null,
  ageBand: 'all',
  regions: null,
  evidenceReference: 'section 1',
  contentVersion: 2,
  reviewStatus: 'in_review',
  reviewedAt: null,
  reviewNotes: null,
  topic: { id: '1', topic: 'healthy_habits', subjectType: 'organ', subjectKey: 'organ:3' },
  source: {
    id: '4',
    title: 'Fixture source title',
    publisher: 'Fixture Publisher',
    url: 'https://example.org/source',
    trustTier: 1,
  },
  updatedAt: null,
}

const OPTIONS = {
  organs: [{ id: '3', name: 'Heart' }],
  statuses: [
    { value: 'draft', label: 'Draft' },
    { value: 'in_review', label: 'In review' },
  ],
  topics: [{ value: 'healthy_habits', label: 'Healthy habits' }],
}

function mountIndex(data: AdminHealthStatement[]) {
  return mount(Index, {
    props: {
      statements: paginate(data),
      subjects: { 'organ:3': 'Heart' },
      filters: { status: null, organ: null, topic: null },
      options: OPTIONS,
    },
  })
}

describe('Health review table', () => {
  beforeEach(() => {
    page.props = { ...i18nPageProps('en') }
    router.visit.mockReset()
  })

  it('shows status, topic, subject, version and the source inline', () => {
    const wrapper = mountIndex([STATEMENT])
    const row = wrapper.find('[data-testid="statement-row"]')

    expect(row.text()).toContain('Fixture statement body')
    expect(row.find('[data-testid="review-status"]').text()).toBe('In review')
    expect(row.text()).toContain('Healthy habits')
    expect(row.text()).toContain('Heart')
    expect(row.text()).toContain('v2')

    const source = row.find('[data-testid="statement-source"]')
    expect(source.text()).toContain('Fixture Publisher')
    expect(source.text()).toContain('Tier 1')
    expect(source.find('a').attributes('href')).toBe('https://example.org/source')
    expect(source.find('a').attributes('rel')).toContain('noopener')
  })

  it('links each row to its review page', () => {
    const wrapper = mountIndex([STATEMENT])

    expect(wrapper.find('a[href="/admin/health/statements/7/edit"]').exists()).toBe(true)
  })

  it('filters through the URL', async () => {
    const wrapper = mountIndex([STATEMENT])

    await wrapper.find('select#health-status-filter').setValue('in_review')

    expect(router.visit).toHaveBeenCalledWith(
      '/admin/health/statements',
      expect.objectContaining({ data: { status: 'in_review' } }),
    )
  })

  it('shows an empty state', () => {
    expect(mountIndex([]).text()).toContain('No statements match these filters')
  })

  it('speaks Bangla when the locale is bn', () => {
    page.props = { ...i18nPageProps('bn') }
    const wrapper = mountIndex([STATEMENT])

    expect(wrapper.text()).toContain('পর্যালোচনায়')
    expect(wrapper.text()).toContain('স্বাস্থ্যকর অভ্যাস')
    expect(wrapper.text()).not.toContain('Healthy habits')
  })
})
