import { describe, expect, it } from 'vitest'
import {
  activeDays,
  dayPercent,
  heatCells,
  heatLevel,
  overallPercent,
  trendGeometry,
} from './chartMath'

const BOX = { width: 130, height: 110, left: 10, right: 20, top: 5, bottom: 5 }

describe('heat levels', () => {
  it('buckets counts into four steps relative to the busiest day', () => {
    expect(heatLevel(0, 10)).toBe(0)
    expect(heatLevel(1, 10)).toBe(1)
    expect(heatLevel(4, 10)).toBe(2)
    expect(heatLevel(7, 10)).toBe(3)
    expect(heatLevel(10, 10)).toBe(4)
    expect(heatLevel(3, 0)).toBe(0)
  })

  it('lays Monday-aligned days out in week columns', () => {
    const days = Array.from({ length: 10 }, (_, i) => ({ date: `d${i}`, count: i === 8 ? 4 : 0 }))
    const cells = heatCells(days)

    expect(cells[0]).toMatchObject({ column: 0, row: 0, level: 0 })
    expect(cells[8]).toMatchObject({ column: 1, row: 1, level: 4 })
    expect(activeDays(days)).toBe(1)
  })
})

describe('accuracy', () => {
  it('treats a day without answers as a gap, not zero', () => {
    expect(dayPercent({ date: 'x', attempts: 0, correct: 0 })).toBeNull()
    expect(dayPercent({ date: 'x', attempts: 4, correct: 3 })).toBe(75)
  })

  it('computes accuracy over the whole window', () => {
    expect(
      overallPercent([
        { date: 'a', attempts: 2, correct: 1 },
        { date: 'b', attempts: 0, correct: 0 },
        { date: 'c', attempts: 2, correct: 2 },
      ]),
    ).toBe(75)
    expect(overallPercent([{ date: 'a', attempts: 0, correct: 0 }])).toBeNull()
  })

  it('breaks the line at empty days and scales 0–100 onto the box', () => {
    const { points, line, area } = trendGeometry(
      [
        { date: 'a', attempts: 1, correct: 1 },
        { date: 'b', attempts: 1, correct: 0 },
        { date: 'c', attempts: 0, correct: 0 },
        { date: 'd', attempts: 2, correct: 1 },
      ],
      BOX,
    )

    expect(points).toHaveLength(3)
    expect(points[0]).toMatchObject({ x: 10, y: 5, percent: 100 })
    expect(points[1]).toMatchObject({ y: 105, percent: 0 })
    // Two runs: two "M" moves.
    expect(line.match(/M/g)).toHaveLength(2)
    // Only the run with two points gets a wash.
    expect(area.match(/Z/g)).toHaveLength(1)
  })
})
