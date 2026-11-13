<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiBadge, UiButton, UiCard, UiEmptyState } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { HistoryItem } from '@/types/exams'

/**
 * The dashboard's "Recent exams" card — handover 18 W2-INTEGRATE.
 *
 * The student's last three assessment sessions, from the same
 * AssessmentHistoryResource rows /exams lists. A finished paper links to its
 * result; one still in progress links back to the paper. Display only: the
 * rows arrive as a page prop (invariant 8).
 */
defineProps<{
  exams: readonly HistoryItem[]
}>()

const { t, n, d } = useI18n()

function href(exam: HistoryItem): string {
  return exam.status === 'in_progress' ? `/exams/${exam.id}` : `/exams/${exam.id}/result`
}

function when(exam: HistoryItem): string {
  if (exam.submittedAt === null) return t('progress.exams.in_progress')

  const date = new Date(exam.submittedAt)

  return Number.isNaN(date.getTime())
    ? t('progress.exams.finished')
    : d(date, { day: 'numeric', month: 'short' })
}
</script>

<template>
  <UiCard as="section" padding="none" aria-labelledby="recent-exams-heading" data-recent-exams>
    <div class="flex items-start justify-between gap-3 px-5 pt-5">
      <div class="min-w-0">
        <p class="atelier-eyebrow flex items-center gap-1.5 text-[var(--color-ink-muted)]">
          <Icon name="graduation-cap" class="size-3.5" />
          {{ t('progress.exams.eyebrow') }}
        </p>
        <h2
          id="recent-exams-heading"
          class="mt-1 font-display text-[1.25rem] leading-tight font-semibold tracking-[-0.01em]"
        >
          {{ t('progress.exams.heading') }}
        </h2>
      </div>
      <Link
        v-if="exams.length > 0"
        href="/exams"
        class="shrink-0 rounded-full px-2 py-1 text-ui font-medium text-[var(--color-accent-ink)] underline-offset-2 hover:underline"
      >
        {{ t('progress.exams.view_all') }}
      </Link>
    </div>

    <ul v-if="exams.length > 0" class="mt-3 divide-y divide-[var(--color-hairline)] px-2 pb-2">
      <li v-for="exam in exams" :key="exam.id">
        <Link
          :href="href(exam)"
          class="flex items-center gap-3 rounded-tile px-3 py-3 transition-colors duration-[var(--duration-quick)] hover:bg-[var(--color-surface-sunk)] motion-reduce:transition-none"
        >
          <span
            class="flex size-11 shrink-0 items-baseline justify-center rounded-full pt-3 font-display text-[0.9375rem] leading-none font-semibold tabular-nums"
            :class="
              exam.status === 'in_progress' || exam.percent === null
                ? 'bg-[var(--color-surface-sunk)] text-[var(--color-ink)]'
                : exam.passed
                  ? 'bg-[var(--color-success-soft)] text-[var(--color-success-ink)]'
                  : 'bg-[var(--color-surface-sunk)] text-[var(--color-ink)]'
            "
            aria-hidden="true"
          >
            <template v-if="exam.percent === null">—</template>
            <template v-else
              >{{ n(Math.round(exam.percent)) }}<span class="text-[0.625rem]">%</span></template
            >
          </span>
          <span class="min-w-0 flex-1">
            <span class="block text-ui font-medium break-words text-[var(--color-ink)]">
              {{ exam.title }}
            </span>
            <span class="block text-[0.8125rem] text-[var(--color-ink-muted)]">
              {{
                exam.mode === 'exam'
                  ? t('progress.exams.mode_exam')
                  : t('progress.exams.mode_practice')
              }}
              · {{ t('progress.exams.questions', { count: exam.questionCount }) }} ·
              {{ when(exam) }}
              <!-- Phones: the badge column is dropped, the verdict moves into the line. -->
              <span
                v-if="exam.status !== 'in_progress'"
                class="sm:hidden"
                :class="
                  exam.passed
                    ? 'text-[var(--color-success-ink)]'
                    : 'text-[var(--color-warning-ink)]'
                "
                aria-hidden="true"
                >·
                {{
                  exam.passed ? t('progress.exams.passed') : t('progress.exams.not_passed')
                }}</span
              >
              <span v-if="exam.percent !== null" class="sr-only">
                {{ t('progress.exams.scored_sr', { percent: Math.round(exam.percent) }) }}
              </span>
            </span>
          </span>
          <UiBadge v-if="exam.status === 'in_progress'" tone="info" size="sm" dot>
            {{ t('progress.exams.in_progress') }}
          </UiBadge>
          <span v-else class="hidden sm:inline-flex">
            <UiBadge v-if="exam.passed" tone="success" size="sm" icon="check">{{
              t('progress.exams.passed')
            }}</UiBadge>
            <UiBadge v-else tone="warning" size="sm" icon="x">{{
              t('progress.exams.not_passed')
            }}</UiBadge>
          </span>
          <Icon name="chevron-right" class="size-4 shrink-0 text-[var(--color-ink-muted)]" />
        </Link>
      </li>
    </ul>

    <div v-if="exams.length > 0" class="border-t border-[var(--color-hairline)] px-5 py-3.5">
      <UiButton href="/exams" variant="soft" size="sm" icon="plus">{{
        t('progress.exams.new_session')
      }}</UiButton>
    </div>

    <div v-else class="px-5 pt-2 pb-5">
      <UiEmptyState
        compact
        icon="graduation-cap"
        :title="t('progress.exams.empty_title')"
        :description="t('progress.exams.empty_body')"
      >
        <template #actions>
          <UiButton href="/exams" icon="arrow-right">{{ t('progress.exams.go') }}</UiButton>
        </template>
      </UiEmptyState>
    </div>
  </UiCard>
</template>
