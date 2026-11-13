import { describe, expect, it, vi } from 'vitest'
import { searchCatalogue } from './search'

function jsonResponse(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

describe('searchCatalogue', () => {
  it('does not hit the network for a short query', async () => {
    const fetcher = vi.fn()

    await expect(searchCatalogue(' h ', undefined, fetcher)).resolves.toEqual([])
    expect(fetcher).not.toHaveBeenCalled()
  })

  it('encodes the query and returns well-formed rows only', async () => {
    const fetcher = vi.fn(async () =>
      jsonResponse({
        data: [
          { type: 'organ', title: 'Heart', subtitle: 'Cardiovascular', href: '/explore/heart' },
          { type: 'bogus', title: 'x', subtitle: null, href: '/' },
          { nope: true },
        ],
      }),
    )

    const results = await searchCatalogue(
      'left atrium',
      undefined,
      fetcher as unknown as typeof fetch,
    )

    expect(fetcher).toHaveBeenCalledWith('/api/v1/search?q=left%20atrium', expect.any(Object))
    expect(results).toEqual([
      { type: 'organ', title: 'Heart', subtitle: 'Cardiovascular', href: '/explore/heart' },
    ])
  })

  it('rejects on an HTTP error', async () => {
    const fetcher = vi.fn(async () => jsonResponse({ message: 'Too many' }, 429))

    await expect(
      searchCatalogue('heart', undefined, fetcher as unknown as typeof fetch),
    ).rejects.toThrow('429')
  })
})
