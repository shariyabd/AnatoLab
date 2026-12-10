import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import TourAssessment from './TourAssessment.vue'
import { createOrgan, createStructure } from '@/anatomy/testing/fixtures'
import type { ExamSession } from '@/types/exams'

vi.mock('@inertiajs/vue3', async () => ({
  usePage: await import('@/Components/Explore/testing/i18nPage').then(
    ({ testPage }) =>
      () =>
        testPage,
  ),
  Link: defineComponent({
    props: { href: { type: String, required: true } },
    render(this: { $slots: { default?: () => unknown } }) {
      return h('a', this.$slots.default?.() as never)
    },
  }),
}))

const HEART = createOrgan({
  structures: [createStructure({ id: '41', slug: 'mitral-valve', name: 'Mitral valve' })],
})

const SESSION: ExamSession = {
  id: 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
  title: 'Tour check',
  mode: 'practice',
  status: 'in_progress',
  passMark: 70,
  timeLimitSeconds: null,
  startedAt: '2026-12-10T00:00:00Z',
  expiresAt: null,
  remainingSeconds: null,
  proctored: false,
  questions: [
    {
      id: '1',
      type: 'mcq',
      question: 'How many chambers does the human heart have?',
      difficulty: 1,
      organSlug: 'heart',
      options: [
        { id: '10', label: 'Two', value: 'a' },
        { id: '11', label: 'Four', value: 'b' },
      ],
    },
    {
      id: '2',
      type: 'spatial',
      question: 'Find the valve between the left atrium and the left ventricle.',
      difficulty: 1,
      organSlug: 'heart',
      options: [],
    },
  ],
  organs: { heart: HEART },
  answers: {},
}

let fetchMock: ReturnType<typeof vi.fn>
let verdicts: { wasCorrect: boolean; correctLabel: string; correctStructureId?: string }[]

function json(body: unknown): Response {
  return new Response(JSON.stringify(body), {
    status: 200,
    headers: { 'Content-Type': 'application/json' },
  })
}

beforeEach(() => {
  verdicts = [
    { wasCorrect: false, correctLabel: 'Four' },
    { wasCorrect: true, correctLabel: 'Mitral valve', correctStructureId: '41' },
  ]
  fetchMock = vi.fn(async (url: string) => {
    if (url.endsWith('/answers')) {
      return json({
        data: { recorded: true, feedback: { ...verdicts.shift()!, explanation: null } },
      })
    }
    if (url.endsWith('/submit')) return json({ data: { id: SESSION.id, score: 1, maxScore: 2 } })
    throw new Error(url)
  })
  vi.stubGlobal('fetch', fetchMock)
})

afterEach(() => vi.unstubAllGlobals())

describe('TourAssessment', () => {
  it('shows the server verdict per answer, then submits once and reports the server score', async () => {
    const wrapper = mount(TourAssessment, { props: { session: SESSION }, attachTo: document.body })

    await wrapper.get('[data-option-key="1"]').trigger('click')
    await flushPromises()

    // The verdict and the right answer are whatever `answer` returned.
    expect(wrapper.get('.exam-feedback').text()).toContain('Four')
    await wrapper.get('.exam-feedback button').trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('Find the valve between the left atrium')
    const structure = wrapper
      .findAll('button')
      .find((button) => button.text().includes('Mitral valve'))
    await structure!.trigger('click')
    await flushPromises()

    const answers = fetchMock.mock.calls
      .filter(([url]) => String(url).endsWith('/answers'))
      .map(([, init]) => JSON.parse(String((init as RequestInit).body)))
    expect(answers).toMatchObject([
      { question_id: 1, selected_option_id: 10 },
      { question_id: 2, selected_structure_id: 41 },
    ])

    await wrapper.get('.exam-feedback button').trigger('click')
    await flushPromises()

    expect(fetchMock.mock.calls.filter(([url]) => String(url).endsWith('/submit'))).toHaveLength(1)
    expect(wrapper.emitted('submitted')).toHaveLength(1)
    expect(wrapper.get('[data-tour-assessment-result]').text()).toBe('1 of 2 correct')
    wrapper.unmount()
  })

  it('carries no answer key into the page', () => {
    const wrapper = mount(TourAssessment, { props: { session: SESSION } })
    const html = wrapper.html()

    for (const key of ['isCorrect', 'is_correct', 'correctOptionId', 'correct_option_id']) {
      expect(html).not.toContain(key)
    }
    expect(JSON.stringify(SESSION)).not.toMatch(/correct/i)
  })
})
