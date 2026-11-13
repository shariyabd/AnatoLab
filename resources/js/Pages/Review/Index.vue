<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, watch } from 'vue'
import { Head } from '@inertiajs/vue3'
import { UiButton, UiCard, UiEmptyState, UiSkeleton } from '@/Components/Ui'
import FlashcardCard from '@/Components/Flashcards/FlashcardCard.vue'
import FlashcardViewer from '@/Components/Flashcards/FlashcardViewer.vue'
import SessionSummary from '@/Components/Flashcards/SessionSummary.vue'
import { flashcardText } from '@/Components/Flashcards/format'
import { useFlashcardSession } from '@/Components/Flashcards/useFlashcardSession'
import { useSound } from '@/composables/useSound'
import { useI18n } from '@/i18n'
import { FLASHCARD_GRADES, type FlashcardGrade, type FlashcardStatsDto } from '@/types/flashcards'

/**
 * `/review` — a spaced-repetition session (handover 18, contract C4).
 *
 * The model on one side, flown to the card's structure with labels off; the
 * card on the other. Space flips, 1–4 grade. The queue is fetched after mount
 * (ReviewController explains why); the page draws the session state and
 * decides nothing about scheduling — every interval shown is the server's.
 */
const props = defineProps<{ stats: FlashcardStatsDto }>()

const i18n = useI18n()
const { t, n } = i18n
const text = flashcardText(i18n)

const session = useFlashcardSession({ initialStats: props.stats, t })
const { play } = useSound()

const current = session.current
const percent = computed(() => Math.round(session.progress.value * 100))

const nextDueLabel = computed(() => {
  const next = session.stats.value.nextDueAt
  return next === null ? null : text.due(next)
})

const deckIsEmpty = computed(() => session.stats.value.total === 0)

const emptyDescription = computed(() => {
  if (deckIsEmpty.value) {
    return t('review.empty.deck_empty')
  }

  return nextDueLabel.value === null
    ? t('review.empty.nothing_due')
    : t('review.empty.nothing_due_next', { when: nextDueLabel.value })
})

function flip(): void {
  if (session.status.value !== 'reviewing') return
  session.flip()
  play('whoosh')
}

const GRADE_CUES = { again: 'wrong', hard: 'tick', good: 'correct', easy: 'correct' } as const

async function grade(value: FlashcardGrade): Promise<void> {
  const applied = await session.grade(value)
  if (applied !== null) play(GRADE_CUES[applied])
}

async function addWeakAreas(): Promise<void> {
  const added = await session.addWeakAreas()
  if (added !== null && added > 0) play('open')
}

function onKeydown(event: KeyboardEvent): void {
  if (session.status.value !== 'reviewing') return
  if (event.metaKey || event.ctrlKey || event.altKey) return

  const target = event.target
  if (
    target instanceof Element &&
    target.closest('input, textarea, select, [contenteditable="true"]')
  )
    return
  // A modal (the command palette) owns the keyboard while it is open.
  if (document.querySelector('[aria-modal="true"]') !== null) return

  if ((event.key === ' ' || event.key === 'Enter') && !session.flipped.value) {
    event.preventDefault()
    flip()
    return
  }

  if (event.key === ' ' && session.flipped.value) {
    event.preventDefault()
    return
  }

  const index = ['1', '2', '3', '4'].indexOf(event.key)
  if (index !== -1 && session.flipped.value) {
    event.preventDefault()
    void grade(FLASHCARD_GRADES[index] as FlashcardGrade)
  }
}

watch(session.status, (status, previous) => {
  if (status === 'done' && previous === 'reviewing') {
    play(session.summary.value.badges.length > 0 ? 'achievement' : 'complete')
  }
})

onMounted(() => {
  window.addEventListener('keydown', onKeydown)
  void session.load()
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
})
</script>

<template>
  <Head :title="t('review.head_title')" />

  <div class="mx-auto max-w-7xl">
    <header class="mb-5 flex flex-wrap items-center justify-between gap-3 sm:mb-6">
      <div class="flex items-center gap-3">
        <UiButton
          variant="ghost"
          href="/dashboard"
          icon="arrow-left"
          :aria-label="t('review.back')"
        />
        <div>
          <p class="text-label uppercase text-[var(--color-ink-soft)]">{{ t('review.eyebrow') }}</p>
          <h1 class="font-display text-[1.75rem] leading-tight font-semibold">
            {{ t('review.heading') }}
          </h1>
        </div>
      </div>

      <div
        v-if="session.status.value === 'reviewing'"
        class="flex w-full items-center gap-3 sm:w-auto sm:min-w-[16rem]"
      >
        <div
          class="h-2 flex-1 overflow-hidden rounded-full bg-[var(--color-surface-sunk)]"
          role="progressbar"
          :aria-label="t('review.progress_label')"
          :aria-valuenow="session.reviewed.value"
          aria-valuemin="0"
          :aria-valuemax="session.total.value"
        >
          <div
            class="h-full rounded-full bg-[var(--color-accent-strong)] transition-[width] duration-500 ease-[var(--ease-atelier)]"
            :style="{ width: `${percent}%` }"
          />
        </div>
        <span class="text-[0.875rem] font-medium tabular-nums text-[var(--color-ink-soft)]">
          {{
            t('review.position', {
              current: Math.min(session.index.value + 1, session.total.value),
              total: session.total.value,
            })
          }}
        </span>
      </div>
    </header>

    <!-- Loading -->
    <div
      v-if="session.status.value === 'loading'"
      class="grid gap-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]"
      aria-busy="true"
    >
      <span class="sr-only" role="status">{{ t('review.loading') }}</span>
      <UiSkeleton height="min(40rem, 60vh)" rounded="card" />
      <UiSkeleton height="24rem" rounded="card" />
    </div>

    <!-- Error -->
    <UiCard v-else-if="session.status.value === 'error'" padding="lg">
      <UiEmptyState
        icon="alert"
        :title="t('review.error_title')"
        :description="session.error.value ?? t('review.error_fallback')"
      >
        <template #actions>
          <UiButton icon="refresh" @click="session.load()">{{ t('review.retry') }}</UiButton>
        </template>
      </UiEmptyState>
    </UiCard>

    <!-- Empty deck, or all caught up -->
    <UiCard v-else-if="session.status.value === 'empty'" padding="lg" class="atelier-rise-in">
      <UiEmptyState
        :icon="deckIsEmpty ? 'cards' : 'check-circle'"
        :title="deckIsEmpty ? t('review.empty.start_title') : t('review.empty.caught_up_title')"
        :description="emptyDescription"
      >
        <template #actions>
          <div class="flex flex-col items-center gap-3">
            <div class="flex flex-col gap-3 sm:flex-row">
              <UiButton
                icon="target"
                :loading="session.addingWeakAreas.value"
                @click="addWeakAreas"
              >
                {{ t('review.empty.add_weak') }}
              </UiButton>
              <UiButton variant="secondary" href="/explore" icon="cube">{{
                t('review.empty.explore')
              }}</UiButton>
            </div>
            <p
              v-if="session.weakAreasMessage.value"
              class="text-[0.875rem] text-[var(--color-ink-soft)]"
              role="status"
            >
              {{ session.weakAreasMessage.value }}
            </p>
            <p
              v-if="session.actionError.value"
              class="text-[0.875rem] text-[var(--color-danger-ink)]"
              role="alert"
            >
              {{ session.actionError.value }}
            </p>
          </div>
        </template>
      </UiEmptyState>

      <dl
        v-if="session.stats.value.total > 0"
        class="mx-auto mt-2 flex max-w-md justify-center gap-8 text-center"
      >
        <div>
          <dt class="text-label uppercase text-[var(--color-ink-soft)]">
            {{ t('review.empty.in_deck') }}
          </dt>
          <dd class="font-display text-[1.5rem] font-semibold">
            {{ n(session.stats.value.total) }}
          </dd>
        </div>
        <div>
          <dt class="text-label uppercase text-[var(--color-ink-soft)]">
            {{ t('review.empty.reviewed_today') }}
          </dt>
          <dd class="font-display text-[1.5rem] font-semibold">
            {{ n(session.stats.value.reviewedToday) }}
          </dd>
        </div>
      </dl>
    </UiCard>

    <!-- Session complete -->
    <div v-else-if="session.status.value === 'done'" class="mx-auto max-w-2xl">
      <SessionSummary
        :summary="session.summary.value"
        :more-due="session.stats.value.due"
        @again="session.load()"
      />
    </div>

    <!-- Reviewing -->
    <div
      v-else-if="current !== null"
      class="grid gap-5 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] lg:gap-6"
    >
      <div class="h-[38vh] min-h-[16rem] lg:sticky lg:top-24 lg:h-[min(40rem,calc(100vh-10rem))]">
        <FlashcardViewer
          :organ="current.organ"
          :structure-id="current.structure.id"
          :conceal-names="!session.flipped.value"
        />
      </div>

      <div class="flex flex-col gap-3">
        <Transition
          mode="out-in"
          enter-active-class="transition duration-300 ease-[var(--ease-atelier)] motion-reduce:transition-none"
          enter-from-class="translate-x-4 opacity-0"
          leave-active-class="transition duration-200 ease-in motion-reduce:transition-none"
          leave-to-class="-translate-x-4 opacity-0"
        >
          <FlashcardCard
            :key="current.id"
            :card="current"
            :flipped="session.flipped.value"
            :submitting="session.submitting.value"
            @flip="flip"
            @grade="grade"
          />
        </Transition>

        <p
          v-if="session.actionError.value"
          class="rounded-tile bg-[var(--color-danger-soft)] px-4 py-3 text-[0.875rem] text-[var(--color-danger-ink)]"
          role="alert"
        >
          {{ session.actionError.value }}
        </p>

        <p class="hidden text-center text-[0.8125rem] text-[var(--color-ink-muted)] sm:block">
          <kbd class="rounded border border-[var(--color-hairline-strong)] px-1.5">{{
            t('review.keys.space')
          }}</kbd>
          {{ t('review.keys.flip') }} ·
          <kbd class="rounded border border-[var(--color-hairline-strong)] px-1.5">1</kbd>–<kbd
            class="rounded border border-[var(--color-hairline-strong)] px-1.5"
            >4</kbd
          >
          {{ t('review.keys.grade') }}
        </p>
      </div>
    </div>
  </div>
</template>
