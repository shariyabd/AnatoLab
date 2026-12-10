import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { useShowMe } from './useShowMe'

/**
 * Handover 30 phase 5: the show-me HTTP client. Every request carries the
 * CSRF header; nothing throws.
 */

let fetchMock: ReturnType<typeof vi.fn>

function json(status: number, body: unknown): Response {
  return new Response(body === null ? null : JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

function call(index = 0): { url: string; init: RequestInit; body: unknown } {
  const [url, init] = fetchMock.mock.calls[index] as [string, RequestInit]
  return { url, init, body: init.body === undefined ? undefined : JSON.parse(String(init.body)) }
}

beforeEach(() => {
  document.head.innerHTML = '<meta name="csrf-token" content="token-123">'
  fetchMock = vi.fn()
  vi.stubGlobal('fetch', fetchMock)
})

afterEach(() => {
  vi.unstubAllGlobals()
  document.head.innerHTML = ''
})

describe('useShowMe', () => {
  it('matches free text, sending the CSRF token and a numeric structure id', async () => {
    const offer = {
      kind: 'demonstration',
      title: 'Systemic circulation',
      pathwaySlug: 'systemic-circulation',
      matchedBy: 'alias',
    }
    fetchMock.mockResolvedValueOnce(json(200, { data: { offer } }))

    const result = await useShowMe().match('Show me how oxygenated blood travels', 'heart', '7')

    expect(result).toEqual(offer)
    const { url, init, body } = call()
    expect(url).toBe('/api/v1/show-me/match')
    expect(init.method).toBe('POST')
    expect((init.headers as Record<string, string>)['X-CSRF-TOKEN']).toBe('token-123')
    expect(body).toEqual({
      query: 'Show me how oxygenated blood travels',
      organ_slug: 'heart',
      structure_id: 7,
    })
  })

  it('offers nothing on a null offer, an error status or a network failure', async () => {
    fetchMock
      .mockResolvedValueOnce(json(200, { data: { offer: null } }))
      .mockResolvedValueOnce(json(500, { message: 'x' }))
      .mockRejectedValueOnce(new Error('offline'))

    const showMe = useShowMe()
    expect(await showMe.match('What is the aorta?', 'heart')).toBeNull()
    expect(await showMe.match('Show me', 'heart')).toBeNull()
    expect(await showMe.match('Show me', 'heart')).toBeNull()
    expect(call(0).body).toEqual({ query: 'What is the aorta?', organ_slug: 'heart' })
  })

  it('loads a script, and says why when it cannot', async () => {
    const script = {
      title: 'Systemic circulation',
      pathwaySlug: 'systemic-circulation',
      steps: [{ kind: 'explain', text: 'Hi' }],
    }
    fetchMock
      .mockResolvedValueOnce(json(200, { data: script }))
      .mockResolvedValueOnce(json(404, { message: 'nope' }))
      .mockResolvedValueOnce(json(422, { message: 'bad' }))
      .mockRejectedValueOnce(new Error('offline'))

    const showMe = useShowMe()
    expect(
      await showMe.script({ organSlug: 'heart', pathwaySlug: 'systemic-circulation' }),
    ).toEqual({ ok: true, script })
    expect(call(0).body).toEqual({ organ_slug: 'heart', pathway_slug: 'systemic-circulation' })
    expect(await showMe.script({ organSlug: 'heart', pathwaySlug: 'airway' })).toEqual({
      ok: false,
      error: 'not_demonstrable',
    })
    expect(await showMe.script({ organSlug: 'heart', query: 'x' })).toEqual({
      ok: false,
      error: 'failed',
    })
    expect(await showMe.script({ organSlug: 'heart', structureId: '3' })).toEqual({
      ok: false,
      error: 'failed',
    })
    expect(call(3).body).toEqual({ organ_slug: 'heart', structure_id: 3 })
  })

  it('lists options, and nothing on failure', async () => {
    const options = [
      { pathwaySlug: 'systemic-circulation', title: 'Systemic circulation', onStageSteps: 5 },
    ]
    fetchMock
      .mockResolvedValueOnce(json(200, { data: options }))
      .mockResolvedValueOnce(json(422, {}))

    const showMe = useShowMe()
    expect(await showMe.options('heart', '4')).toEqual(options)
    expect(call(0).url).toBe('/api/v1/show-me/options?organ=heart&structure=4')
    expect(call(0).init.method).toBe('GET')
    expect(await showMe.options('heart')).toEqual([])
    expect(call(1).url).toBe('/api/v1/show-me/options?organ=heart')
  })

  it('records completion', async () => {
    fetchMock.mockResolvedValueOnce(json(204, null)).mockRejectedValueOnce(new Error('offline'))

    const showMe = useShowMe()
    expect(await showMe.complete('systemic-circulation', 12)).toBe(true)
    expect(call(0).url).toBe('/api/v1/show-me/complete')
    expect(call(0).body).toEqual({ pathway_slug: 'systemic-circulation', steps_seen: 12 })
    expect(await showMe.complete('systemic-circulation', 3)).toBe(false)
  })
})
