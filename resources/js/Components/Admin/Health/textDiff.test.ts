import { describe, expect, it } from 'vitest'
import { diffWords } from './textDiff'

describe('diffWords', () => {
  it('reports no change for identical text', () => {
    expect(diffWords('a b c', 'a b c')).toEqual([{ kind: 'same', text: 'a b c' }])
  })

  it('marks added and removed words', () => {
    const parts = diffWords('one two three', 'one four three')

    expect(parts.filter((p) => p.kind === 'removed').map((p) => p.text.trim())).toEqual(['two'])
    expect(parts.filter((p) => p.kind === 'added').map((p) => p.text.trim())).toEqual(['four'])
    expect(parts.map((p) => (p.kind === 'removed' ? '' : p.text)).join('')).toBe('one four three')
  })

  it('handles empty sides', () => {
    expect(diffWords('', 'new')).toEqual([{ kind: 'added', text: 'new' }])
    expect(diffWords('old', '')).toEqual([{ kind: 'removed', text: 'old' }])
  })
})
