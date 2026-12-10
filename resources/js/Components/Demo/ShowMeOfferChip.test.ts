import { describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import ShowMeOfferChip from './ShowMeOfferChip.vue'
import { i18nPageProps } from '@/i18n/testing'

/**
 * Handover 30 phase 5: the tutor's show-me offer. An offer, never an action.
 */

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

const DEMO = {
  kind: 'demonstration',
  title: 'Systemic circulation',
  pathwaySlug: 'systemic-circulation',
  matchedBy: 'alias',
} as const

describe('ShowMeOfferChip', () => {
  it('offers a demonstration and starts it only when pressed', async () => {
    page.props = { ...i18nPageProps('en') }
    const chip = mount(ShowMeOfferChip, { props: { offer: DEMO }, attachTo: document.body })
    const button = chip.get('[data-show-me-offer="demonstration"]')

    expect(button.element.tagName).toBe('BUTTON')
    expect(button.text()).toBe('Watch: Systemic circulation')
    expect(chip.emitted('start')).toBeUndefined()
    expect(document.activeElement).not.toBe(button.element)

    await button.trigger('click')
    expect(chip.emitted('start')).toEqual([[DEMO]])
    chip.unmount()
  })

  it('renders a link for a link offer and emits nothing', () => {
    page.props = { ...i18nPageProps('en') }
    const chip = mount(ShowMeOfferChip, {
      props: {
        offer: { kind: 'link', title: 'Heart tour', href: '/tours/heart', matchedBy: 'tour' },
      },
    })
    const link = chip.get('[data-show-me-offer="link"]')

    expect(link.element.tagName).toBe('A')
    expect(link.attributes('href')).toBe('/tours/heart')
    expect(link.text()).toBe('Open: Heart tour')
    expect(chip.emitted('start')).toBeUndefined()
  })

  it('renders in Bangla', () => {
    page.props = { ...i18nPageProps('bn') }
    const chip = mount(ShowMeOfferChip, { props: { offer: { ...DEMO, title: 'দেহ-সংবহন' } } })
    expect(chip.text()).toBe('দেখুন: দেহ-সংবহন')
  })
})
