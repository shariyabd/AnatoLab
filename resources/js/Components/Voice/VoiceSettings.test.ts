import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import VoiceSettings from './VoiceSettings.vue'
import { i18nPageProps } from '@/i18n/testing'
import { DEFAULT_PREFERENCES } from '@/voice/preferences'
import type { VoiceOption } from '@/voice/types'

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))
vi.mock('@inertiajs/vue3', () => ({ usePage: () => page, Link: { template: '<a><slot /></a>' } }))

beforeEach(() => {
  page.props = { ...i18nPageProps('en') }
})

function option(id: string, gender: VoiceOption['gender'], lang = 'en-GB'): VoiceOption {
  return { id, name: id, lang, gender, local: true }
}

const VOICES = [
  option('Samantha', 'female'),
  option('Daniel', 'male'),
  option('Mystery', 'unknown'),
]

function settings(props: Record<string, unknown> = {}) {
  return mount(VoiceSettings, {
    props: { voices: VOICES, preferences: { ...DEFAULT_PREFERENCES }, ...props },
  })
}

describe('VoiceSettings', () => {
  it('lists the voices with a best-available default', () => {
    const panel = settings()

    expect(panel.findAll('option').map((entry) => entry.text())).toEqual([
      'Best available',
      'Samantha',
      'Daniel',
      'Mystery',
    ])
  })

  it('filters by gender, and offers the filter only where a gender is known', async () => {
    const panel = settings({ preferences: { ...DEFAULT_PREFERENCES, gender: 'male' } })
    expect(panel.findAll('option').map((entry) => entry.text())).toEqual([
      'Best available',
      'Daniel',
    ])

    const unknownOnly = settings({ voices: [option('Google বাংলা', 'unknown', 'bn-BD')] })
    expect(unknownOnly.find('[data-setting="gender"]').exists()).toBe(false)
  })

  it('emits each change', async () => {
    const panel = settings()

    await panel.get('select').setValue('Daniel')
    await panel.get('input[type="range"]').setValue('1.1')
    await panel.get('input[value="hold"]').setValue(true)
    await panel.get('[data-setting="auto-read"] input').setValue(true)

    expect(panel.emitted('update')).toEqual([
      [{ voiceUri: 'Daniel' }],
      [{ rate: 1.1 }],
      [{ mode: 'hold' }],
      [{ autoRead: true }],
    ])
  })

  it('drops a chosen voice that the new gender filter hides', async () => {
    const panel = settings({ preferences: { ...DEFAULT_PREFERENCES, voiceUri: 'Daniel' } })

    await panel.get('input[value="female"]').setValue(true)

    expect(panel.emitted('update')).toEqual([[{ gender: 'female', voiceUri: null }]])
  })

  it('says when the device has no voice for the language', () => {
    page.props = { ...i18nPageProps('bn') }
    const panel = settings({ voices: [] })

    expect(panel.get('[data-no-voices]').text()).toBe('এই ডিভাইসে এই ভাষার কোনো কণ্ঠস্বর নেই।')
  })

  it('hides the microphone modes where speech input is unsupported', () => {
    expect(settings({ recognitionSupported: false }).find('[data-setting="mode"]').exists()).toBe(
      false,
    )
  })

  it('closes on Escape', async () => {
    const panel = settings()

    await panel.get('[data-voice-settings-panel]').trigger('keydown', { key: 'Escape' })

    expect(panel.emitted('close')).toHaveLength(1)
  })
})
