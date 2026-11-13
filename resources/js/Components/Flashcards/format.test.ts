import { describe, expect, it } from 'vitest'
import { formatDate, translate, type LocaleCode } from '@/i18n'
import { catalog } from '@/i18n/testing'
import { dueFrom, flashcardText, intervalParts } from './format'

function textFor(locale: LocaleCode) {
  const messages = catalog(locale)
  return flashcardText({
    t: (key, params) => translate(messages, locale, key, params),
    d: (value, options) => formatDate(locale, value, options),
  })
}

describe('intervalParts', () => {
  it.each([
    [600, 10, 'minute'],
    [30, 1, 'minute'],
    [3 * 3600, 3, 'hour'],
    [86_400, 1, 'day'],
    [6 * 86_400, 6, 'day'],
    [60 * 86_400, 2, 'month'],
    [400 * 86_400, 1, 'year'],
  ])('reads %i seconds as %i %s', (seconds, value, unit) => {
    expect(intervalParts(seconds)).toEqual({ value, unit })
  })

  it('never goes negative', () => {
    expect(intervalParts(-50)).toEqual({ value: 1, unit: 'minute' })
  })
})

describe('flashcardText — English', () => {
  const text = textFor('en')

  it('keeps the grade hint short', () => {
    expect(text.interval(600)).toBe('10m')
    expect(text.interval(3 * 3600)).toBe('3h')
    expect(text.interval(60 * 86_400)).toBe('2mo')
  })

  it('spells the unit out for screen readers', () => {
    expect(text.intervalLong(600)).toBe('10 minutes')
    expect(text.intervalLong(86_400)).toBe('1 day')
    expect(text.intervalLong(60 * 86_400)).toBe('2 months')
  })

  const now = new Date('2026-09-25T09:00:00')

  it('reads short gaps as minutes and hours', () => {
    expect(text.due('2026-09-25T09:12:00', now)).toBe('in 12 minutes')
    expect(text.due('2026-09-25T12:00:00', now)).toBe('in 3 hours')
  })

  it('says now for anything already due', () => {
    expect(text.due('2026-09-25T08:00:00', now)).toBe('now')
  })

  it('names tomorrow and later dates', () => {
    expect(text.due('2026-09-26T10:00:00', now)).toMatch(/^(tomorrow|in \d+ hours)$/)
    expect(text.due('2026-10-14T09:00:00', now)).toMatch(/^on 14 Oct/)
  })
})

describe('flashcardText — Bangla', () => {
  const text = textFor('bn')
  const now = new Date('2026-09-25T09:00:00')

  it('uses Bangla units and digits', () => {
    expect(text.interval(600)).toBe('১০ মিনিট')
    expect(text.intervalLong(4 * 86_400)).toBe('৪ দিন')
    expect(text.due('2026-09-25T09:12:00', now)).toBe('১২ মিনিট পরে')
    expect(text.due('2026-09-25T08:00:00', now)).toBe('এখনই')
    expect(text.due('2026-10-14T09:00:00', now)).toMatch(/^১৪ .+ তারিখে$/)
  })

  it('leaves no ASCII digit behind', () => {
    for (const seconds of [60, 3600, 86_400, 90 * 86_400, 800 * 86_400]) {
      expect(text.interval(seconds)).not.toMatch(/[0-9]/)
      expect(text.intervalLong(seconds)).not.toMatch(/[0-9]/)
    }
  })
})

describe('dueFrom', () => {
  it('falls back to soon for an unreadable date', () => {
    expect(dueFrom('not a date')).toEqual({ kind: 'soon' })
  })
})
