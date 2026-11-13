import { beforeEach, afterEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, nextTick } from 'vue'
import { mount } from '@vue/test-utils'
import Show from './Show.vue'
import { createOrgan, createStructure } from '@/anatomy/testing/fixtures'
import { lastFakeViewer, resetFakeViewers } from '@/testing/fakeAnatomyViewer'
import { setTestLocale } from '@/Components/Lessons/testing/i18nPage'
import type { AttemptVerdict, QuizDto } from '@/types/quiz'

/**
 * The page's contract with the rest of the platform.
 *
 * Three things here are why handover 07 exists: the viewer is put in quiz mode
 * and told nothing about correctness until the server has ruled, a miss
 * reveals the right structure in green, and the whole round is answerable with
 * no 3D at all.
 */
vi.mock('@/anatomy', async () => {
  const { createFakeAnatomyModule } = await import('@/testing/fakeAnatomyViewer')
  return createFakeAnatomyModule()
})

vi.mock('@inertiajs/vue3', async () => ({
  usePage: (await import('@/Components/Lessons/testing/i18nPage')).useTestPage,
  Head: defineComponent({ render: () => null }),
  Link: defineComponent({ render: () => null }),
  router: { visit: vi.fn() },
}))

const ANSWER = createStructure({
  id: 'str_answer',
  name: 'Left Ventricle',
  anchorPosition: [1, 0, 0],
})
const DECOY = createStructure({
  id: 'str_decoy',
  slug: 'right-atrium',
  name: 'Right Atrium',
  anchorPosition: [-1, 0, 0],
})

const QUIZ: QuizDto = {
  slug: 'heart',
  title: 'Heart quiz',
  questionCount: 1,
  organ: createOrgan({ structures: [ANSWER, DECOY] }),
  questions: [
    {
      id: '1',
      type: 'spatial',
      question: 'Find the left ventricle.',
      difficulty: 1,
      hint: null,
      options: [],
    },
  ],
}

function respondWith(verdict: Partial<AttemptVerdict>): void {
  vi.stubGlobal(
    'fetch',
    vi.fn().mockResolvedValue({
      ok: true,
      status: 200,
      json: () =>
        Promise.resolve({
          data: {
            attemptId: '1',
            isCorrect: false,
            correctStructureId: null,
            correctOptionId: null,
            explanation: null,
            masteryDelta: null,
            ...verdict,
          },
        }),
    }),
  )
}

/** Flush the answer round-trip: two microtask turns plus a render. */
async function settle(): Promise<void> {
  await Promise.resolve()
  await Promise.resolve()
  await nextTick()
}

beforeEach(() => {
  resetFakeViewers()
  vi.useFakeTimers()
})

afterEach(() => {
  vi.useRealTimers()
  vi.unstubAllGlobals()
  setTestLocale('en')
})

it('mounts the viewer in quiz mode', () => {
  // Quiz mode is what makes a click report `structure:picked` without leaving
  // a sticky selection a student could copy from (AnatomyViewer.setMode).
  const page = mount(Show, { props: { quiz: QUIZ }, attachTo: document.body })

  expect(lastFakeViewer().options.initialMode).toBe('quiz')

  page.unmount()
})

it('tells the viewer nothing about correctness before the server has ruled', async () => {
  respondWith({ isCorrect: false, correctStructureId: ANSWER.id })
  const page = mount(Show, { props: { quiz: QUIZ }, attachTo: document.body })
  const viewer = lastFakeViewer()

  viewer.emit('structure:picked', { structure: DECOY, pointer: { x: 0, y: 0 } })

  expect(viewer.calls.filter((call) => call.startsWith('flashStructure'))).toEqual([])

  await settle()
  page.unmount()
})

it('flashes the pick red and the answer green on a miss', async () => {
  // The audited behaviour, and the reason it exists: a student told only that
  // they were wrong has learned nothing (docs/project-context.md §2.4).
  respondWith({ isCorrect: false, correctStructureId: ANSWER.id })
  const page = mount(Show, { props: { quiz: QUIZ }, attachTo: document.body })
  const viewer = lastFakeViewer()

  viewer.emit('structure:picked', { structure: DECOY, pointer: { x: 0, y: 0 } })
  await settle()

  expect(viewer.calls).toContain(`flashStructure:${DECOY.id}:false`)
  expect(viewer.calls).toContain(`flashStructure:${ANSWER.id}:true`)

  page.unmount()
})

it('flashes only the pick when it was right', async () => {
  respondWith({ isCorrect: true, correctStructureId: ANSWER.id })
  const page = mount(Show, { props: { quiz: QUIZ }, attachTo: document.body })
  const viewer = lastFakeViewer()

  viewer.emit('structure:picked', { structure: ANSWER, pointer: { x: 0, y: 0 } })
  await settle()

  expect(viewer.calls.filter((call) => call.startsWith('flashStructure'))).toEqual([
    `flashStructure:${ANSWER.id}:true`,
  ])

  page.unmount()
})

it('names the correct structure in text, not only as a coloured ring', async () => {
  // A ring is invisible to a screen reader and to anyone whose model 404'd
  // (docs/architecture.md §5.4 rule 5).
  respondWith({
    isCorrect: false,
    correctStructureId: ANSWER.id,
    explanation: 'It drives the systemic circulation.',
  })
  const page = mount(Show, { props: { quiz: QUIZ }, attachTo: document.body })

  lastFakeViewer().emit('structure:picked', { structure: DECOY, pointer: { x: 0, y: 0 } })
  await settle()

  expect(page.text()).toContain('Left Ventricle')
  expect(page.text()).toContain('It drives the systemic circulation.')

  page.unmount()
})

it('answers a spatial question from the keyboard with no canvas involved', async () => {
  respondWith({ isCorrect: true, correctStructureId: ANSWER.id })
  const page = mount(Show, { props: { quiz: QUIZ }, attachTo: document.body })

  const button = page.findAll('button').find((candidate) => candidate.text() === ANSWER.name)

  expect(button).toBeDefined()
  await button?.trigger('click')
  await settle()

  expect(lastFakeViewer().calls).toContain(`flashStructure:${ANSWER.id}:true`)

  page.unmount()
})

it('waits for the student to continue rather than moving on by itself', async () => {
  // Handover 18: no auto-advance — the verdict stays until Continue.
  respondWith({ isCorrect: true, correctStructureId: ANSWER.id })
  const page = mount(Show, { props: { quiz: QUIZ }, attachTo: document.body })

  lastFakeViewer().emit('structure:picked', { structure: ANSWER, pointer: { x: 0, y: 0 } })
  await settle()

  vi.advanceTimersByTime(60_000)
  await nextTick()

  expect(page.text()).not.toContain('Round complete')
  expect(page.text()).toContain('Correct')

  const next = page.findAll('button').find((candidate) => candidate.text().includes('See results'))
  expect(next).toBeDefined()
  await next?.trigger('click')

  expect(page.text()).toContain('Round complete')
  expect(page.text()).toContain('1')

  page.unmount()
})

it('continues with the Enter key once a verdict is showing', async () => {
  respondWith({ isCorrect: false, correctStructureId: ANSWER.id })
  const page = mount(Show, { props: { quiz: QUIZ }, attachTo: document.body })

  window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter' }))
  await nextTick()
  expect(page.text()).not.toContain('Round complete')

  lastFakeViewer().emit('structure:picked', { structure: DECOY, pointer: { x: 0, y: 0 } })
  await settle()

  window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter' }))
  await nextTick()

  expect(page.text()).toContain('Round complete')

  page.unmount()
})

it('reviews every question at the end: your answer, the right one, and why', async () => {
  respondWith({
    isCorrect: false,
    correctStructureId: ANSWER.id,
    explanation: 'It drives the systemic circulation.',
  })
  const page = mount(Show, { props: { quiz: QUIZ }, attachTo: document.body })

  lastFakeViewer().emit('structure:picked', { structure: DECOY, pointer: { x: 0, y: 0 } })
  await settle()
  await page
    .findAll('button')
    .find((candidate) => candidate.text().includes('See results'))
    ?.trigger('click')

  const review = page.find('[aria-labelledby="round-review"]')
  expect(review.text()).toContain('Find the left ventricle.')
  expect(review.text()).toContain('Right Atrium')
  expect(review.text()).toContain('Left Ventricle')
  expect(review.text()).toContain('It drives the systemic circulation.')

  page.unmount()
})

it('states what a hint costs before showing it', async () => {
  const hinted: QuizDto = {
    ...QUIZ,
    questions: [{ ...QUIZ.questions[0]!, hint: 'It has the thickest wall.' }],
  }
  const page = mount(Show, { props: { quiz: hinted }, attachTo: document.body })

  await page
    .findAll('button')
    .find((candidate) => candidate.text().includes('Need a hint?'))
    ?.trigger('click')

  expect(page.text()).toContain('count for less')
  expect(page.text()).not.toContain('It has the thickest wall.')

  await page
    .findAll('button')
    .find((candidate) => candidate.text().includes('Show the hint'))
    ?.trigger('click')

  expect(page.text()).toContain('It has the thickest wall.')

  page.unmount()
})

it('shows the structure list on screen when asked to answer from a list', async () => {
  respondWith({ isCorrect: true, correctStructureId: ANSWER.id })
  const page = mount(Show, { props: { quiz: QUIZ }, attachTo: document.body })

  expect(page.find('ul.sr-only').exists()).toBe(true)

  await page.find('[role="switch"]').trigger('click')

  expect(page.find('ul.sr-only').exists()).toBe(false)
  const visible = page.findAll('button').find((candidate) => candidate.text() === DECOY.name)
  expect(visible?.isVisible()).toBe(true)

  page.unmount()
})

it('disposes the viewer when the page goes away', () => {
  const page = mount(Show, { props: { quiz: QUIZ }, attachTo: document.body })
  const viewer = lastFakeViewer()

  page.unmount()

  expect(viewer.disposeCount).toBe(1)
})

describe('in Bangla (handover 19)', () => {
  const BN_QUIZ: QuizDto = {
    ...QUIZ,
    title: 'হৃৎপিণ্ড কুইজ',
    questionCount: 2,
    questions: [
      {
        id: '7',
        type: 'mcq',
        question: 'কোন প্রকোষ্ঠ মহাধমনিতে রক্ত পাঠায়?',
        difficulty: 2,
        hint: null,
        options: [
          { id: '71', label: 'ডান অলিন্দ', value: 'right-atrium' },
          { id: '72', label: 'বাম নিলয়', value: 'left-ventricle' },
        ],
      },
    ],
  }

  it('runs an MCQ round in Bangla with Bangla digits and ক/খ option letters', async () => {
    setTestLocale('bn')
    respondWith({
      isCorrect: false,
      correctOptionId: '72',
      explanation: 'বাম নিলয় মহাধমনিতে রক্ত পাঠায়।',
    })
    const page = mount(Show, { props: { quiz: BN_QUIZ }, attachTo: document.body })

    expect(page.text()).toContain('প্রশ্ন ১')
    expect(page.text()).toContain('/ ১')
    expect(page.text()).toContain('০টি সঠিক')
    expect(page.text()).toContain('বহুনির্বাচনি')
    expect(page.text()).toContain('স্তর ২')

    const choices = page.find('[aria-label="বিকল্পসমূহ"]').findAll('button')
    expect(choices.map((choice) => choice.text().charAt(0))).toEqual(['ক', 'খ'])

    await choices[0]?.trigger('click')
    await settle()

    expect(page.text()).toContain('ঠিক হয়নি')
    expect(page.text()).toContain('সঠিক উত্তর:')
    expect(page.text()).toContain('বাম নিলয়')

    await page
      .findAll('button')
      .find((candidate) => candidate.text().includes('ফলাফল দেখুন'))
      ?.trigger('click')

    expect(page.text()).toContain('রাউন্ড শেষ')
    expect(page.text()).toContain('১টির মধ্যে ০টি সঠিক')
    expect(page.find('[aria-labelledby="round-review"]').text()).toContain('আপনার উত্তর')
    expect(page.text()).not.toMatch(/Question|correct|Continue|See results/)

    page.unmount()
  })

  it('sends a Bangla short answer verbatim for the server to grade', async () => {
    setTestLocale('bn')
    respondWith({ isCorrect: true })
    const quiz: QuizDto = {
      ...BN_QUIZ,
      questions: [
        {
          id: '9',
          type: 'short_answer',
          question: 'হৃৎপিণ্ডের কোন প্রকোষ্ঠের প্রাচীর সবচেয়ে পুরু?',
          difficulty: 3,
          hint: null,
          options: [],
        },
      ],
    }
    const page = mount(Show, { props: { quiz }, attachTo: document.body })

    await page.find('textarea').setValue('বাম নিলয়')
    await page.find('form').trigger('submit')
    await settle()

    const fetchMock = vi.mocked(fetch)
    const body = JSON.parse(String(fetchMock.mock.calls[0]?.[1]?.body)) as Record<string, unknown>
    expect(body.answerText).toBe('বাম নিলয়')
    expect(page.text()).toContain('সংক্ষিপ্ত উত্তর')
    expect(page.text()).toContain('সঠিক')

    page.unmount()
  })
})
