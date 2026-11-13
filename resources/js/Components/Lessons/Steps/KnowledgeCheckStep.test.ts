import { afterEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { shallowRef } from 'vue'
import KnowledgeCheckStep from './KnowledgeCheckStep.vue'
import {
  KNOWLEDGE_CHECK_KEY,
  KnowledgeCheckError,
  useLessonProgress,
  type KnowledgeCheckBridge,
} from '@/composables/useLessonProgress'
import { setTestLocale } from '@/Components/Lessons/testing/i18nPage'
import type { KnowledgeCheckAnswer, KnowledgeCheckVerdict, LessonStep } from '@/types/lessons'

// Real catalogs for useI18n (handover 19).
vi.mock('@inertiajs/vue3', async () => ({
  usePage: (await import('@/Components/Lessons/testing/i18nPage')).useTestPage,
}))

/**
 * The graded knowledge check (handover 18, W2-PAGES-B).
 *
 * The component never knows the answer: it sends an option id through the
 * page's bridge and renders whatever verdict comes back. These tests pin that
 * round trip, and that nothing is marked right or wrong before it.
 */

const STEP: LessonStep = {
  index: 4,
  type: 'knowledge_check',
  label: 'Knowledge check',
  title: 'Check yourself',
  payload: {
    prompt: 'Which chamber pushes blood into the aorta?',
    reference: 'demo.aorta',
    options: [
      { id: '11', label: 'The right atrium' },
      { id: '12', label: 'The left ventricle' },
      { id: '13', label: 'The left atrium' },
    ],
  },
}

const RIGHT: KnowledgeCheckVerdict = {
  wasCorrect: true,
  correctLabel: 'The left ventricle',
  explanation: 'The left ventricle pushes blood into the aorta.',
}

const WRONG: KnowledgeCheckVerdict = { ...RIGHT, wasCorrect: false }

function bridge(
  check: KnowledgeCheckBridge['check'],
  answers: Record<number, KnowledgeCheckAnswer> = {},
): KnowledgeCheckBridge {
  return { answers: shallowRef(answers), check }
}

function render(step: LessonStep = STEP, provided: KnowledgeCheckBridge | null = null) {
  return mount(KnowledgeCheckStep, {
    props: { step, structures: [] },
    global: { provide: provided === null ? {} : { [KNOWLEDGE_CHECK_KEY as symbol]: provided } },
  })
}

function radios(page: ReturnType<typeof render>) {
  return page.findAll('[role="radio"]')
}

function checkButton(page: ReturnType<typeof render>) {
  const found = page.findAll('button').find((button) => button.text().includes('Check answer'))
  if (found === undefined) throw new Error('No "Check answer" button.')
  return found
}

afterEach(() => {
  vi.unstubAllGlobals()
  setTestLocale('en')
})

describe('before answering', () => {
  it('lists every option as a radio and marks none of them', () => {
    const page = render(STEP, bridge(vi.fn()))

    expect(radios(page)).toHaveLength(3)
    expect(radios(page).map((radio) => radio.attributes('data-state'))).toEqual([
      'idle',
      'idle',
      'idle',
    ])
    expect(page.text()).not.toContain('Correct')
  })

  it('keeps "Check answer" disabled until an option is chosen', async () => {
    const page = render(STEP, bridge(vi.fn()))

    expect(checkButton(page).attributes('disabled')).toBeDefined()

    await radios(page)[1]?.trigger('click')

    expect(radios(page)[1]?.attributes('aria-checked')).toBe('true')
    expect(checkButton(page).attributes('disabled')).toBeUndefined()
  })

  it('moves the choice with the arrow keys', async () => {
    const page = render(STEP, bridge(vi.fn()))

    await radios(page)[0]?.trigger('click')
    await radios(page)[0]?.trigger('keydown', { key: 'ArrowDown' })

    expect(radios(page)[1]?.attributes('aria-checked')).toBe('true')
  })
})

describe('answering', () => {
  it('sends the step index and the chosen option id, and nothing else', async () => {
    const check = vi.fn().mockResolvedValue(RIGHT)
    const page = render(STEP, bridge(check))

    await radios(page)[1]?.trigger('click')
    await checkButton(page).trigger('click')
    await flushPromises()

    expect(check).toHaveBeenCalledWith(4, '12')
  })

  it('shows a right answer as correct, with the explanation', async () => {
    const page = render(STEP, bridge(vi.fn().mockResolvedValue(RIGHT)))

    await radios(page)[1]?.trigger('click')
    await checkButton(page).trigger('click')
    await flushPromises()

    expect(page.text()).toContain('Correct')
    expect(page.text()).toContain('The left ventricle pushes blood into the aorta.')
    expect(radios(page)[1]?.attributes('data-state')).toBe('correct')
    expect(page.findAll('button').some((b) => b.text().includes('Check answer'))).toBe(false)
  })

  it('marks a wrong pick and reveals the right one only from the verdict', async () => {
    const page = render(STEP, bridge(vi.fn().mockResolvedValue(WRONG)))

    await radios(page)[0]?.trigger('click')
    await checkButton(page).trigger('click')
    await flushPromises()

    expect(page.text()).toContain('Not quite')
    expect(page.text()).toContain('The answer is: The left ventricle')
    expect(radios(page).map((radio) => radio.attributes('data-state'))).toEqual([
      'wrong',
      'correct',
      'muted',
    ])
  })

  it('locks the options once answered', async () => {
    const check = vi.fn().mockResolvedValue(WRONG)
    const page = render(STEP, bridge(check))

    await radios(page)[0]?.trigger('click')
    await checkButton(page).trigger('click')
    await flushPromises()
    await radios(page)[2]?.trigger('click')

    expect(radios(page)[0]?.attributes('aria-checked')).toBe('true')
    expect(check).toHaveBeenCalledTimes(1)
  })

  it('explains a failure and lets the student try again', async () => {
    const check = vi
      .fn()
      .mockRejectedValueOnce(new KnowledgeCheckError('lessons.check.error_network'))
      .mockResolvedValueOnce(RIGHT)
    const page = render(STEP, bridge(check))

    await radios(page)[1]?.trigger('click')
    await checkButton(page).trigger('click')
    await flushPromises()

    expect(page.find('[role="alert"]').text()).toContain('We could not send that answer.')

    await checkButton(page).trigger('click')
    await flushPromises()

    expect(page.text()).toContain('Correct')
  })

  it('remembers an answer given earlier in the visit', () => {
    const page = render(STEP, bridge(vi.fn(), { 4: { optionId: '12', verdict: RIGHT } }))

    expect(radios(page)[1]?.attributes('data-state')).toBe('correct')
    expect(page.text()).toContain('Correct')
  })
})

describe('a check with no graded question', () => {
  it('renders as a self-check with nothing to click', () => {
    const step: LessonStep = { ...STEP, payload: { ...STEP.payload, options: [] } } as LessonStep
    const page = render(step, bridge(vi.fn()))

    expect(page.text()).toContain('Which chamber pushes blood into the aorta?')
    expect(page.text()).toContain('self-check')
    expect(page.findAll('button')).toHaveLength(0)
  })
})

describe('useLessonProgress().checkKnowledge', () => {
  it('posts the option id to the step endpoint and remembers the verdict', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: () => Promise.resolve({ data: RIGHT }),
    })
    vi.stubGlobal('fetch', fetchMock)

    const lesson = useLessonProgress('blood-circulation')
    const verdict = await lesson.checkKnowledge(4, '12')

    expect(fetchMock).toHaveBeenCalledWith(
      '/api/v1/lessons/blood-circulation/steps/4/check',
      expect.objectContaining({ method: 'POST', body: JSON.stringify({ option: 12 }) }),
    )
    expect(verdict).toEqual(RIGHT)
    expect(lesson.answers.value[4]).toEqual({ optionId: '12', verdict: RIGHT })
  })

  it('turns a failed response into a readable error', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: false, status: 500 }))

    await expect(useLessonProgress('x').checkKnowledge(1, '2')).rejects.toBeInstanceOf(
      KnowledgeCheckError,
    )
  })

  it('names the failure by catalog key, so the step can say it in the reader’s language', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: false, status: 429 }))

    await expect(useLessonProgress('x').checkKnowledge(1, '2')).rejects.toMatchObject({
      key: 'lessons.check.error_rate',
    })
  })
})

describe('in Bangla (handover 19)', () => {
  it('labels the options ক, খ, গ and speaks Bangla around the server’s verdict', async () => {
    setTestLocale('bn')
    const check = vi.fn().mockResolvedValue(WRONG)
    const page = render(STEP, bridge(check))

    expect(radios(page).map((radio) => radio.text().charAt(0))).toEqual(['ক', 'খ', 'গ'])

    await radios(page)[0]?.trigger('click')
    const submit = page.findAll('button').find((button) => button.text() === 'উত্তর যাচাই করুন')
    expect(submit).toBeDefined()
    await submit?.trigger('click')
    await flushPromises()

    expect(page.text()).toContain('ঠিক হয়নি')
    expect(page.text()).toContain('উত্তরটি হলো:')
    expect(page.text()).not.toMatch(/Check answer|Not quite/)
  })

  it('reports a failed check in Bangla', async () => {
    setTestLocale('bn')
    const check = vi.fn().mockRejectedValue(new KnowledgeCheckError('lessons.check.error_network'))
    const page = render(STEP, bridge(check))

    await radios(page)[1]?.trigger('click')
    await page.findAll('button').at(-1)?.trigger('click')
    await flushPromises()

    expect(page.find('[role="alert"]').text()).toBe(
      'উত্তরটি পাঠানো যায়নি। ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।',
    )
  })
})
