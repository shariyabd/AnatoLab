import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { mount } from '@vue/test-utils'
import DemonstrationOverlay from './DemonstrationOverlay.vue'
import { i18nPageProps } from '@/i18n/testing'
import type { DemonstrationStep } from '@/anatomy/commands/demonstration'

/**
 * Handover 30 phase 5: the demonstration overlay — captions, keyboard,
 * focus, the predict seam and reduced motion, in English and Bangla.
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

function reducedMotion(matches: boolean): void {
  vi.stubGlobal(
    'matchMedia',
    vi.fn(() => ({ matches, addEventListener: vi.fn(), removeEventListener: vi.fn() })),
  )
}

const ACTION: DemonstrationStep = {
  kind: 'action',
  text: 'The left ventricle pumps blood to the body.',
  actions: [{ type: 'clear' }],
}

function mountOverlay(
  props: Partial<InstanceType<typeof DemonstrationOverlay>['$props']> = {},
  options: { slots?: Record<string, string> } = {},
) {
  return mount(DemonstrationOverlay, {
    props: {
      title: 'Systemic circulation',
      step: ACTION,
      index: 1,
      total: 12,
      state: 'playing',
      narration: 'off',
      ...props,
    },
    attachTo: document.body,
    ...options,
  })
}

beforeEach(() => {
  page.props = { ...i18nPageProps('en') }
  reducedMotion(false)
})

afterEach(() => {
  vi.unstubAllGlobals()
  document.body.replaceChildren()
})

describe('DemonstrationOverlay', () => {
  it('is a labelled region with a live caption that shows every step, voice or not', async () => {
    const overlay = mountOverlay({ narration: 'unavailable' })

    expect(overlay.get('[role="region"]').attributes('aria-label')).toBe(
      'Show me: Systemic circulation',
    )
    const caption = overlay.get('[data-caption]')
    expect(caption.attributes('aria-live')).toBe('polite')
    expect(caption.text()).toContain('The left ventricle pumps blood to the body.')
    expect(overlay.get('[data-step-of]').text()).toBe('Step 2 of 12')
    expect(overlay.get('[data-narration]').attributes('disabled')).toBeDefined()
    expect(overlay.text()).toContain('No voice on this device')

    await overlay.setProps({
      step: { kind: 'explain', text: 'Vascular system: capillaries.' },
      index: 2,
    })
    expect(overlay.get('[data-caption]').text()).toContain('Vascular system: capillaries.')
    overlay.unmount()
  })

  it('works from the keyboard inside the overlay, never from a text field', async () => {
    const overlay = mountOverlay(
      {},
      { slots: { 'controls-extra': '<input data-extra type="text" />' } },
    )
    const root = overlay.get('[role="region"]')

    await root.trigger('keydown', { key: ' ' })
    await root.trigger('keydown', { key: 'ArrowRight' })
    await root.trigger('keydown', { key: 'ArrowLeft' })
    await root.trigger('keydown', { key: 'Escape' })

    expect(overlay.emitted('pause')).toHaveLength(1)
    expect(overlay.emitted('next')).toHaveLength(1)
    expect(overlay.emitted('previous')).toHaveLength(1)
    expect(overlay.emitted('exit')).toHaveLength(1)

    const input = overlay.get('[data-extra]')
    await input.trigger('keydown', { key: ' ' })
    await input.trigger('keydown', { key: 'ArrowRight' })
    await input.trigger('keydown', { key: 'Escape' })

    expect(overlay.emitted('pause')).toHaveLength(1)
    expect(overlay.emitted('next')).toHaveLength(1)
    expect(overlay.emitted('exit')).toHaveLength(1)

    await overlay.setProps({ state: 'paused' })
    await root.trigger('keydown', { key: ' ' })
    expect(overlay.emitted('play')).toHaveLength(1)
    overlay.unmount()
  })

  it('emits from every button', async () => {
    const overlay = mountOverlay({ narration: 'on' })

    await overlay.get('[data-previous]').trigger('click')
    await overlay.get('[data-play-pause]').trigger('click')
    await overlay.get('[data-next]').trigger('click')
    await overlay.get('[data-narration]').trigger('click')
    await overlay.get('[data-exit]').trigger('click')

    expect(Object.keys(overlay.emitted())).toEqual(
      expect.arrayContaining(['previous', 'pause', 'next', 'toggle-narration', 'exit']),
    )
    expect(overlay.get('[data-narration]').attributes('aria-pressed')).toBe('true')
    overlay.unmount()
  })

  it('moves focus to Play/Pause on mount and back to the opener on unmount', async () => {
    const opener = document.createElement('button')
    document.body.append(opener)
    opener.focus()

    const overlay = mountOverlay()
    await new Promise((resolve) => setTimeout(resolve, 0))
    expect(document.activeElement).toBe(overlay.get('[data-play-pause]').element)

    overlay.unmount()
    expect(document.activeElement).toBe(opener)
  })

  it('shows a predict step as a reflective question with Continue (no handover 28)', async () => {
    const overlay = mountOverlay({
      step: { kind: 'predict', text: 'Where will the blood go next?', predictionSlug: 'lv-next' },
      state: 'waiting',
    })

    expect(overlay.get('[data-caption]').text()).toContain('Where will the blood go next?')
    await overlay.get('[data-continue]').trigger('click')
    expect(overlay.emitted('continue')).toHaveLength(1)

    // Space continues while waiting.
    await overlay.get('[role="region"]').trigger('keydown', { key: ' ' })
    expect(overlay.emitted('continue')).toHaveLength(2)
    overlay.unmount()
  })

  it('lets a host fill the predict slot', () => {
    const overlay = mountOverlay(
      { step: { kind: 'predict', text: 'Guess', predictionSlug: 'x' }, state: 'waiting' },
      { slots: { predict: '<div data-checkpoint>checkpoint</div>' } },
    )

    expect(overlay.find('[data-checkpoint]').exists()).toBe(true)
    expect(overlay.find('[data-continue]').exists()).toBe(false)
    overlay.unmount()
  })

  it('renders no transition classes under reduced motion', () => {
    const moving = mountOverlay()
    expect(moving.html()).toMatch(/transition/)
    moving.unmount()

    reducedMotion(true)
    const still = mountOverlay()
    expect(still.html()).not.toMatch(/transition|animate-/)
    still.unmount()
  })

  it('renders in Bangla with Bangla digits', () => {
    page.props = { ...i18nPageProps('bn') }
    const overlay = mountOverlay({ title: 'দেহ-সংবহন', index: 2, total: 12 })

    expect(overlay.get('[data-step-of]').text()).toBe('১২টির মধ্যে ৩ নম্বর ধাপ')
    expect(overlay.get('[role="region"]').attributes('aria-label')).toBe('দেখান: দেহ-সংবহন')
    expect(overlay.text()).not.toMatch(/Step|Play|Pause/)
    overlay.unmount()
  })
})
