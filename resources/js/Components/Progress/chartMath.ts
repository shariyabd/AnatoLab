/**
 * Pure helpers behind the dashboard charts — tested in chartMath.test.ts.
 *
 * Display arithmetic only (bucketing, scaling, column layout). Every number
 * fed in is one the server computed (App\Services\Progress\AnalyticsService).
 */
import { formatDate } from '@/i18n'
import type { AccuracyDayDto, ActivityDayDto } from '@/types/progress'

/** Five sequential steps: 0 = no activity, 4 = the busiest days. */
export type HeatLevel = 0 | 1 | 2 | 3 | 4

export function heatLevel(count: number, max: number): HeatLevel {
  if (count <= 0 || max <= 0) return 0
  const ratio = count / max
  if (ratio > 0.75) return 4
  if (ratio > 0.5) return 3
  if (ratio > 0.25) return 2
  return 1
}

export interface HeatCell {
  readonly date: string
  readonly count: number
  readonly level: HeatLevel
  /** Week column, 0 = oldest. */
  readonly column: number
  /** Weekday row, 0 = Monday. */
  readonly row: number
}

/**
 * Lay Monday-aligned days out in week columns. The server starts the series
 * on a Monday, so position is just index arithmetic.
 */
export function heatCells(days: readonly ActivityDayDto[]): HeatCell[] {
  const max = days.reduce((top, day) => Math.max(top, day.count), 0)

  return days.map((day, index) => ({
    date: day.date,
    count: day.count,
    level: heatLevel(day.count, max),
    column: Math.floor(index / 7),
    row: index % 7,
  }))
}

export function activeDays(days: readonly ActivityDayDto[]): number {
  return days.filter((day) => day.count > 0).length
}

/** Percent correct for a day, or null when nothing was answered (a gap, not a zero). */
export function dayPercent(day: AccuracyDayDto): number | null {
  return day.attempts > 0 ? Math.round((100 * day.correct) / day.attempts) : null
}

/** Accuracy across the whole window, or null with no attempts. */
export function overallPercent(days: readonly AccuracyDayDto[]): number | null {
  const attempts = days.reduce((sum, day) => sum + day.attempts, 0)
  const correct = days.reduce((sum, day) => sum + day.correct, 0)
  return attempts > 0 ? Math.round((100 * correct) / attempts) : null
}

export interface TrendPoint {
  readonly x: number
  readonly y: number
  readonly date: string
  readonly percent: number
  readonly attempts: number
}

/**
 * Screen points for the trend line, and the path broken at empty days so a
 * day off reads as a gap rather than a drop to zero.
 */
export function trendGeometry(
  days: readonly AccuracyDayDto[],
  box: { width: number; height: number; left: number; right: number; top: number; bottom: number },
): { points: TrendPoint[]; line: string; area: string } {
  const innerWidth = box.width - box.left - box.right
  const innerHeight = box.height - box.top - box.bottom
  const step = days.length > 1 ? innerWidth / (days.length - 1) : 0
  const baseline = box.top + innerHeight

  const points: TrendPoint[] = []
  const segments: TrendPoint[][] = []
  let segment: TrendPoint[] = []

  days.forEach((day, index) => {
    const percent = dayPercent(day)

    if (percent === null) {
      if (segment.length > 0) segments.push(segment)
      segment = []
      return
    }

    const point = {
      x: box.left + step * index,
      y: box.top + innerHeight * (1 - percent / 100),
      date: day.date,
      percent,
      attempts: day.attempts,
    }
    points.push(point)
    segment.push(point)
  })

  if (segment.length > 0) segments.push(segment)

  const fmt = (n: number): string => n.toFixed(1)

  const line = segments
    .map((run) => run.map((p, i) => `${i === 0 ? 'M' : 'L'}${fmt(p.x)} ${fmt(p.y)}`).join(' '))
    .join(' ')

  const area = segments
    .filter((run) => run.length > 1)
    .map((run) => {
      const first = run[0] as TrendPoint
      const last = run[run.length - 1] as TrendPoint
      const top = run.map((p, i) => `${i === 0 ? 'M' : 'L'}${fmt(p.x)} ${fmt(p.y)}`).join(' ')
      return `${top} L${fmt(last.x)} ${fmt(baseline)} L${fmt(first.x)} ${fmt(baseline)} Z`
    })
    .join(' ')

  return { points, line, area }
}

/** A `YYYY-MM-DD` day as a local date (no UTC shift). */
function localDay(iso: string): Date {
  const [y, m, d] = iso.split('-').map(Number)
  return new Date(y ?? 1970, (m ?? 1) - 1, d ?? 1)
}

/** "Mon 22 Sept" / "সোম, ২২ সেপ্টে." — in the page's locale. */
export function shortDate(iso: string, locale = 'en'): string {
  return formatDate(locale, localDay(iso), { weekday: 'short', day: 'numeric', month: 'short' })
}

/**
 * Short weekday names for the heatmap's rows, Monday first; `null` for the
 * rows left unlabelled (only Mon, Wed and Fri are named, as on most heatmaps).
 */
export function weekdayLabels(locale = 'en'): (string | null)[] {
  // 2024-01-01 was a Monday.
  return [0, 1, 2, 3, 4, 5, 6].map((offset) =>
    offset % 2 === 0 && offset < 5
      ? formatDate(locale, new Date(2024, 0, 1 + offset), { weekday: 'short' })
      : null,
  )
}
