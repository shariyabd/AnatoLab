import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import VoiceButton from './VoiceButton.vue'
import { i18nPageProps } from '@/i18n/testing'

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))
vi.mock('@inertiajs/vue3', () => ({ usePage: () => page, Link: { template: '<a><slot /></a>' } }))

beforeEach(() => {
  page.props = { ...i18nPageProps('en') }
})

describe('VoiceButton', () => {
  it('toggles on click in tap-to-talk mode', async () => {
    const button = mount(VoiceButton, { props: { mode: 'toggle' } })

    expect(button.get('[data-mic]').attributes('aria-label')).toBe('Ask by voice')
    await button.get('[data-mic]').trigger('click')
    expect(button.emitted('toggle')).toHaveLength(1)

    await button.setProps({ active: true })
    expect(button.get('[data-mic]').attributes('aria-pressed')).toBe('true')
    expect(button.get('[data-mic]').attributes('aria-label')).toBe('Stop listening')
  })

  it('presses on pointer down and releases on pointer up in hold mode, ignoring clicks', async () => {
    const button = mount(VoiceButton, { props: { mode: 'hold' } })
    const mic = button.get('[data-mic]')

    await mic.trigger('pointerdown', { button: 0, pointerId: 1 })
    expect(button.emitted('press')).toHaveLength(1)
    expect(mic.attributes('aria-pressed')).toBe('true')

    await mic.trigger('pointerup', { pointerId: 1 })
    await mic.trigger('click')
    expect(button.emitted('release')).toHaveLength(1)
    expect(button.emitted('toggle')).toBeUndefined()
    expect(mic.attributes('aria-pressed')).toBe('false')
  })

  it('ignores a secondary-button press', async () => {
    const button = mount(VoiceButton, { props: { mode: 'hold' } })

    await button.get('[data-mic]').trigger('pointerdown', { button: 2 })

    expect(button.emitted('press')).toBeUndefined()
  })

  it('holds with the Space key, ignoring key repeat', async () => {
    const button = mount(VoiceButton, { props: { mode: 'hold' } })
    const mic = button.get('[data-mic]')

    await mic.trigger('keydown', { key: ' ', code: 'Space' })
    await mic.trigger('keydown', { key: ' ', code: 'Space', repeat: true })
    expect(button.emitted('press')).toHaveLength(1)

    await mic.trigger('keyup', { key: ' ', code: 'Space' })
    expect(button.emitted('release')).toHaveLength(1)
  })

  it('releases when focus leaves mid-hold', async () => {
    const button = mount(VoiceButton, { props: { mode: 'hold' } })

    await button.get('[data-mic]').trigger('pointerdown', { button: 0 })
    await button.get('[data-mic]').trigger('blur')

    expect(button.emitted('release')).toHaveLength(1)
  })

  it('labels the continuous mode as a conversation', async () => {
    const button = mount(VoiceButton, { props: { mode: 'continuous' } })

    expect(button.get('[data-mic]').attributes('aria-label')).toBe(
      'Start a hands-free voice conversation',
    )
    await button.get('[data-mic]').trigger('click')
    expect(button.emitted('toggle')).toHaveLength(1)
  })

  it('speaks Bangla', () => {
    page.props = { ...i18nPageProps('bn') }
    const button = mount(VoiceButton, { props: { mode: 'hold' } })

    expect(button.get('[data-mic]').attributes('aria-label')).toBe('চেপে ধরে কথা বলুন')
  })
})
