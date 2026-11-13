import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, nextTick } from 'vue'
import { flushPromises, mount, type VueWrapper } from '@vue/test-utils'
import TutorPanel from './TutorPanel.vue'
import { resetPracticeAvailability } from '@/composables/useTutorPractice'
import { i18nPageProps } from '@/i18n/testing'

const visit = vi.hoisted(() => vi.fn())
const play = vi.hoisted(() => vi.fn())
const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }))

vi.mock('@inertiajs/vue3', () => ({
  usePage: () => page,
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { href: string; $slots: { default?: () => unknown } }) {
      return h('a', { href: this.href }, this.$slots.default?.() as never)
    },
  }),
  router: { visit },
}))

vi.mock('@/composables/useSound', () => ({
  useSound: () => ({ play, muted: { value: false }, toggleMute: vi.fn(), setMuted: vi.fn() }),
}))

interface Call {
  url: string
  body: Record<string, unknown>
}

let calls: Call[] = []
let practiceStatus = 200
let replySource: 'ai' | 'offline' = 'ai'
let replyCounter = 0

function jsonResponse(status: number, body: unknown): Response {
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
      calls.push({ url, body })

      if (url === '/api/v1/ai/practice') {
        return practiceStatus === 200
          ? jsonResponse(201, { data: { sessionId: 'abc-123', generated: 5, source: 'offline' } })
          : jsonResponse(practiceStatus, { message: 'Not Found' })
      }

      replyCounter += 1
      return jsonResponse(200, {
        data: {
          answer: `Answer ${replyCounter}`,
          followUpQuestions: ['Why?'],
          sources: [],
          sourceNote: 'From the course notes.',
          conversationId: 77,
          source: replySource,
        },
      })
    }),
  )
}

const HEART = {
  organSlug: 'heart',
  organName: 'Heart',
  structureId: 1,
  structureName: 'Left ventricle',
}

let wrapper: VueWrapper | null = null

function mountPanel(props: Record<string, unknown> = HEART): VueWrapper {
  wrapper = mount(TutorPanel, { props, attachTo: document.body })
  return wrapper
}

async function askQuestion(panel: VueWrapper, question: string): Promise<void> {
  await panel.get('input[type="text"]').setValue(question)
  await panel.get('form').trigger('submit')
  await flushPromises()
}

beforeEach(() => {
  page.props = { ...i18nPageProps('en') }
  calls = []
  practiceStatus = 200
  replySource = 'ai'
  replyCounter = 0
  visit.mockClear()
  play.mockClear()
  resetPracticeAvailability()
  installFetch()
  // Reduced motion: replies render in full at once, which keeps these tests
  // about behaviour rather than timers.
  vi.stubGlobal(
    'matchMedia',
    vi.fn(() => ({
      matches: true,
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
    })),
  )
})

afterEach(() => {
  wrapper?.unmount()
  wrapper = null
  vi.unstubAllGlobals()
  vi.useRealTimers()
})

describe('TutorPanel', () => {
  it('still mounts with only the original props and shows the context chip', () => {
    const panel = mountPanel()

    expect(panel.get('[data-context-chip]').text()).toBe('Asking about Left ventricle · Heart')
    expect(panel.text()).toContain('Anatomy tutor')
  })

  it('keeps the conversation across a structure change and inserts a divider', async () => {
    const panel = mountPanel()

    await askQuestion(panel, 'Why is the wall thick?')
    expect(panel.findAll('[data-role="assistant"]')).toHaveLength(1)

    await panel.setProps({ structureId: 2, structureName: 'Right atrium' })
    await nextTick()

    expect(panel.findAll('[data-role="user"]')).toHaveLength(1)
    expect(panel.findAll('[data-role="assistant"]')).toHaveLength(1)
    expect(panel.get('[data-divider]').text()).toContain('Now asking about Right atrium')

    // The next question continues the same server conversation, with the new focus.
    await askQuestion(panel, 'And this one?')
    const last = calls[calls.length - 1]
    expect(last?.body).toMatchObject({ conversationId: 77, structureId: 2, organSlug: 'heart' })
    expect(panel.findAll('[data-role="assistant"]')).toHaveLength(2)
  })

  it('keeps one thread per organ and brings it back', async () => {
    const panel = mountPanel()
    await askQuestion(panel, 'Heart question?')

    await panel.setProps({
      organSlug: 'lungs',
      organName: 'Lungs',
      structureId: null,
      structureName: null,
    })
    await nextTick()
    expect(panel.findAll('[data-role="user"]')).toHaveLength(0)
    expect(panel.find('[data-divider]').exists()).toBe(false)

    await panel.setProps(HEART)
    await nextTick()
    expect(panel.get('[data-role="user"]').text()).toContain('Heart question?')
  })

  it('marks an offline reply with a subtle grounded-in-notes note', async () => {
    replySource = 'offline'
    const panel = mountPanel()

    await askQuestion(panel, 'What does it do?')

    expect(panel.get('[data-offline-note]').text()).toContain(
      'Offline tutor · grounded in course notes',
    )
  })

  it('opens the practice session returned by Quiz me', async () => {
    const panel = mountPanel()

    await panel.get('[data-action="quiz"]').trigger('click')
    await flushPromises()

    expect(calls[0]).toEqual({
      url: '/api/v1/ai/practice',
      body: { organ_slug: 'heart', structure_id: 1 },
    })
    expect(visit).toHaveBeenCalledWith('/exams/abc-123')
  })

  it.each([404, 405])(
    'shows a friendly message on %i and hides Quiz me from then on',
    async (status) => {
      practiceStatus = status
      const panel = mountPanel()

      await panel.get('[data-action="quiz"]').trigger('click')
      await flushPromises()

      expect(visit).not.toHaveBeenCalled()
      expect(panel.get('[data-notice]').text()).toContain('not switched on yet')
      expect(panel.text()).not.toContain(String(status))
      expect(panel.find('[data-action="quiz"]').exists()).toBe(false)

      // A second panel in the same visit does not offer it either.
      const other = mount(TutorPanel, { props: HEART })
      expect(other.find('[data-action="quiz"]').exists()).toBe(false)
      other.unmount()
    },
  )

  it('hides Quiz me without an organ, and voice controls where unsupported', () => {
    const panel = mountPanel({})

    expect(panel.find('[data-action="quiz"]').exists()).toBe(false)
    expect(panel.find('[data-mic]').exists()).toBe(false)
    expect(panel.find('[data-read-aloud]').exists()).toBe(false)
  })

  it('reveals a new reply word by word when motion is allowed', async () => {
    vi.stubGlobal(
      'matchMedia',
      vi.fn(() => ({ matches: false, addEventListener: vi.fn(), removeEventListener: vi.fn() })),
    )
    vi.stubGlobal(
      'fetch',
      vi.fn(async () =>
        jsonResponse(200, {
          data: {
            answer: 'The left ventricle pumps oxygenated blood into the aorta.',
            followUpQuestions: [],
            sources: [],
            sourceNote: null,
            conversationId: 5,
          },
        }),
      ),
    )
    vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval'] })
    const panel = mountPanel()
    await askQuestion(panel, 'What does it do?')

    // Mounted mid-reveal: the visible copy is partial and aria-hidden.
    expect(panel.find('[data-revealing]').exists()).toBe(true)
    vi.advanceTimersByTime(5000)
    await nextTick()

    expect(panel.find('[data-revealing]').exists()).toBe(false)
    expect(panel.get('[data-role="assistant"]').text()).toContain(
      'The left ventricle pumps oxygenated blood into the aorta.',
    )
  })
})

/* ---- Handover 19: Bangla ----------------------------------------------- */

class FakeRecognition {
  static instances: FakeRecognition[] = []
  lang = ''
  interimResults = false
  continuous = true
  maxAlternatives = 0
  onresult: ((event: unknown) => void) | null = null
  onerror: ((event: { error: string }) => void) | null = null
  onend: (() => void) | null = null
  start = vi.fn()
  stop = vi.fn()
  abort = vi.fn()

  constructor() {
    FakeRecognition.instances.push(this)
  }
}

class FakeUtterance {
  voice: SpeechSynthesisVoice | null = null
  lang = ''
  rate = 1
  pitch = 1
  onend: (() => void) | null = null
  onerror: (() => void) | null = null
  constructor(public text: string) {}
}

function fakeVoice(name: string, lang: string): SpeechSynthesisVoice {
  return { name, lang, localService: true, default: false, voiceURI: name } as SpeechSynthesisVoice
}

function installSpeech(voices: SpeechSynthesisVoice[]): { speak: ReturnType<typeof vi.fn> } {
  const synth = { speak: vi.fn(), cancel: vi.fn(), getVoices: vi.fn(() => voices) }
  FakeRecognition.instances = []
  vi.stubGlobal('webkitSpeechRecognition', FakeRecognition)
  vi.stubGlobal('SpeechSynthesisUtterance', FakeUtterance)
  vi.stubGlobal('speechSynthesis', synth)

  return synth
}

describe('TutorPanel in Bangla', () => {
  let stored: Record<string, string> = {}

  beforeEach(() => {
    page.props = { ...i18nPageProps('bn') }
    stored = {}
    vi.stubGlobal('localStorage', {
      getItem: (key: string) => stored[key] ?? null,
      setItem: (key: string, value: string) => {
        stored[key] = value
      },
      removeItem: (key: string) => {
        delete stored[key]
      },
    })
  })

  it('renders its chrome in Bangla, with Bangla starters for an organ', () => {
    const panel = mountPanel({ organSlug: 'stomach', organName: 'পাকস্থলী' })

    expect(panel.get('[data-context-chip]').text()).toBe('প্রশ্নের বিষয়: পাকস্থলী')
    expect(panel.get('section').attributes('aria-label')).toBe('শারীরস্থান টিউটর')
    expect(panel.get('input[type="text"]').attributes('placeholder')).toBe(
      'পাকস্থলী নিয়ে প্রশ্ন করুন…',
    )
    expect(panel.text()).toContain('পাকস্থলী কী কাজ করে?')
    expect(panel.text()).toContain('পাকস্থলী কীসে ক্ষতিগ্রস্ত হয়?')
    expect(panel.get('[data-action="explain"]').text()).toBe('ব্যাখ্যা')
  })

  it('marks a structure change with a Bangla divider', async () => {
    const panel = mountPanel({ ...HEART, organName: 'হৃৎপিণ্ড', structureName: 'বাম নিলয়' })
    await askQuestion(panel, 'এটি কী কাজ করে?')

    await panel.setProps({ structureId: 2, structureName: 'ডান অলিন্দ' })
    await nextTick()

    expect(panel.get('[data-divider]').text()).toContain('এখন প্রশ্নের বিষয়: ডান অলিন্দ')
  })

  it('listens in bn-BD and falls back to bn-IN where the browser refuses it', async () => {
    installSpeech([])
    const panel = mountPanel()

    await panel.get('[data-mic]').trigger('click')
    const first = FakeRecognition.instances[0] as FakeRecognition
    expect(first.lang).toBe('bn-BD')

    first.onerror?.({ error: 'language-not-supported' })
    first.onend?.()

    const second = FakeRecognition.instances[1] as FakeRecognition
    expect(second.lang).toBe('bn-IN')
    expect(panel.find('[aria-live="polite"]').text()).not.toContain('language')
  })

  it('reads a reply with a Bangla voice when the device has one', async () => {
    stored['anatolab.tutor.readAloud'] = '1'
    const synth = installSpeech([
      fakeVoice('Google UK English Female', 'en-GB'),
      fakeVoice('Google বাংলা', 'bn-BD'),
    ])
    const panel = mountPanel()

    await askQuestion(panel, 'এটি কী কাজ করে?')

    expect(synth.speak).toHaveBeenCalledTimes(1)
    const utterance = synth.speak.mock.calls[0]?.[0] as FakeUtterance
    expect(utterance.voice?.lang).toBe('bn-BD')
    expect(panel.find('[data-no-voice]').exists()).toBe(false)
  })

  it('stays silent and says so when the device has no Bangla voice', async () => {
    stored['anatolab.tutor.readAloud'] = '1'
    const synth = installSpeech([fakeVoice('Google UK English Female', 'en-GB')])
    const panel = mountPanel()

    await askQuestion(panel, 'এটি কী কাজ করে?')

    expect(synth.speak).not.toHaveBeenCalled()
    expect(panel.get('[data-no-voice]').text()).toContain('বাংলা কণ্ঠস্বর নেই')
  })

  it('shows Bangla errors without a status code', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async () => jsonResponse(429, { message: 'Too Many Attempts.' })),
    )
    const panel = mountPanel()

    await askQuestion(panel, 'এটি কী কাজ করে?')

    expect(panel.get('[role="alert"]').text()).toContain('অল্প সময়ে অনেক প্রশ্ন')
    expect(panel.text()).not.toContain('429')
  })
})
