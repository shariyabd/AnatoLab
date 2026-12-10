import { describe, expect, it, vi } from 'vitest'
import { defineComponent } from 'vue'
import { mount } from '@vue/test-utils'
import TourStopRail from './TourStopRail.vue'
import type { TourStopDto } from '@/types/tours'

vi.mock('@inertiajs/vue3', async () => ({
  usePage: await import('@/Components/Explore/testing/i18nPage').then(
    ({ testPage }) =>
      () =>
        testPage,
  ),
  Link: defineComponent({ render: () => null }),
}))

const stop = (key: string, title: string, seconds: number): TourStopDto => ({
  key,
  kind: 'structures',
  title,
  estimatedSeconds: seconds,
  available: true,
  script: null,
})

const STOPS = [
  stop('chambers', 'Chambers', 55),
  stop('valves', 'Valves', 30),
  stop('check', 'Short check', 45),
]

describe('TourStopRail', () => {
  it('lists every stop with its estimate, done state and the current stop', () => {
    const wrapper = mount(TourStopRail, {
      props: { stops: STOPS, currentKey: 'valves', completedKeys: ['chambers'] },
    })

    const items = wrapper.findAll('[data-tour-stop]')
    expect(items.map((item) => item.attributes('data-tour-stop'))).toEqual([
      'chambers',
      'valves',
      'check',
    ])
    expect(items[0]!.text()).toContain('~55 s')
    expect(items[0]!.text()).toContain('Done')
    expect(items[0]!.attributes('data-done')).toBe('true')
    expect(items[1]!.attributes('aria-current')).toBe('step')
    expect(items[2]!.attributes('aria-current')).toBeUndefined()
    expect(wrapper.find('nav').attributes('aria-label')).toBe('Tour stops')
    // Real buttons, so Tab walks the rail in order.
    expect(items.every((item) => item.element.tagName === 'BUTTON')).toBe(true)
  })

  it('offers the next stop with Continue only when asked, and emits choices', async () => {
    const wrapper = mount(TourStopRail, {
      props: { stops: STOPS, currentKey: 'chambers', completedKeys: [] },
    })
    expect(wrapper.find('[data-tour-next]').exists()).toBe(false)

    await wrapper.setProps({ awaitingContinue: true })
    expect(wrapper.get('[data-tour-next]').text()).toContain('Next: Valves · ~30 s')

    await wrapper.get('[data-tour-continue]').trigger('click')
    await wrapper.get('[data-tour-stop="check"]').trigger('click')
    expect(wrapper.emitted('continue')).toHaveLength(1)
    expect(wrapper.emitted('select')).toEqual([['check']])
  })

  it('shows no Next on the last stop and no transitions under reduced motion', () => {
    const wrapper = mount(TourStopRail, {
      props: {
        stops: STOPS,
        currentKey: 'check',
        completedKeys: [],
        awaitingContinue: true,
        reducedMotion: true,
      },
    })

    expect(wrapper.find('[data-tour-next]').exists()).toBe(false)
    expect(wrapper.html()).not.toContain('transition-colors')
  })
})
