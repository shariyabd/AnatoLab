import { afterEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import StudyPlanCard from './StudyPlanCard.vue'
import { i18nPageProps } from '@/i18n/testing'

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({
  usePage: () => page,
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href }, this.$slots.default?.() as never)
    },
  }),
}))

vi.mock('@/lib/sound', () => ({ playCue: vi.fn() }))

const PLAN = {
  summary: 'You are strong on the heart; the lungs need work.',
  focusAreas: [
    {
      organSlug: 'lungs',
      structureId: 4,
      name: 'Alveoli',
      reason: 'Missed 3 times',
      masteryPercent: 32,
    },
    { organSlug: 'heart', name: 'Aorta', reason: 'Nearly there', masteryPercent: 140 },
  ],
  steps: [
    {
      kind: 'lesson',
      title: 'Revisit gas exchange',
      detail: '10 minutes',
      href: '/lessons/gas-exchange',
    },
    { kind: 'unknown-kind', title: 'Reflect', detail: '', href: null },
  ],
}

function respond(status: number, body: unknown): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

afterEach(() => {
  vi.unstubAllGlobals()
  page.props = { ...i18nPageProps('en') }
})

describe('StudyPlanCard', () => {
  it('shows a skeleton while loading, with no props required', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(() => new Promise<Response>(() => undefined)),
    )
    const wrapper = mount(StudyPlanCard)

    expect(wrapper.find('[data-state="loading"]').exists()).toBe(true)
    expect(fetch).toHaveBeenCalledWith(
      '/api/v1/ai/study-plan',
      expect.objectContaining({ method: 'POST', body: '{}' }),
    )
    wrapper.unmount()
  })

  it('renders the summary, mastery bars and linked steps', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async () => respond(200, { data: PLAN })),
    )
    const wrapper = mount(StudyPlanCard)
    await flushPromises()

    expect(wrapper.find('[data-state="ready"]').exists()).toBe(true)
    expect(wrapper.text()).toContain('the lungs need work')

    const bars = wrapper.findAll('[role="progressbar"]')
    expect(bars.map((bar) => bar.attributes('aria-valuenow'))).toEqual(['32', '100'])

    const steps = wrapper.findAll('[data-step]')
    expect(steps).toHaveLength(2)
    expect(steps[0]?.get('a').attributes('href')).toBe('/lessons/gas-exchange')
    // A step without an href is not a dead link.
    expect(steps[1]?.find('a').exists()).toBe(false)
  })

  it('shows the empty state when the coach has nothing to suggest', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async () => respond(200, { data: { summary: '', focusAreas: [], steps: [] } })),
    )
    const wrapper = mount(StudyPlanCard)
    await flushPromises()

    expect(wrapper.find('[data-state="empty"]').exists()).toBe(true)
    expect(wrapper.text()).toContain('Nothing to plan yet')
  })

  it('shows a friendly error and recovers on retry', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(respond(500, { message: 'Server Error' }))
      .mockResolvedValueOnce(respond(200, { data: PLAN }))
    vi.stubGlobal('fetch', fetchMock)
    const wrapper = mount(StudyPlanCard)
    await flushPromises()

    expect(wrapper.find('[data-state="error"]').exists()).toBe(true)
    expect(wrapper.text()).not.toContain('500')

    await wrapper.get('[data-state="error"] button').trigger('click')
    await flushPromises()

    expect(wrapper.find('[data-state="ready"]').exists()).toBe(true)
    expect(fetchMock).toHaveBeenCalledTimes(2)
  })

  it('explains a missing endpoint without a status code', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async () => respond(404, { message: 'Not Found' })),
    )
    const wrapper = mount(StudyPlanCard)
    await flushPromises()

    expect(wrapper.text()).toContain('not available yet')
    expect(wrapper.text()).not.toContain('404')
  })

  it('refreshes on demand and keeps the old plan visible meanwhile', async () => {
    let resolveSecond: (response: Response) => void = () => undefined
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(respond(200, { data: PLAN }))
      .mockImplementationOnce(() => new Promise<Response>((resolve) => (resolveSecond = resolve)))
    vi.stubGlobal('fetch', fetchMock)
    const wrapper = mount(StudyPlanCard)
    await flushPromises()

    await wrapper.get('[data-refresh]').trigger('click')
    expect(wrapper.find('[data-state="ready"]').exists()).toBe(true)
    expect(wrapper.find('[data-state="loading"]').exists()).toBe(false)

    resolveSecond(respond(200, { data: { ...PLAN, summary: 'Updated plan.' } }))
    await flushPromises()
    expect(wrapper.text()).toContain('Updated plan.')
  })
})

describe('StudyPlanCard in Bangla (handover 19)', () => {
  it('labels the plan in Bangla with Bangla digits', async () => {
    page.props = { ...i18nPageProps('bn') }
    vi.stubGlobal(
      'fetch',
      vi.fn(async () => respond(200, { data: PLAN })),
    )
    const wrapper = mount(StudyPlanCard)
    await flushPromises()

    expect(wrapper.text()).toContain('আপনার পড়ার পরিকল্পনা')
    expect(wrapper.text()).toContain('যেখানে মনোযোগ দরকার')
    expect(wrapper.text()).toContain('দক্ষতা ৩২%')
    expect(wrapper.text()).toContain('পরের ধাপ')
    expect(wrapper.get('[data-study-plan]').attributes('aria-label')).toBe('পড়ার পরিকল্পনা')
  })

  it('explains a missing endpoint in Bangla', async () => {
    page.props = { ...i18nPageProps('bn') }
    vi.stubGlobal(
      'fetch',
      vi.fn(async () => respond(404, { message: 'Not Found' })),
    )
    const wrapper = mount(StudyPlanCard)
    await flushPromises()

    expect(wrapper.text()).toContain('স্টাডি কোচ এখনো চালু হয়নি')
    expect(wrapper.text()).not.toContain('404')
  })
})
