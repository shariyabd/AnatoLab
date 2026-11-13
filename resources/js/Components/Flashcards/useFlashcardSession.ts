/**
 * One flashcard review session: the queue, the flip, the grades, the summary.
 *
 * Plain state and fetches, no rendering, so the whole session is testable
 * without a viewer (useFlashcardSession.test.ts). The page draws it.
 *
 * Organs are de-duplicated by id: the API sends the OrganDto with every card,
 * and handing the viewer a *new object* for the same organ would make it
 * reload the model between two cards on the heart (useAnatomyViewer compares
 * by identity).
 */
import { computed, ref, shallowRef } from 'vue'
import type {
  DueFlashcardDto,
  EarnedBadgeDto,
  FlashcardGrade,
  FlashcardStatsDto,
} from '@/types/flashcards'
import * as api from './api'

/** The viewer's organ contract, named through the flashcard type (invariant 3). */
type OrganDto = DueFlashcardDto['organ']

export type SessionStatus = 'loading' | 'error' | 'empty' | 'reviewing' | 'done'

export interface SessionCard extends Omit<DueFlashcardDto, 'organ'> {
  readonly organ: OrganDto
  /** Identify the highlighted structure, or recall what a named one does. */
  readonly prompt: 'identify' | 'function'
}

export interface SessionSummary {
  readonly reviewed: number
  readonly grades: Readonly<Record<FlashcardGrade, number>>
  readonly xpGained: number
  readonly xp: number | null
  readonly level: number | null
  readonly streakDays: number | null
  readonly badges: readonly EarnedBadgeDto[]
}

export interface FlashcardSessionOptions {
  readonly initialStats: FlashcardStatsDto
  readonly limit?: number
  readonly client?: Pick<typeof api, 'fetchDueCards' | 'fetchStats' | 'reviewCard' | 'addWeakAreas'>
  /**
   * The page's `useI18n().t`, for the messages this session writes itself
   * (`review.errors.*`). Without it the keys come back as they are.
   */
  readonly t?: (key: string) => string
}

function emptyGrades(): Record<FlashcardGrade, number> {
  return { again: 0, hard: 0, good: 0, easy: 0 }
}

/**
 * Alternate the prompt so a card is sometimes "what is this?" and sometimes
 * "what does it do?" — but only when there is a function to recall.
 */
export function promptFor(card: DueFlashcardDto): 'identify' | 'function' {
  const hasFunction = (card.structure.function ?? '').trim() !== ''
  return hasFunction && card.repetitions % 2 === 1 ? 'function' : 'identify'
}

export function useFlashcardSession(options: FlashcardSessionOptions) {
  const client = options.client ?? api
  const t = options.t ?? ((key: string): string => key)
  const organs = new Map<string, OrganDto>()

  const status = ref<SessionStatus>('loading')
  const error = ref<string | null>(null)
  const actionError = ref<string | null>(null)
  const cards = shallowRef<readonly SessionCard[]>([])
  const index = ref(0)
  const flipped = ref(false)
  const submitting = ref(false)
  const addingWeakAreas = ref(false)
  const weakAreasMessage = ref<string | null>(null)
  const stats = shallowRef<FlashcardStatsDto>(options.initialStats)

  const grades = ref<Record<FlashcardGrade, number>>(emptyGrades())
  const xpGained = ref(0)
  const xp = ref<number | null>(null)
  const level = ref<number | null>(null)
  const streakDays = ref<number | null>(null)
  const badges = shallowRef<readonly EarnedBadgeDto[]>([])

  const current = computed<SessionCard | null>(() => cards.value[index.value] ?? null)
  const total = computed(() => cards.value.length)
  const reviewed = computed(
    () => grades.value.again + grades.value.hard + grades.value.good + grades.value.easy,
  )
  const progress = computed(() => (total.value === 0 ? 0 : reviewed.value / total.value))

  const summary = computed<SessionSummary>(() => ({
    reviewed: reviewed.value,
    grades: { ...grades.value },
    xpGained: xpGained.value,
    xp: xp.value,
    level: level.value,
    streakDays: streakDays.value,
    badges: badges.value,
  }))

  function normalise(card: DueFlashcardDto): SessionCard {
    const known = organs.get(card.organ.id)
    const organ = known ?? card.organ
    if (known === undefined) organs.set(organ.id, organ)

    return { ...card, organ, prompt: promptFor(card) }
  }

  async function load(): Promise<void> {
    status.value = 'loading'
    error.value = null
    actionError.value = null

    try {
      const due = await client.fetchDueCards(options.limit ?? 20)
      cards.value = due.map(normalise)
      index.value = 0
      flipped.value = false
      grades.value = emptyGrades()
      xpGained.value = 0
      badges.value = []
      status.value = due.length === 0 ? 'empty' : 'reviewing'

      if (due.length === 0) await refreshStats()
    } catch (caught) {
      error.value = api.errorText(caught, t, 'review.errors.load_failed')
      status.value = 'error'
    }
  }

  async function refreshStats(): Promise<void> {
    try {
      stats.value = await client.fetchStats()
    } catch {
      // Stats are a nicety on the empty state; keep the last known ones.
    }
  }

  function flip(): void {
    if (status.value !== 'reviewing' || current.value === null) return
    flipped.value = !flipped.value
  }

  /**
   * Grade the current card. Resolves to the grade applied, or null when it
   * could not be recorded (the card stays on screen with an error).
   */
  async function grade(value: FlashcardGrade): Promise<FlashcardGrade | null> {
    const card = current.value
    if (card === null || !flipped.value || submitting.value) return null

    submitting.value = true
    actionError.value = null

    try {
      const outcome = await client.reviewCard(card.id, value)
      grades.value = { ...grades.value, [value]: grades.value[value] + 1 }
      xpGained.value += outcome.xpAwarded
      xp.value = outcome.xp
      level.value = outcome.level
      streakDays.value = outcome.streakDays
      if (outcome.newlyEarned.length > 0) badges.value = [...badges.value, ...outcome.newlyEarned]
    } catch (caught) {
      // 409: graded elsewhere (another tab) and no longer due. Move on
      // rather than trapping the student on a card the server will not take.
      if (caught instanceof api.FlashcardApiError && caught.status === 409) {
        advance()
        return null
      }

      actionError.value = api.errorText(caught, t, 'review.errors.grade_failed')
      return null
    } finally {
      submitting.value = false
    }

    advance()
    return value
  }

  function advance(): void {
    flipped.value = false

    if (index.value + 1 >= cards.value.length) {
      status.value = 'done'
      void refreshStats()
      return
    }

    index.value += 1
  }

  async function addWeakAreas(): Promise<number | null> {
    if (addingWeakAreas.value) return null

    addingWeakAreas.value = true
    weakAreasMessage.value = null
    actionError.value = null

    try {
      const result = await client.addWeakAreas()
      stats.value = result.stats

      if (result.added === 0) {
        weakAreasMessage.value = t('review.errors.all_in_deck')
        return 0
      }

      await load()
      return result.added
    } catch (caught) {
      actionError.value = api.errorText(caught, t, 'review.errors.add_failed')
      return null
    } finally {
      addingWeakAreas.value = false
    }
  }

  return {
    status,
    error,
    actionError,
    cards,
    index,
    current,
    total,
    reviewed,
    progress,
    flipped,
    submitting,
    addingWeakAreas,
    weakAreasMessage,
    stats,
    summary,
    load,
    flip,
    grade,
    addWeakAreas,
    refreshStats,
  }
}
