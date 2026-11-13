import { describe, expect, it } from 'vitest'
import THEME_CSS from '../../css/theme.css?raw'
import { contrastRatioOf } from './contrast'
import { ATELIER_COLOR_GROUPS, ATELIER_CONTRAST_PAIRINGS } from './palette'

/**
 * The atelier palette's accessibility contract, checked against the authored
 * token values rather than against a table someone kept up to date by hand.
 *
 * Handover 15's acceptance criterion 5 is that contrast is "verified
 * numerically", and its own warning that warm greys on warm paper fail easily
 * was correct: the --color-ink-muted the handover specified measures 2.98:1 on
 * --color-paper. This is what stops that reappearing — drop a hex in theme.css
 * below its threshold and the build fails with the measured number.
 *
 * The stylesheet is imported through Vite's `?raw` rather than read with
 * node:fs: these specs run in the jsdom environment, where import.meta.url is
 * an http URL, and reading a file would need @types/node — a dependency this
 * handover is not allowed to add.
 */
function token(name: string): string {
  const value = new RegExp(`--${name}:\\s*(#[0-9a-fA-F]{3,8})\\s*;`).exec(THEME_CSS)?.[1]

  if (value === undefined) {
    throw new Error(`theme.css does not define --${name} as a hex value`)
  }

  return value
}

describe('atelier palette contrast', () => {
  it.each(ATELIER_CONTRAST_PAIRINGS)(
    '$usage: --$foreground on --$background clears $threshold:1',
    ({ foreground, background, threshold }) => {
      const ratio = contrastRatioOf(token(foreground), token(background))

      expect(ratio).not.toBeNull()
      expect(ratio as number).toBeGreaterThanOrEqual(threshold)
    },
  )

  it('authors every colour token as sRGB hex, so every ratio is computable', () => {
    const declared = [...THEME_CSS.matchAll(/--(color-[a-z-]+):\s*([^;]+);/g)]

    expect(declared.length).toBeGreaterThan(0)

    for (const [, name, value] of declared) {
      expect(value?.trim(), `--${name} is not a hex colour`).toMatch(/^#[0-9a-fA-F]{3,8}$/)
    }
  })
})

describe('atelier token inventory', () => {
  /*
   | The review surface is only worth having if it shows the whole palette. A
   | token added to theme.css without a role written down in palette.ts would
   | otherwise be invisible on /design-tokens and go unreviewed.
   */
  it('gives every colour token in theme.css a documented role', () => {
    const declared = [...THEME_CSS.matchAll(/--(color-[a-z-]+):/g)].map(([, name]) => name ?? '')
    const inventoried = ATELIER_COLOR_GROUPS.flatMap((group) =>
      group.tokens.map((entry) => entry.name),
    )

    expect([...declared].sort()).toEqual([...inventoried].sort())
  })

  it('names only tokens that theme.css actually declares in a contrast pairing', () => {
    for (const pairing of ATELIER_CONTRAST_PAIRINGS) {
      expect(() => token(pairing.foreground)).not.toThrow()
      expect(() => token(pairing.background)).not.toThrow()
    }
  })
})

describe('primary button (handover 18, C7)', () => {
  /*
   | Pinned by name, not only through the pairing table: the audit found ~10
   | accent buttons failing because they put white on --color-accent. If the
   | pairing ever falls out of palette.ts this still catches the regression.
   */
  it('keeps white on --color-accent failing, which is why accent-strong exists', () => {
    const ratio = contrastRatioOf(token('color-on-accent'), token('color-accent'))

    expect(ratio as number).toBeLessThan(4.5)
  })

  it.each(['color-accent-strong', 'color-accent-deep'])(
    'gives the white label at least 4.5:1 on --%s',
    (fill) => {
      expect(token('color-on-accent').toLowerCase()).toBe('#ffffff')

      const ratio = contrastRatioOf(token('color-on-accent'), token(fill))

      expect(ratio as number).toBeGreaterThanOrEqual(4.5)
    },
  )

  it('keeps accent-strong recognisably the coral: darker, red-dominant, red > green > blue', () => {
    const channels = (name: string): number[] =>
      [1, 3, 5].map((i) => Number.parseInt(token(name).slice(i, i + 2), 16))
    const [ar = 0] = channels('color-accent')
    const [sr = 0, sg = 0, sb = 0] = channels('color-accent-strong')

    expect(sr).toBeLessThan(ar)
    expect(sr).toBeGreaterThan(sg)
    expect(sg).toBeGreaterThan(sb)
  })
})
