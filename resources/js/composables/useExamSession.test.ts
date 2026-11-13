import { describe, expect, it, vi } from 'vitest'
import { createExamApi } from './useExamApi'
import { useExamSession } from './useExamSession'
import { builderInitialFromUrl, useExamBuilder } from './useExamBuilder'
import type { ExamScopes, ExamSession } from '@/types/exams'

/**
 * The wire contract with W2-EXAM-BE (C2): snake_case bodies, the right
 * URLs, and no correctness ever decided on the client.
 */

type Call = { url: string; method: string; body: Record<string, unknown> | null }

function fakeFetch(respond: (call: Call) => { status?: number; body?: unknown }) {
  const calls: Call[] = []
  const fetcher = vi.fn((input: RequestInfo | URL, init?: RequestInit) => {
    const call: Call = {
      url: String(input),
      method: init?.method ?? 'GET',
      body:
        typeof init?.body === 'string' ? (JSON.parse(init.body) as Record<string, unknown>) : null,
    }
    calls.push(call)
    const { status = 200, body } = respond(call)
    const text = body === undefined ? '' : JSON.stringify(body)

    return Promise.resolve(
      new Response(status === 204 ? null : text, {
        status,
        headers: { 'Content-Type': 'application/json' },
      }),
    )
  }) as unknown as typeof fetch

  return { calls, fetcher }
}

function session(overrides: Partial<ExamSession> = {}): ExamSession {
  return {
    id: 'abc-123',
    title: 'Heart exam',
    mode: 'exam',
    status: 'in_progress',
    passMark: 70,
    timeLimitSeconds: 600,
    startedAt: '2026-09-25T10:00:00Z',
    expiresAt: '2026-09-25T10:10:00Z',
    remainingSeconds: 600,
    proctored: false,
    questions: [
      {
        id: '11',
        type: 'mcq',
        question: 'Which chamber pumps to the aorta?',
        difficulty: 1,
        organSlug: 'heart',
        options: [
          { id: '101', label: 'Left ventricle', value: 'lv' },
          { id: '102', label: 'Right atrium', value: 'ra' },
        ],
      },
      {
        id: '12',
        type: 'spatial',
        question: 'Find the left ventricle.',
        difficulty: 2,
        organSlug: 'heart',
        options: [],
      },
    ],
    organs: {},
    answers: {},
    ...overrides,
  }
}

describe('useExamSession', () => {
  it('posts an answer with the C2 snake_case keys and no answer key', async () => {
    const { calls, fetcher } = fakeFetch(() => ({ body: { data: { recorded: true } } }))
    let now = 0
    const exam = useExamSession(session(), { api: createExamApi(fetcher), now: () => now })

    now = 4200
    await exam.answer({ optionId: '101' })

    expect(calls).toHaveLength(1)
    expect(calls[0]?.url).toBe('/api/v1/assessments/abc-123/answers')
    expect(calls[0]?.method).toBe('POST')
    expect(calls[0]?.body).toEqual({
      question_id: 11,
      selected_option_id: 101,
      selected_structure_id: null,
      answer_text: null,
      time_spent_ms: 4200,
      hint_used: false,
      flagged: false,
    })
    expect(Object.keys(calls[0]?.body ?? {})).not.toContain('is_correct')
    expect(exam.answered['11']).toBe(true)
    expect(exam.answeredCount.value).toBe(1)
  })

  it('sends a spatial pick as selected_structure_id', async () => {
    const { calls, fetcher } = fakeFetch(() => ({ body: { data: { recorded: true } } }))
    const exam = useExamSession(session(), { api: createExamApi(fetcher) })

    exam.next()
    await exam.answer({ structureId: '7' })

    expect(calls[0]?.body).toMatchObject({ question_id: 12, selected_structure_id: 7 })
  })

  it('keeps practice feedback from the server and locks the question', async () => {
    const feedback = {
      wasCorrect: false,
      correctLabel: 'Left ventricle',
      explanation: 'LV → aorta.',
    }
    const { fetcher } = fakeFetch(() => ({ body: { data: { recorded: true, feedback } } }))
    const exam = useExamSession(session({ mode: 'practice', timeLimitSeconds: null }), {
      api: createExamApi(fetcher),
    })

    const returned = await exam.answer({ optionId: '102' })

    expect(returned).toEqual(feedback)
    expect(exam.currentFeedback.value).toEqual(feedback)
    expect(exam.locked.value).toBe(true)
    expect(exam.correctSoFar.value).toBe(0)
  })

  it('re-posts an answered question with flagged when it is flagged in exam mode', async () => {
    const { calls, fetcher } = fakeFetch(() => ({ body: { data: { recorded: true } } }))
    const exam = useExamSession(session(), { api: createExamApi(fetcher) })

    await exam.answer({ optionId: '101' })
    await exam.toggleFlag()

    expect(exam.flagged['11']).toBe(true)
    expect(exam.flaggedCount.value).toBe(1)
    expect(calls[1]?.body).toMatchObject({
      question_id: 11,
      selected_option_id: 101,
      flagged: true,
    })
  })

  it('syncs a flag on an unanswered exam question on its own, with no selection', async () => {
    const { calls, fetcher } = fakeFetch(() => ({ body: { data: { recorded: true } } }))
    const exam = useExamSession(session(), { api: createExamApi(fetcher) })

    await exam.toggleFlag()

    expect(exam.flagged['11']).toBe(true)
    expect(calls).toHaveLength(1)
    expect(calls[0]?.body).toEqual({
      question_id: 11,
      time_spent_ms: 0,
      hint_used: false,
      flagged: true,
    })
    expect(exam.answered['11']).toBe(false)
  })

  it('rolls a failed answer back and surfaces the server message', async () => {
    const { fetcher } = fakeFetch(() => ({
      status: 422,
      body: {
        message: 'Invalid',
        errors: { question_id: ['That question is not in this session.'] },
      },
    }))
    const exam = useExamSession(session(), { api: createExamApi(fetcher) })

    await exam.answer({ optionId: '101' })

    expect(exam.choices['11']).toBeUndefined()
    expect(exam.answered['11']).toBe(false)
    expect(exam.error.value).toBe('That question is not in this session.')
  })

  it('seeds answered and flagged state from the session', () => {
    const exam = useExamSession(session({ answers: { '12': { answered: true, flagged: true } } }), {
      api: createExamApi(fakeFetch(() => ({})).fetcher),
    })

    expect(exam.answeredCount.value).toBe(1)
    expect(exam.unansweredCount.value).toBe(1)
    expect(exam.flaggedCount.value).toBe(1)
  })

  it('submits to /submit and posts integrity events with type and detail', async () => {
    const result = { id: 'abc-123', percent: 80 }
    const { calls, fetcher } = fakeFetch((call) =>
      call.url.endsWith('/integrity') ? { status: 204 } : { body: { data: result } },
    )
    const exam = useExamSession(session(), { api: createExamApi(fetcher) })

    await exam.reportIntegrity('tab_hidden', { count: 2 })
    const submitted = await exam.submit()

    expect(calls[0]).toMatchObject({
      url: '/api/v1/assessments/abc-123/integrity',
      body: { type: 'tab_hidden', detail: { count: 2 } },
    })
    expect(calls[1]?.url).toBe('/api/v1/assessments/abc-123/submit')
    expect(submitted).toEqual(result)
    expect(exam.locked.value).toBe(true)
  })

  it('navigates within bounds only', () => {
    const exam = useExamSession(session(), { api: createExamApi(fakeFetch(() => ({})).fetcher) })

    exam.prev()
    expect(exam.index.value).toBe(0)
    exam.next()
    exam.next()
    expect(exam.index.value).toBe(1)
    expect(exam.isLast.value).toBe(true)
    exam.goTo(0)
    expect(exam.isFirst.value).toBe(true)
  })
})

describe('useExamBuilder', () => {
  const scopes: ExamScopes = {
    organs: [
      {
        slug: 'heart',
        name: 'Heart',
        system: { slug: 'cardiovascular', name: 'Cardiovascular' },
        questionCount: 24,
        thumbnailUrl: null,
        accentColor: '#e3705a',
      },
    ],
    systems: [{ slug: 'cardiovascular', name: 'Cardiovascular', organCount: 1, questionCount: 24 }],
  }

  it('builds the POST /api/v1/assessments body', async () => {
    const { calls, fetcher } = fakeFetch(() => ({ status: 201, body: { data: session() } }))
    const builder = useExamBuilder(scopes, { api: createExamApi(fetcher) })

    expect(builder.payload.value).toEqual({
      scope_type: 'organ',
      scope_slug: 'heart',
      mode: 'practice',
      question_count: 10,
      timed: false,
      proctored: false,
    })

    builder.mode.value = 'exam'
    builder.proctored.value = true
    builder.count.value = 20
    builder.difficulty.value = '2'
    await builder.start()

    expect(calls[0]).toMatchObject({
      url: '/api/v1/assessments',
      method: 'POST',
      body: {
        scope_type: 'organ',
        scope_slug: 'heart',
        mode: 'exam',
        question_count: 20,
        difficulty: 2,
        timed: true,
        proctored: true,
      },
    })
  })

  it('never proctors practice and sends no slug for the adaptive mix', () => {
    const builder = useExamBuilder(scopes)

    builder.proctored.value = true
    builder.scope.value = 'mixed'

    expect(builder.payload.value).toMatchObject({
      scope_type: 'mixed',
      scope_slug: null,
      proctored: false,
    })
    expect(builder.timeLimitMinutes.value).toBeNull()
  })

  it('preselects the organ and mode from the "Take as exam" link, ignoring unknown slugs', () => {
    const preset = useExamBuilder(scopes, {
      initial: builderInitialFromUrl('?scope=organ&slug=heart&mode=exam'),
    })
    expect(preset.scope.value).toBe('organ')
    expect(preset.organSlug.value).toBe('heart')
    expect(preset.mode.value).toBe('exam')

    const unknown = useExamBuilder(scopes, {
      initial: builderInitialFromUrl('?scope=system&slug=nope'),
    })
    expect(unknown.scope.value).toBe('organ')
    expect(unknown.mode.value).toBe('practice')
  })
})
