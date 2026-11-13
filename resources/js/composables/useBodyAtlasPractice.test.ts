import { describe, expect, it, vi } from 'vitest'
import { ATLAS_PRACTICE_QUESTION_COUNT, useBodyAtlasPractice } from './useBodyAtlasPractice'

vi.mock('@inertiajs/vue3', () => ({ router: { visit: vi.fn() } }))

function respond(status: number, body: unknown = {}): typeof fetch {
  return vi.fn(
    async () => new Response(JSON.stringify(body), { status }),
  ) as unknown as typeof fetch
}

describe('useBodyAtlasPractice', () => {
  it('starts an organ practice session and visits it', async () => {
    const fetcher = respond(201, { data: { id: 'abc-123' } })
    const visit = vi.fn()
    const practice = useBodyAtlasPractice({ fetcher, visit })

    await practice.start('heart')

    const [url, init] = vi.mocked(fetcher).mock.calls[0]!
    expect(url).toBe('/api/v1/assessments')
    expect(init?.method).toBe('POST')
    expect(JSON.parse(String(init?.body))).toEqual({
      scope_type: 'organ',
      scope_slug: 'heart',
      mode: 'practice',
      question_count: ATLAS_PRACTICE_QUESTION_COUNT,
      timed: false,
      proctored: false,
    })
    expect(visit).toHaveBeenCalledWith('/exams/abc-123')
    expect(practice.starting.value).toBeNull()
    expect(practice.error.value).toBeNull()
  })

  it('hides itself when the assessment endpoint does not exist', async () => {
    const visit = vi.fn()
    const practice = useBodyAtlasPractice({ fetcher: respond(404), visit })

    await practice.start('heart')

    expect(practice.available.value).toBe(false)
    expect(practice.error.value).toBeNull()
    expect(visit).not.toHaveBeenCalled()
  })

  it('explains a pool too small to fill a session', async () => {
    const practice = useBodyAtlasPractice({ fetcher: respond(422), visit: vi.fn() })

    await practice.start('heart')

    expect(practice.available.value).toBe(true)
    expect(practice.error.value).toBe('atlas.practice.not_enough')
  })

  it('reports a transport failure without throwing', async () => {
    const fetcher = vi.fn(async () => {
      throw new TypeError('offline')
    }) as unknown as typeof fetch
    const practice = useBodyAtlasPractice({ fetcher, visit: vi.fn() })

    await practice.start('heart')

    expect(practice.error.value).toBe('atlas.practice.offline')
    expect(practice.starting.value).toBeNull()
  })

  it('rejects a response without a session id', async () => {
    const visit = vi.fn()
    const practice = useBodyAtlasPractice({ fetcher: respond(201, { data: {} }), visit })

    await practice.start('heart')

    expect(visit).not.toHaveBeenCalled()
    expect(practice.error.value).not.toBeNull()
  })
})
