import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import NarratorAvatar from './NarratorAvatar.vue'
import { i18nPageProps } from '@/i18n/testing'

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({ usePage: () => page }))

describe('NarratorAvatar', () => {
  beforeEach(() => {
    page.props = { ...i18nPageProps('en') }
  })

  it.each(['heart_buddy', 'lab_guide', 'professor'] as const)(
    'draws %s as inline SVG with no external asset',
    (persona) => {
      const wrapper = mount(NarratorAvatar, { props: { persona } })
      const svg = wrapper.get('svg')

      expect(svg.attributes('data-persona')).toBe(persona)
      expect(svg.attributes('role')).toBe('img')
      expect(wrapper.find('image').exists()).toBe(false)
      expect(wrapper.html()).not.toMatch(/href=|src=/)
    },
  )

  it('renders nothing for no narrator', () => {
    const wrapper = mount(NarratorAvatar, { props: { persona: 'none' } })

    expect(wrapper.find('svg').exists()).toBe(false)
  })

  it('hides itself from assistive tech when a visible label sits beside it', () => {
    const wrapper = mount(NarratorAvatar, { props: { persona: 'professor', labelled: false } })

    expect(wrapper.get('svg').attributes('aria-hidden')).toBe('true')
    expect(wrapper.get('svg').attributes('aria-label')).toBeUndefined()
  })

  it('names the persona in Bangla', () => {
    page.props = { ...i18nPageProps('bn') }
    const wrapper = mount(NarratorAvatar, { props: { persona: 'professor' } })

    expect(wrapper.get('svg').attributes('aria-label')).toBe('আপনার কথক: অধ্যাপক')
  })
})
