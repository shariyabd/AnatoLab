import { describe, expect, it, vi } from 'vitest'
import { effectScope } from 'vue'
import { createOrgan, createStructure } from '@/anatomy/testing/fixtures'
import type { DueFlashcardDto, FlashcardReviewDto, FlashcardStatsDto } from '@/types/flashcards'
import { translate, type LocaleCode } from '@/i18n'
import { catalog } from '@/i18n/testing'
import { FlashcardApiError } from './api'
import { promptFor, useFlashcardSession } from './useFlashcardSession'

const STATS: FlashcardStatsDto = { due: 2, total: 5, reviewedToday: 0, nextDueAt: null }

function card(id: string, overrides: Partial<DueFlashcardDto> = {}): DueFlashcardDto {
  return {
    id,
    dueAt: '2026-09-25T09:00:00Z',
    isNew: true,
    repetitions: 0,
    lapses: 0,
    structure: {
      id: `s${id}`,
      name: `Structure ${id}`,
      taTerm: null,
      description: 'About it.',
      function: 'Does a job.',
    },
    // A fresh object per card, exactly as the API sends it.
    organ: createOrgan({ id: 'org_heart', structures: [createStructure({ id: `s${id}` })] }),
    intervals: { again: 600, hard: 86_400, good: 86_400, easy: 345_600 },
    ...overrides,
  }
}

function outcome(
  xpAwarded = 2,
  badges: FlashcardReviewDto['newlyEarned'] = [],
): FlashcardReviewDto {
  return {
    card: {
      id: '1',
      structureId: 's1',
      dueAt: '2026-09-26T09:00:00Z',
      intervalDays: 1,
      repetitions: 1,
      lapses: 0,
    },
    xpAwarded,
    xp: 40,
    level: 1,
    streakDays: 3,
    newlyEarned: badges,
  }
}

function client(overrides: Partial<Parameters<typeof useFlashcardSession>[0]['client']> = {}) {
  return {
    fetchDueCards: vi.fn().mockResolvedValue([card('1'), card('2')]),
    fetchStats: vi.fn().mockResolvedValue({ ...STATS, due: 0 }),
    reviewCard: vi.fn().mockResolvedValue(outcome()),
    addWeakAreas: vi.fn().mockResolvedValue({ added: 0, stats: STATS }),
    ...overrides,
  }
}

function tFor(locale: LocaleCode) {
  const messages = catalog(locale)
  return (key: string): string => translate(messages, locale, key)
}

function start(api = client(), locale: LocaleCode = 'en') {
  const scope = effectScope()
  const session = scope.run(() =>
    useFlashcardSession({ initialStats: STATS, client: api, t: tFor(locale) }),
  )
  if (session === undefined) throw new Error('no session')
  return { session, api }
}

describe('useFlashcardSession', () => {
  it('loads the queue and shares one organ object between cards of the same organ', async () => {
    const { session } = start()
    await session.load()

    expect(session.status.value).toBe('reviewing')
    expect(session.total.value).toBe(2)
    expect(session.cards.value[0]?.organ).toBe(session.cards.value[1]?.organ)
  })

  it('only grades a flipped card, then advances and totals the XP', async () => {
    const { session, api } = start()
    await session.load()

    expect(await session.grade('good')).toBeNull()
    expect(api.reviewCard).not.toHaveBeenCalled()

    session.flip()
    expect(await session.grade('good')).toBe('good')
    expect(api.reviewCard).toHaveBeenCalledWith('1', 'good')
    expect(session.index.value).toBe(1)
    expect(session.flipped.value).toBe(false)

    session.flip()
    await session.grade('again')

    expect(session.status.value).toBe('done')
    expect(session.summary.value).toMatchObject({
      reviewed: 2,
      grades: { again: 1, hard: 0, good: 1, easy: 0 },
      xpGained: 4,
      streakDays: 3,
    })
    expect(api.fetchStats).toHaveBeenCalled()
  })

  it('collects badges earned during the session', async () => {
    const badge = { slug: 'flash-fluent', name: 'Flash Fluent', description: 'x', icon: 'cards' }
    const { session } = start(
      client({ reviewCard: vi.fn().mockResolvedValue(outcome(2, [badge])) }),
    )
    await session.load()
    session.flip()
    await session.grade('easy')

    expect(session.summary.value.badges).toEqual([badge])
  })

  it('keeps the card on screen with an error when a grade fails', async () => {
    const { session } = start(
      client({
        reviewCard: vi.fn().mockRejectedValue(new FlashcardApiError('Server hiccup', 500)),
      }),
    )
    await session.load()
    session.flip()

    expect(await session.grade('good')).toBeNull()
    expect(session.actionError.value).toBe('Server hiccup')
    expect(session.index.value).toBe(0)
    expect(session.flipped.value).toBe(true)
  })

  it('skips a card the server says is no longer due', async () => {
    const { session } = start(
      client({ reviewCard: vi.fn().mockRejectedValue(new FlashcardApiError('Not due', 409)) }),
    )
    await session.load()
    session.flip()
    await session.grade('good')

    expect(session.index.value).toBe(1)
    expect(session.actionError.value).toBeNull()
  })

  it('reports an empty deck and refreshes the stats', async () => {
    const { session, api } = start(client({ fetchDueCards: vi.fn().mockResolvedValue([]) }))
    await session.load()

    expect(session.status.value).toBe('empty')
    expect(api.fetchStats).toHaveBeenCalled()
  })

  it('reports a load failure', async () => {
    const { session } = start(
      client({ fetchDueCards: vi.fn().mockRejectedValue(new FlashcardApiError('Offline', 0)) }),
    )
    await session.load()

    expect(session.status.value).toBe('error')
    expect(session.error.value).toBe('Offline')
  })

  it('words its own messages in the page language', async () => {
    const { session } = start(
      client({
        fetchDueCards: vi
          .fn()
          .mockRejectedValue(new FlashcardApiError('', 0, 'review.errors.network')),
      }),
      'bn',
    )
    await session.load()

    expect(session.error.value).toBe(
      'সার্ভারের সঙ্গে যোগাযোগ করা যায়নি। আপনার ইন্টারনেট সংযোগ দেখে নিন।',
    )
  })

  it('falls back to its own message for an unexpected failure', async () => {
    const { session } = start(
      client({ fetchDueCards: vi.fn().mockRejectedValue(new TypeError('boom')) }),
      'bn',
    )
    await session.load()

    expect(session.error.value).toBe('আপনার কার্ডগুলো লোড করা যায়নি।')
  })

  it('adds weak areas and reloads the queue', async () => {
    const api = client({
      fetchDueCards: vi
        .fn()
        .mockResolvedValueOnce([])
        .mockResolvedValueOnce([card('9')]),
      addWeakAreas: vi.fn().mockResolvedValue({ added: 3, stats: { ...STATS, due: 3 } }),
    })
    const { session } = start(api)
    await session.load()

    expect(await session.addWeakAreas()).toBe(3)
    expect(session.status.value).toBe('reviewing')
    expect(session.current.value?.id).toBe('9')
  })

  it('says so when there is nothing left to add', async () => {
    const { session } = start(client({ fetchDueCards: vi.fn().mockResolvedValue([]) }))
    await session.load()

    expect(await session.addWeakAreas()).toBe(0)
    expect(session.weakAreasMessage.value).toMatch(/already in your deck/)
    expect(session.status.value).toBe('empty')
  })
})

describe('promptFor', () => {
  it('alternates to a function prompt only when there is a function to recall', () => {
    expect(promptFor(card('1', { repetitions: 0 }))).toBe('identify')
    expect(promptFor(card('1', { repetitions: 1 }))).toBe('function')
    expect(
      promptFor(
        card('1', {
          repetitions: 1,
          structure: { id: 's', name: 'X', taTerm: null, description: null, function: null },
        }),
      ),
    ).toBe('identify')
  })
})
