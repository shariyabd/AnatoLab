import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import PointAskChips from './PointAskChips.vue'
import { setTestLocale, testPage } from '@/Components/Explore/testing/i18nPage'
import { buildView, nearestPreset, POINT_ASK_INTENTS } from '@/composables/usePointAsk'

/** Handover 22, phase 4: six one-tap questions about the selection. */

vi.mock('@inertiajs/vue3', () => ({ usePage: () => testPage }))

beforeEach(() => setTestLocale('en'))
afterEach(() => setTestLocale('en'))

describe('PointAskChips', () => {
  it('shows the six PRD questions for a selected structure', () => {
    const wrapper = mount(PointAskChips, {
      props: { structureId: '12', organSlug: 'heart', structureName: 'Left Ventricle' },
    })

    const chips = wrapper.findAll('button')
    expect(chips.map((chip) => chip.attributes('data-intent'))).toEqual([...POINT_ASK_INTENTS])
    expect(chips.map((chip) => chip.text())).toEqual([
      'What is this?',
      'What does it do?',
      'Why is it important?',
      'What is it connected to?',
      'What if it fails?',
      'How do I keep it healthy?',
    ])
    expect(wrapper.get('[role="group"]').attributes('aria-label')).toBe(
      'Quick questions about Left Ventricle',
    )
  })

  it('shows no chip with no selection', () => {
    const wrapper = mount(PointAskChips, { props: { structureId: null } })
    expect(wrapper.findAll('button')).toHaveLength(0)
    expect(wrapper.find('[data-point-ask]').exists()).toBe(false)
  })

  it('emits the intent and its full question on tap', async () => {
    const wrapper = mount(PointAskChips, { props: { structureId: '12' } })
    await wrapper.get('[data-intent="connections"]').trigger('click')

    expect(wrapper.emitted('ask')).toEqual([
      [{ intent: 'connections', text: 'What is this structure connected to?' }],
    ])
  })

  it('is keyboard reachable with touch-sized targets', () => {
    const wrapper = mount(PointAskChips, { props: { structureId: '12' } })

    for (const chip of wrapper.findAll('button')) {
      expect(chip.element.tagName).toBe('BUTTON')
      expect(chip.attributes('tabindex')).toBeUndefined()
      expect(chip.attributes('type')).toBe('button')
      expect(chip.classes()).toContain('min-h-11')
    }
  })

  it('speaks Bangla', () => {
    setTestLocale('bn')
    const wrapper = mount(PointAskChips, { props: { structureId: '12' } })
    expect(wrapper.get('[data-intent="what_is"]').text()).toBe('এটি কী?')
  })
})

describe('the view a question carries', () => {
  it('finds the nearest camera preset', () => {
    expect(nearestPreset({ position: [0, 0, 5], target: [0, 0, 0], zoom: 1 })).toBe('anterior')
    expect(nearestPreset({ position: [0, 0, -5], target: [0, 0, 0], zoom: 1 })).toBe('posterior')
    expect(nearestPreset({ position: [5, 0.5, 0], target: [0, 0, 0], zoom: 1 })).toBe('left')
    expect(nearestPreset({ position: [0, 6, 1], target: [0, 0, 0], zoom: 1 })).toBe('superior')
    expect(nearestPreset({ position: [1, 1, 1], target: [1, 1, 1], zoom: 1 })).toBeNull()
    expect(nearestPreset(null)).toBeNull()
  })

  it('builds the request view from the viewer state', () => {
    expect(
      buildView({
        viewState: {
          layer: 'wireframe',
          labels: false,
          section: { enabled: true, axis: 'x', offset: 0 },
          autoRotate: false,
        },
        isolated: true,
        camera: { position: [-4, 0, 0], target: [0, 0, 0], zoom: 1 },
      }),
    ).toEqual({ nearest_preset: 'right', isolated: true, layer: 'wireframe', cross_section: true })
  })
})
