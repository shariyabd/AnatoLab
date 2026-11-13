import { beforeEach, describe, expect, it, vi } from 'vitest'
import {
  FLASHCARD_BATCH_LIMIT,
  addFlashcards,
  describeFlashcards,
  startOrganPractice,
} from './exploreActions'

/**
 * The panel's two server actions, against the C2 and C4 contracts. A 404 is
 * "not in this build" and must be distinguishable from a real failure, because
 * the page hides the button on one and reports the other.
 */
function respond(status: number, body: unknown = {}): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

beforeEach(() => {
  document.head.innerHTML = '<meta name="csrf-token" content="test-token">'
})

describe('startOrganPractice', () => {
  it('asks for ten untimed practice questions on the organ, with the CSRF token', async () => {
    const fetcher = vi.fn().mockResolvedValue(respond(201, { data: { id: 'abc-123' } }))

    const result = await startOrganPractice('heart', fetcher)

    expect(result).toEqual({ ok: true, value: { id: 'abc-123' } })
    const [url, init] = fetcher.mock.calls[0] as [string, RequestInit]
    expect(url).toBe('/api/v1/assessments')
    expect(init.method).toBe('POST')
    expect((init.headers as Record<string, string>)['X-CSRF-TOKEN']).toBe('test-token')
    expect(JSON.parse(init.body as string)).toEqual({
      scope_type: 'organ',
      scope_slug: 'heart',
      mode: 'practice',
      question_count: 10,
      timed: false,
      proctored: false,
    })
  })

  it('reports a 404 as such, so the page can hide Quiz me', async () => {
    const result = await startOrganPractice('heart', vi.fn().mockResolvedValue(respond(404)))

    expect(result).toMatchObject({ ok: false, status: 404 })
  })

  it('passes the server’s own message through on a validation failure', async () => {
    const fetcher = vi.fn().mockResolvedValue(respond(422, { message: 'Not enough questions.' }))

    expect(await startOrganPractice('heart', fetcher)).toEqual({
      ok: false,
      status: 422,
      message: 'Not enough questions.',
    })
  })

  it('survives a network error', async () => {
    const result = await startOrganPractice(
      'heart',
      vi.fn().mockRejectedValue(new Error('offline')),
    )

    expect(result).toMatchObject({ ok: false, status: null })
  })
})

describe('addFlashcards', () => {
  it('posts one card per structure, as the server’s integer id', async () => {
    const fetcher = vi.fn().mockResolvedValue(respond(201))

    const outcome = await addFlashcards(['12', '13'], fetcher)

    expect(outcome).toEqual({ added: 2, existing: 0, failed: 0, unavailable: false })
    const bodies = fetcher.mock.calls.map(([, init]) =>
      JSON.parse((init as RequestInit).body as string),
    )
    expect(bodies).toEqual([{ structure_id: 12 }, { structure_id: 13 }])
  })

  it('caps an organ-wide add', async () => {
    const fetcher = vi.fn().mockResolvedValue(respond(201))

    await addFlashcards(
      Array.from({ length: 30 }, (_, index) => String(index)),
      fetcher,
    )

    expect(fetcher).toHaveBeenCalledTimes(FLASHCARD_BATCH_LIMIT)
  })

  it('tells added, already-present, failed and unavailable apart', async () => {
    const fetcher = vi
      .fn()
      .mockResolvedValueOnce(respond(201))
      .mockResolvedValueOnce(respond(422))
      .mockResolvedValueOnce(respond(500))
      .mockRejectedValueOnce(new Error('offline'))

    expect(await addFlashcards(['1', '2', '3', '4'], fetcher)).toEqual({
      added: 1,
      existing: 1,
      failed: 2,
      unavailable: false,
    })

    expect(await addFlashcards(['1'], vi.fn().mockResolvedValue(respond(404)))).toMatchObject({
      unavailable: true,
    })
  })

  it('counts C4’s 200 {created:false} as already in the deck', async () => {
    const fetcher = vi
      .fn()
      .mockResolvedValueOnce(respond(201, { data: { id: '1' }, created: true }))
      .mockResolvedValueOnce(respond(200, { data: { id: '2' }, created: false }))

    expect(await addFlashcards(['1', '2'], fetcher)).toEqual({
      added: 1,
      existing: 1,
      failed: 0,
      unavailable: false,
    })
  })
})

describe('describeFlashcards', () => {
  it('names a single structure and counts a batch', () => {
    const one = { added: 1, existing: 0, failed: 0, unavailable: false }
    const many = { added: 8, existing: 0, failed: 0, unavailable: false }

    expect(describeFlashcards(one, 'Aorta')).toBe('Added Aorta to your flashcards.')
    expect(describeFlashcards(many, null)).toBe('Added 8 structures to your flashcards.')
  })

  it('explains the cases where nothing was added', () => {
    expect(
      describeFlashcards({ added: 0, existing: 1, failed: 0, unavailable: false }, 'Aorta'),
    ).toBe('Aorta is already in your flashcards.')
    expect(describeFlashcards({ added: 0, existing: 0, failed: 0, unavailable: true }, null)).toBe(
      'Flashcards are not available yet.',
    )
  })
})
