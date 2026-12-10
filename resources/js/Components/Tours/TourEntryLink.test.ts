import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import TourEntryLink from './TourEntryLink.vue'
import { setTestLocale } from '@/Components/Explore/testing/i18nPage'

vi.mock('@inertiajs/vue3', async () => ({
  usePage: await import('@/Components/Explore/testing/i18nPage').then(
    ({ testPage }) =>
      () =>
        testPage,
  ),
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href, 'data-link': '' }, this.$slots.default?.() as never)
    },
  }),
}))

const HEART_TOUR = {
  slug: 'heart-in-five-minutes',
  title: 'The heart in five minutes',
  summary: null,
  organSlug: 'heart',
  estimatedSeconds: 275,
  stopCount: 6,
}

let fetchMock: ReturnType<typeof vi.fn>

beforeEach(() => {
  fetchMock = vi.fn(async (url: string) => {
    const organ = new URL(url, 'http://localhost').searchParams.get('organ')
    return new Response(JSON.stringify({ data: organ === 'heart' ? [HEART_TOUR] : [] }), {
      status: 200,
      headers: { 'Content-Type': 'application/json' },
    })
  })
  vi.stubGlobal('fetch', fetchMock)
})

afterEach(() => {
  vi.unstubAllGlobals()
  setTestLocale('en')
})

describe('TourEntryLink', () => {
  it("links to the heart's tour with its time", async () => {
    const wrapper = mount(TourEntryLink, { props: { organSlug: 'heart' } })
    await flushPromises()

    const link = wrapper.get('[data-tour-entry]')
    expect(link.attributes('href')).toBe('/tours/heart-in-five-minutes')
    expect(link.text()).toBe('Take the 5-minute tour')
    expect(fetchMock.mock.calls[0]![0]).toBe('/api/v1/tours?organ=heart')
  })

  it('renders nothing for an organ without a tour, or with no organ', async () => {
    const wrapper = mount(TourEntryLink, { props: { organSlug: 'lungs' } })
    await flushPromises()
    expect(wrapper.find('[data-tour-entry]').exists()).toBe(false)

    await wrapper.setProps({ organSlug: null })
    await flushPromises()
    expect(wrapper.html()).toBe('<!--v-if-->')
  })

  it('renders nothing when the request fails', async () => {
    fetchMock.mockRejectedValue(new Error('offline'))
    const wrapper = mount(TourEntryLink, { props: { organSlug: 'heart' } })
    await flushPromises()
    expect(wrapper.find('[data-tour-entry]').exists()).toBe(false)
  })

  it('switches with the organ and speaks Bangla', async () => {
    setTestLocale('bn')
    const wrapper = mount(TourEntryLink, { props: { organSlug: 'lungs' } })
    await flushPromises()
    expect(wrapper.find('[data-tour-entry]').exists()).toBe(false)

    await wrapper.setProps({ organSlug: 'heart' })
    await flushPromises()
    expect(wrapper.get('[data-tour-entry]').text()).toBe('৫ মিনিটের ট্যুর শুরু করুন')
  })
})
