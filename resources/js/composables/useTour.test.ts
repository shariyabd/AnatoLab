import { describe, expect, it, vi } from 'vitest'
import { estimateMinutes, useTour } from './useTour'

function json(body: unknown, status = 200): Response {
  return new Response(body === null ? null : JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

describe('useTour', () => {
  it('sends progress events in the wire shape', async () => {
    const fetcher = vi.fn(async (_url: string, _init?: RequestInit) =>
      json({ data: { status: 'in_progress' } }),
    )
    const tours = useTour(fetcher as unknown as typeof fetch)

    await tours.progress('heart-in-five-minutes', { event: 'start' })
    await tours.progress('heart-in-five-minutes', { event: 'completed', stopKey: 'valves' })

    expect(
      fetcher.mock.calls.map(([url, init]) => [
        url,
        (init as RequestInit).method,
        (init as RequestInit).body,
      ]),
    ).toEqual([
      ['/api/v1/tours/heart-in-five-minutes/progress', 'PUT', '{"event":"start"}'],
      [
        '/api/v1/tours/heart-in-five-minutes/progress',
        'PUT',
        '{"event":"completed","stop_key":"valves"}',
      ],
    ])
  })

  it('maps assessment 204 and complete 409, and never throws', async () => {
    const responses = [json(null, 204), json({ message: 'x' }, 409), json({ data: [] })]
    const fetcher = vi.fn(
      async (_url: string, _init?: RequestInit) =>
        responses.shift() ?? Promise.reject(new Error('offline')),
    )
    const tours = useTour(fetcher as unknown as typeof fetch)

    expect(await tours.assessment('t')).toEqual({ ok: true, session: null })
    expect(await tours.complete('t')).toEqual({ ok: false, error: 'not_finished' })
    expect(await tours.list('heart')).toEqual([])
    expect(fetcher.mock.calls[2]![0]).toBe('/api/v1/tours?organ=heart')
    expect(await tours.show('t')).toBeNull()
  })

  it('rounds estimates up to whole minutes', () => {
    expect(estimateMinutes(275)).toBe(5)
    expect(estimateMinutes(300)).toBe(5)
    expect(estimateMinutes(10)).toBe(1)
  })
})
