<script setup lang="ts">
import { computed } from 'vue'
import { UiBadge, UiButton, UiCard, UiStat } from '@/Components/Ui'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import { FLASHCARD_GRADES, type FlashcardGrade } from '@/types/flashcards'
import type { SessionSummary } from './useFlashcardSession'

/**
 * The end of a review session: what was done, what it earned, what is next.
 *
 * Every number is one the server returned during the session (XP, level,
 * streak) or a count of the grades pressed; nothing is recomputed here.
 */
const props = defineProps<{
  summary: SessionSummary
  moreDue: number
}>()

const emit = defineEmits<{ again: [] }>()

const { t, n } = useI18n()

const TONES: Record<FlashcardGrade, 'danger' | 'warning' | 'accent' | 'success'> = {
  again: 'danger',
  hard: 'warning',
  good: 'accent',
  easy: 'success',
}

const recalled = computed(() => {
  const { grades, reviewed } = props.summary
  if (reviewed === 0) return 0
  return Math.round((100 * (grades.hard + grades.good + grades.easy)) / reviewed)
})
</script>

<template>
  <UiCard padding="lg" class="atelier-rise-in">
    <div class="flex flex-col items-center text-center">
      <span
        class="flex size-16 items-center justify-center rounded-full bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]"
        aria-hidden="true"
      >
        <Icon name="check-circle" class="size-8" />
      </span>
      <p class="mt-4 text-label uppercase text-[var(--color-ink-soft)]">
        {{ t('review.summary.eyebrow') }}
      </p>
      <h2 class="mt-1 font-display text-[1.875rem] leading-tight font-semibold">
        {{ t('review.summary.reviewed', { count: summary.reviewed }) }}
      </h2>
      <p class="mt-2 max-w-md font-body text-[var(--color-ink-soft)]">
        {{
          t('review.summary.body', {
            percent: n(recalled / 100, { style: 'percent', maximumFractionDigits: 0 }),
            again: t('review.grades.again'),
          })
        }}
      </p>
    </div>

    <dl class="mt-8 grid grid-cols-2 gap-5 sm:grid-cols-3">
      <UiStat
        :label="t('review.summary.xp_earned')"
        :value="n(summary.xpGained, { signDisplay: 'always' })"
        icon="sparkles"
      />
      <UiStat
        :label="t('review.summary.streak')"
        :value="n(summary.streakDays ?? 0)"
        :hint="t('review.summary.streak_hint', { count: summary.streakDays ?? 0 })"
        icon="flame"
        tone="warning"
      />
      <UiStat
        v-if="summary.level !== null"
        :label="t('review.summary.level')"
        :value="n(summary.level)"
        :hint="summary.xp !== null ? t('review.summary.xp_total', { xp: summary.xp }) : null"
        icon="trophy"
        tone="success"
      />
    </dl>

    <ul
      class="mt-6 flex flex-wrap justify-center gap-2"
      :aria-label="t('review.summary.grades_label')"
    >
      <li v-for="grade in FLASHCARD_GRADES" :key="grade">
        <UiBadge :tone="TONES[grade]">{{
          t('review.summary.grade_count', {
            grade: t(`review.grades.${grade}`),
            count: summary.grades[grade],
          })
        }}</UiBadge>
      </li>
    </ul>

    <div
      v-if="summary.badges.length > 0"
      class="mt-6 rounded-tile bg-[var(--color-note)] p-4"
      role="status"
    >
      <p class="text-label uppercase text-[var(--color-ink-soft)]">
        {{ t('review.summary.new_badge') }}
      </p>
      <ul class="mt-2 space-y-1">
        <li v-for="badge in summary.badges" :key="badge.slug" class="flex items-center gap-2">
          <Icon :name="badge.icon" class="size-4 text-[var(--color-accent-ink)]" />
          <span class="font-medium">{{ badge.name }}</span>
          <span class="text-[0.8125rem] text-[var(--color-ink-soft)]"
            >— {{ badge.description }}</span
          >
        </li>
      </ul>
    </div>

    <div class="mt-8 flex flex-col-reverse justify-center gap-3 sm:flex-row">
      <UiButton variant="secondary" href="/dashboard" icon="home">{{
        t('review.summary.back')
      }}</UiButton>
      <UiButton v-if="moreDue > 0" icon="repeat" @click="emit('again')">
        {{ t('review.summary.more', { count: moreDue }) }}
      </UiButton>
      <UiButton v-else variant="soft" href="/explore" icon="cube">{{
        t('review.summary.explore')
      }}</UiButton>
    </div>
  </UiCard>
</template>
