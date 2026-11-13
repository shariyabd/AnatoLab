/**
 * Small, pure formatting helpers for the flashcard screens.
 *
 * The arithmetic (which unit, how many) is locale-free and tested on its own;
 * `flashcardText()` turns it into words through the i18n catalog
 * (`review.interval.*`, `review.due.*`), so Bangla gets its own units and
 * digits rather than an English sentence with Bangla numbers in it.
 */
import type { TranslateParams } from '@/i18n'

export type IntervalUnit = 'minute' | 'hour' | 'day' | 'month' | 'year'

export interface IntervalParts {
  readonly value: number
  readonly unit: IntervalUnit
}

/** 600 → 10 minutes, 3 × 86 400 → 3 days: the largest unit that reads well. */
export function intervalParts(seconds: number): IntervalParts {
  const s = Math.max(0, Math.round(seconds))
  const minute = 60
  const hour = 60 * minute
  const day = 24 * hour

  if (s < hour) return { value: Math.max(1, Math.round(s / minute)), unit: 'minute' }
  if (s < day) return { value: Math.round(s / hour), unit: 'hour' }
  if (s < 30 * day) return { value: Math.round(s / day), unit: 'day' }
  if (s < 365 * day) return { value: Math.round(s / (30 * day)), unit: 'month' }
  return { value: Math.round(s / (365 * day)), unit: 'year' }
}

export type DueWhen =
  | { readonly kind: 'soon' }
  | { readonly kind: 'now' }
  | { readonly kind: 'minutes'; readonly count: number }
  | { readonly kind: 'hours'; readonly count: number }
  | { readonly kind: 'tomorrow' }
  | { readonly kind: 'date'; readonly date: Date }

/** When the next card is due, relative to `now`, as data. */
export function dueFrom(iso: string, now: Date = new Date()): DueWhen {
  const due = new Date(iso)
  const diff = due.getTime() - now.getTime()

  if (Number.isNaN(diff)) return { kind: 'soon' }
  if (diff <= 60_000) return { kind: 'now' }

  const minutes = Math.round(diff / 60_000)
  if (minutes < 60) return { kind: 'minutes', count: minutes }

  const hours = Math.round(minutes / 60)
  if (hours < 24) return { kind: 'hours', count: hours }

  const tomorrow = new Date(now)
  tomorrow.setDate(now.getDate() + 1)
  if (due.toDateString() === tomorrow.toDateString()) return { kind: 'tomorrow' }

  return { kind: 'date', date: due }
}

/** The two pieces of `useI18n()` the wording needs. */
export interface FlashcardTextDeps {
  t: (key: string, params?: TranslateParams) => string
  d: (value: Date | string | number, options?: Intl.DateTimeFormatOptions) => string
}

export interface FlashcardText {
  /** "10m" / "১০ মিনিট" — the hint under a grade button. */
  interval: (seconds: number) => string
  /** "10 minutes" / "১০ মিনিট" — the accessible name of the same hint. */
  intervalLong: (seconds: number) => string
  /** "in 12 minutes", "tomorrow", "on 14 Oct" / "১২ মিনিট পরে", "আগামীকাল", … */
  due: (iso: string, now?: Date) => string
}

export function flashcardText({ t, d }: FlashcardTextDeps): FlashcardText {
  return {
    interval(seconds) {
      const { value, unit } = intervalParts(seconds)
      return t(`review.interval.short.${unit}`, { count: value })
    },
    intervalLong(seconds) {
      const { value, unit } = intervalParts(seconds)
      return t(`review.interval.long.${unit}`, { count: value })
    },
    due(iso, now) {
      const when = dueFrom(iso, now)

      switch (when.kind) {
        case 'minutes':
          return t('review.due.minutes', { count: when.count })
        case 'hours':
          return t('review.due.hours', { count: when.count })
        case 'date':
          return t('review.due.date', { date: d(when.date, { day: 'numeric', month: 'short' }) })
        default:
          return t(`review.due.${when.kind}`)
      }
    },
  }
}
