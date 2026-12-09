import { describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import TutorActionChip from './TutorActionChip.vue'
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

describe('TutorActionChip', () => {
  it('replays on click when a viewer is listening', async () => {
    page.props = { ...i18nPageProps('en') }
    const chip = mount(TutorActionChip, {
      props: { actions: [{ type: 'focus', structureId: '1' }], replayable: true },
    })

    expect(chip.text()).toContain('Show me again')
    await chip.get('[data-tutor-replay]').trigger('click')
    expect(chip.emitted('replay')).toHaveLength(1)
  })

  it('shows only the simulation offer where there is no viewer', () => {
    page.props = { ...i18nPageProps('en') }
    const chip = mount(TutorActionChip, {
      props: {
        actions: [
          { type: 'focus', structureId: '1' },
          { type: 'simulate', simulationSlug: 'heart-rate' },
          { type: 'simulate', simulationSlug: 'javascript:alert(1)' },
        ],
      },
    })

    expect(chip.find('[data-tutor-replay]').exists()).toBe(false)
    expect(chip.findAll('[data-simulation-offer]')).toHaveLength(1)
    expect(chip.get('[data-simulation-offer]').attributes('href')).toBe('/simulations/heart-rate')
  })

  it('renders in Bangla', () => {
    page.props = { ...i18nPageProps('bn') }
    const chip = mount(TutorActionChip, {
      props: { actions: [{ type: 'clear' }], replayable: true },
    })

    expect(chip.text()).toContain('আবার দেখান')
  })
})
