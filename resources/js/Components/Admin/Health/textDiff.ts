/**
 * A word-level diff for the review queue's "changes since last approval" —
 * handover 36. Pure; no Vue.
 */
export interface DiffPart {
  readonly kind: 'same' | 'added' | 'removed'
  readonly text: string
}

function tokens(text: string): string[] {
  return text.split(/(\s+)/).filter((t) => t !== '')
}

export function diffWords(before: string, after: string): DiffPart[] {
  const a = tokens(before)
  const b = tokens(after)
  const rows = a.length + 1
  const cols = b.length + 1
  // Longest common subsequence table, filled from the end.
  const lcs: number[] = new Array(rows * cols).fill(0)
  const at = (i: number, j: number): number => lcs[i * cols + j] ?? 0

  for (let i = a.length - 1; i >= 0; i--) {
    for (let j = b.length - 1; j >= 0; j--) {
      lcs[i * cols + j] =
        a[i] === b[j] ? at(i + 1, j + 1) + 1 : Math.max(at(i + 1, j), at(i, j + 1))
    }
  }

  const parts: DiffPart[] = []
  const push = (kind: DiffPart['kind'], text: string): void => {
    const last = parts[parts.length - 1]
    if (last !== undefined && last.kind === kind) {
      parts[parts.length - 1] = { kind, text: last.text + text }
    } else {
      parts.push({ kind, text })
    }
  }

  let i = 0
  let j = 0
  while (i < a.length && j < b.length) {
    if (a[i] === b[j]) {
      push('same', a[i] as string)
      i++
      j++
    } else if (at(i + 1, j) >= at(i, j + 1)) {
      push('removed', a[i] as string)
      i++
    } else {
      push('added', b[j] as string)
      j++
    }
  }
  while (i < a.length) push('removed', a[i++] as string)
  while (j < b.length) push('added', b[j++] as string)

  return parts
}
