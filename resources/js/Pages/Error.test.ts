import { beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import ErrorPage from './Error.vue'
import Attribution from './Attribution.vue'
import { i18nPageProps } from '@/i18n/testing'

/**
 * The error page and the attribution page in both languages — handover 19,
 * lane C3. The error page must still read as English when it is rendered
 * with no shared props at all (a 500 thrown before the session started).
 */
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
}))

beforeEach(() => {
  pageState.props = { ...i18nPageProps() }
})

describe('Error', () => {
  it('explains a 404 and offers the way home', () => {
    const page = mount(ErrorPage, { props: { status: 404 } })

    expect(page.find('h1').text()).toBe('That page is not here')
    expect(page.text()).toContain('Error 404')
    expect(page.find('a[href="/"]').text()).toContain('Back to home')
  })

  it('speaks Bangla, keeping the status code itself in Latin digits', () => {
    pageState.props = { ...i18nPageProps('bn'), auth: { user: { id: 1, name: 'Rahim' } } }
    const page = mount(ErrorPage, { props: { status: 403 } })

    expect(page.find('h1').text()).toBe('এই পৃষ্ঠাটি আপনি খুলতে পারবেন না')
    expect(page.text()).toContain('ত্রুটি 403')
    expect(page.find('a[href="/dashboard"]').text()).toContain('আপনার ড্যাশবোর্ডে যান')
  })

  it('falls back to English copy when there are no shared props at all', () => {
    pageState.props = {}
    const page = mount(ErrorPage, { props: { status: 500 } })

    expect(page.find('h1').text()).toBe('Something went wrong on our side')
    expect(page.text()).not.toMatch(/errors\.[a-z_.0-9]+/)
  })

  it('uses the generic copy for an unlisted status', () => {
    const page = mount(ErrorPage, { props: { status: 418 } })

    expect(page.find('h1').text()).toBe('Something went wrong')
  })
})

describe('Attribution', () => {
  const register = {
    html: '<h2>Asset register</h2>',
    updatedAt: '2026-09-26',
    assetsCleared: false,
    modelCount: 9,
  }

  it('credits BodyParts3D in both licence forms, verbatim and tagged English', () => {
    const page = mount(Attribution, { props: { register } })
    const credits = page.findAll('[data-testid="bp3d-credit"] li')

    expect(credits).toHaveLength(2)
    expect(credits[0]?.text()).toContain('CC Attribution-Share Alike 2.1 Japan')
    expect(credits[1]?.text()).toContain('CC Attribution 4.0 International')
    expect(credits.every((li) => li.attributes('lang') === 'en')).toBe(true)
    expect(page.text()).toContain('9 models')
  })

  it('renders the chrome in Bangla and notes that the register stays in English', () => {
    pageState.props = { ...i18nPageProps('bn') }
    const page = mount(Attribution, { props: { register } })
    const text = page.text()

    expect(text).toContain('স্বীকৃতি ও লাইসেন্স')
    expect(text).toContain('৯টি মডেল')
    expect(text).toContain('মূল ইংরেজিতেই রাখা হয়েছে')
    expect(page.find('article.prose-doc').attributes('lang')).toBe('en')
    expect(text).not.toMatch(/attribution\.[a-z_.]+/)
  })
})
