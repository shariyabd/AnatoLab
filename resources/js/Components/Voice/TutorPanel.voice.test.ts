import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { flushPromises, mount, type VueWrapper } from '@vue/test-utils'
import TutorPanel from '@/Components/Tutor/TutorPanel.vue'
import { resetPracticeAvailability } from '@/composables/useTutorPractice'
import { i18nPageProps } from '@/i18n/testing'
import { PREFERENCES_KEY } from '@/voice/preferences'
import { FakeRecognition, FakeUtterance, fakeSynth, fakeVoice } from '@/voice/testing'

/*
 * Handover 23: the voice tutor inside TutorPanel — hold to talk, the
 * hands-free loop, the D5 Bangla rule, the voice_turn note and preferences.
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
  router: { visit: vi.fn() },
}))

vi.mock('@/composables/useSound', () => ({
  useSound: () => ({
    play: vi.fn(),
    muted: { value: false },
    toggleMute: vi.fn(),
    setMuted: vi.fn(),
  }),
}))

interface Call {
  url: string
  method: string
  body: Record<string, unknown>
}

let calls: Call[] = []
let replies: Array<{ answer: string; actions?: unknown[] }> = []
let stored: Record<string, string> = {}
let serverPreferences: Record<string, unknown> = {}

function json(status: number, body: unknown): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

function installFetch(): void {
  vi.stubGlobal(
    'fetch',
    vi.fn(async (url: string, init?: RequestInit) => {
      const body = init?.body ? (JSON.parse(String(init.body)) as Record<string, unknown>) : {}
      calls.push({ url, method: init?.method ?? 'GET', body })

      if (url === '/api/v1/voice/preferences') {
        return json(200, {
          data: {
            voiceUri: null,
            gender: null,
            rate: 1,
            mode: 'toggle',
            autoRead: false,
            ...serverPreferences,
            ...body,
          },
        })
      }
      if (url === '/api/v1/voice/turns') return new Response(null, { status: 204 })

      const reply = replies.shift() ?? { answer: 'An answer.' }
      return json(200, {
        data: {
          answer: reply.answer,
          followUpQuestions: [],
          sources: [],
          sourceNote: null,
          conversationId: 41,
          source: 'offline',
          actions: reply.actions ?? [],
        },
      })
    }),
  )
}

function asks(): Call[] {
  return calls.filter((call) => call.url === '/api/v1/ai/tutor/ask')
}

function installSpeech(voices: SpeechSynthesisVoice[]) {
  FakeRecognition.instances = []
  vi.stubGlobal('webkitSpeechRecognition', FakeRecognition)
  vi.stubGlobal('SpeechSynthesisUtterance', FakeUtterance)
  const synth = fakeSynth(voices)
  vi.stubGlobal('speechSynthesis', synth)

  return synth
}

const LV = {
  organSlug: 'heart',
  organName: 'Heart',
  structureId: 7,
  structureName: 'Left ventricle',
  lessonSlug: 'heart-basics',
  viewContext: () => ({
    nearestPreset: 'anterior',
    isolated: false,
    layer: 'all',
    crossSection: null,
  }),
  viewerActions: true,
}

let wrapper: VueWrapper | null = null

function mountPanel(props: Record<string, unknown> = LV): VueWrapper {
  wrapper = mount(TutorPanel, { props, attachTo: document.body })
  return wrapper
}

function hear(text: string): void {
  const recognition = FakeRecognition.latest()
  recognition.emit([{ text, final: true }])
  recognition.onend?.()
}

beforeEach(() => {
  page.props = { ...i18nPageProps('en') }
  calls = []
  replies = []
  stored = {}
  serverPreferences = {}
  resetPracticeAvailability()
  installFetch()
  vi.stubGlobal('localStorage', {
    getItem: (key: string) => stored[key] ?? null,
    setItem: (key: string, value: string) => {
      stored[key] = value
    },
    removeItem: (key: string) => {
      delete stored[key]
    },
  })
  vi.stubGlobal(
    'matchMedia',
    vi.fn(() => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() })),
  )
})

afterEach(() => {
  wrapper?.unmount()
  wrapper = null
  vi.unstubAllGlobals()
})

describe('TutorPanel hold to talk', () => {
  beforeEach(() => {
    stored[PREFERENCES_KEY] = JSON.stringify({ mode: 'hold' })
  })

  it('sends what was heard on release, with the typed-question context', async () => {
    installSpeech([fakeVoice('Google UK English Female', 'en-GB')])
    const panel = mountPanel()
    await flushPromises()
    const mic = panel.get('[data-mic]')
    expect(mic.attributes('data-mode')).toBe('hold')

    await mic.trigger('pointerdown', { button: 0, pointerId: 1 })
    const recognition = FakeRecognition.latest()
    expect(recognition.start).toHaveBeenCalled()
    recognition.emit([{ text: 'What is this?', final: true }])
    expect(asks()).toHaveLength(0)

    await mic.trigger('pointerup', { pointerId: 1 })
    await flushPromises()

    expect(asks()).toHaveLength(1)
    expect(asks()[0]?.body).toMatchObject({
      question: 'What is this?',
      organSlug: 'heart',
      structureId: 7,
      lesson_slug: 'heart-basics',
      view: { nearestPreset: 'anterior', isolated: false, layer: 'all', crossSection: null },
    })
    // Same context as a typed question: no Point-and-Ask intent.
    expect(asks()[0]?.body.intent).toBeUndefined()
  })

  it('discards a fragment under three characters', async () => {
    installSpeech([])
    const panel = mountPanel()
    await flushPromises()

    await panel.get('[data-mic]').trigger('keydown', { key: ' ', code: 'Space' })
    FakeRecognition.latest().emit([{ text: 'um', final: true }])
    await panel.get('[data-mic]').trigger('keyup', { key: ' ', code: 'Space' })
    await flushPromises()

    expect(asks()).toHaveLength(0)
    expect((panel.get('input[type="text"]').element as HTMLInputElement).value).toBe('')
  })
})

describe('TutorPanel hands-free conversation', () => {
  beforeEach(() => {
    stored[PREFERENCES_KEY] = JSON.stringify({ mode: 'continuous' })
  })

  it('answers about the selected structure, runs its actions, and keeps the thread', async () => {
    const synth = installSpeech([fakeVoice('Google UK English Female', 'en-GB')])
    page.props = { ...i18nPageProps('en'), auth: { user: { id: 1 } } }
    serverPreferences = { mode: 'continuous' }
    replies = [
      {
        answer: 'This is the left ventricle. It pumps blood to the body.',
        actions: [{ type: 'highlight', structureIds: [7] }],
      },
      { answer: 'It powers the whole systemic circulation.' },
    ]
    const panel = mountPanel()
    await flushPromises()

    await panel.get('[data-mic]').trigger('click')
    expect(panel.get('[data-listening-indicator]').attributes('data-state')).toBe('listening')

    hear('What is this?')
    await flushPromises()

    expect(asks()[0]?.body).toMatchObject({ question: 'What is this?', structureId: 7 })
    expect(panel.emitted('actions')?.[0]?.[0]).toEqual([{ type: 'highlight', structureIds: [7] }])
    // The reply is read aloud even with read-aloud off: this is a conversation.
    const utterance = synth.speak.mock.calls[0]?.[0] as FakeUtterance
    expect(utterance.text).toBe('This is the left ventricle. It pumps blood to the body.')
    expect(panel.get('[data-listening-indicator]').attributes('data-state')).toBe('speaking')
    expect(calls.filter((call) => call.url === '/api/v1/voice/turns')).toEqual([
      { url: '/api/v1/voice/turns', method: 'POST', body: { mode: 'continuous' } },
    ])

    utterance.onend?.()
    await flushPromises()
    hear('Why is it important?')
    await flushPromises()

    expect(asks()).toHaveLength(2)
    expect(asks()[1]?.body).toMatchObject({ question: 'Why is it important?', conversationId: 41 })
  })

  it('stays silent in Bangla without a Bangla voice, shows the D5 note, and keeps listening', async () => {
    page.props = { ...i18nPageProps('bn') }
    const synth = installSpeech([fakeVoice('Google UK English Female', 'en-GB')])
    const panel = mountPanel()
    await flushPromises()

    await panel.get('[data-mic]').trigger('click')
    expect(FakeRecognition.latest().lang).toBe('bn-BD')
    expect(panel.get('[data-no-voice]').text()).toContain('বাংলা কণ্ঠস্বর নেই')

    hear('এটি কী?')
    await flushPromises()

    expect(asks()).toHaveLength(1)
    expect(synth.speak).not.toHaveBeenCalled()
    expect(FakeRecognition.instances.length).toBeGreaterThan(1)
  })

  it('ends itself after two silent turns and says why', async () => {
    installSpeech([])
    const panel = mountPanel()
    await flushPromises()

    await panel.get('[data-mic]').trigger('click')
    FakeRecognition.latest().onend?.()
    FakeRecognition.latest().onend?.()
    await flushPromises()

    expect(panel.find('[data-listening-indicator]').exists()).toBe(false)
    expect(panel.get('[data-notice]').text()).toContain('went quiet')
  })

  it('releases the microphone and speech when the page is left', async () => {
    const synth = installSpeech([fakeVoice('Google UK English Female', 'en-GB')])
    const panel = mountPanel()
    await flushPromises()

    await panel.get('[data-mic]').trigger('click')
    hear('What is this?')
    await flushPromises()
    const listening = FakeRecognition.latest()
    expect(synth.speak).toHaveBeenCalled()

    panel.unmount()
    wrapper = null

    expect(listening.abort).toHaveBeenCalled()
    expect(synth.cancel).toHaveBeenCalled()
  })
})

describe('TutorPanel voice settings', () => {
  it('saves a change on this device and, when signed in, to the account', async () => {
    installSpeech([fakeVoice('Samantha', 'en-US'), fakeVoice('Daniel', 'en-GB')])
    page.props = { ...i18nPageProps('en'), auth: { user: { id: 1 } } }
    const panel = mountPanel()
    await flushPromises()
    expect(
      calls.some((call) => call.url === '/api/v1/voice/preferences' && call.method === 'GET'),
    ).toBe(true)

    await panel.get('[data-voice-settings]').trigger('click')
    await panel.get('input[value="hold"]').setValue(true)
    await flushPromises()

    expect(panel.get('[data-mic]').attributes('data-mode')).toBe('hold')
    expect(JSON.parse(stored[PREFERENCES_KEY] ?? '{}')).toMatchObject({ mode: 'hold' })
    const put = calls.find((call) => call.method === 'PUT')
    expect(put?.url).toBe('/api/v1/voice/preferences')
    expect(put?.body).toMatchObject({ mode: 'hold' })
  })

  it('keeps everything on the device for a guest', async () => {
    installSpeech([fakeVoice('Samantha', 'en-US')])
    const panel = mountPanel()
    await flushPromises()

    await panel.get('[data-voice-settings]').trigger('click')
    await panel.get('[data-setting="auto-read"] input').setValue(true)
    await flushPromises()

    expect(calls.filter((call) => call.url.startsWith('/api/v1/voice'))).toEqual([])
    expect(stored['anatolab.tutor.readAloud']).toBe('1')
    expect(panel.get('[data-read-aloud]').attributes('aria-pressed')).toBe('true')
  })
})
