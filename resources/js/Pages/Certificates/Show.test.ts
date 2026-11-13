import { beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import Show from './Show.vue'
import { i18nPageProps } from '@/i18n/testing'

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

describe('Certificates/Show', () => {
  it('renders the holder, score, code and a working Print button', async () => {
    const print = vi.spyOn(window, 'print').mockImplementation(() => undefined)
    const page = mount(Show, {
      props: {
        certificate: {
          code: 'ANL-7Q2X',
          title: 'Heart exam',
          scopeLabel: 'Heart',
          percent: 86.4,
          issuedAt: '2026-09-25T10:00:00Z',
          holderName: 'Ada Lovelace',
          verified: true,
        },
      },
    })

    expect(page.find('h1').text()).toBe('Ada Lovelace')
    expect(page.text()).toContain('86%')
    expect(page.text()).toContain('ANL-7Q2X')
    expect(page.text()).toContain('/certificates/ANL-7Q2X')

    await page
      .findAll('button')
      .find((b) => b.text().includes('Print'))!
      .trigger('click')
    expect(print).toHaveBeenCalledTimes(1)
  })

  it('names the scope only when the title does not already say it', () => {
    const base = {
      code: 'ANAT-AAAA-BBBB',
      percent: 90,
      issuedAt: '2026-09-25T10:00:00Z',
      holderName: 'Ada Lovelace',
      verified: true as const,
    }

    const same = mount(Show, {
      props: { certificate: { ...base, title: 'Heart exam', scopeLabel: 'Heart' } },
    })
    expect(same.text()).toContain('has passed the Heart exam with a score of 90%.')
    expect(same.text()).not.toContain('covering')

    const mixed = mount(Show, {
      props: { certificate: { ...base, title: 'Mixed review exam', scopeLabel: 'All organs' } },
    })
    expect(mixed.text()).toContain('covering All organs')
  })

  it('says plainly when a code matches no certificate', () => {
    const page = mount(Show, { props: { certificate: null, code: 'ANAT-ZZZZ-ZZZZ' } })

    expect(page.text()).toContain('No certificate matches this code')
    expect(page.text()).toContain('ANAT-ZZZZ-ZZZZ')
    expect(page.find('h1#certificate-title').exists()).toBe(false)
  })

  it('shows the stored Bangla title as issued, tagged bn, under English chrome', () => {
    const page = mount(Show, {
      props: {
        certificate: {
          code: 'ANAT-BN01-0001',
          title: 'হৃৎপিণ্ড পরীক্ষা',
          scopeLabel: 'হৃৎপিণ্ড',
          percent: 85,
          issuedAt: '2026-09-25T10:00:00Z',
          holderName: 'Rahim',
          verified: true,
        },
      },
    })

    const title = page.find('[data-testid="certificate-title"]')
    expect(title.text()).toBe('হৃৎপিণ্ড পরীক্ষা')
    expect(title.attributes('lang')).toBe('bn')
    expect(page.text()).toContain('Certificate of achievement')
    expect(page.text()).toContain('85%')
  })

  it('renders the chrome in Bangla with Bangla digits and keeps an English title as stored', () => {
    pageState.props = { ...i18nPageProps('bn') }
    const page = mount(Show, {
      props: {
        certificate: {
          code: 'ANAT-EN01-0001',
          title: 'Heart exam',
          scopeLabel: 'Heart',
          percent: 92,
          issuedAt: '2026-09-25T10:00:00Z',
          holderName: 'Ada',
          verified: true,
        },
      },
    })

    const sentence = page.find('[data-testid="certificate-sentence"]').text()
    expect(sentence).toContain('“Heart exam” সফলভাবে সম্পন্ন করেছেন')
    expect(sentence).toContain('৯২%')
    expect(page.find('[data-testid="certificate-title"]').attributes('lang')).toBe('en')
    expect(page.text()).toContain('কৃতিত্বের সনদ')
    expect(page.text()).toContain('প্রিন্ট করুন')
    expect(page.text()).not.toMatch(/certificates\.[a-z_]+/)
  })
})
