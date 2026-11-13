<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiBadge } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { HistoryItem } from '@/types/exams'

/**
 * Past sessions: a table from `md` up, stacked cards below it. A session
 * still in progress links back to the exam instead of to a result.
 */
defineProps<{ items: readonly HistoryItem[] }>()

const { t, n, d } = useI18n()

function when(item: HistoryItem): string {
  if (item.submittedAt === null) return '—'
  const date = new Date(item.submittedAt)

  return Number.isNaN(date.getTime()) ? '—' : d(date)
}

function href(item: HistoryItem): string {
  return item.status === 'in_progress' ? `/exams/${item.id}` : `/exams/${item.id}/result`
}

function score(item: HistoryItem): string {
  return item.percent === null ? '—' : n(Math.round(item.percent) / 100, { style: 'percent' })
}
</script>

<template>
  <div>
    <!-- md+: table -->
    <table class="hidden w-full text-left text-ui md:table">
      <caption class="sr-only">
        {{
          t('exams.history.caption')
        }}
      </caption>
      <thead>
        <tr class="border-b border-[var(--color-hairline)] text-[var(--color-ink-soft)]">
          <th scope="col" class="atelier-eyebrow py-3 pr-4 font-semibold">
            {{ t('exams.history.session') }}
          </th>
          <th scope="col" class="atelier-eyebrow py-3 pr-4 font-semibold">
            {{ t('exams.history.mode') }}
          </th>
          <th scope="col" class="atelier-eyebrow py-3 pr-4 text-right font-semibold">
            {{ t('exams.history.score') }}
          </th>
          <th scope="col" class="atelier-eyebrow py-3 pr-4 font-semibold">
            {{ t('exams.history.outcome') }}
          </th>
          <th scope="col" class="atelier-eyebrow py-3 pr-4 font-semibold">
            {{ t('exams.history.date') }}
          </th>
          <th scope="col" class="py-3">
            <span class="sr-only">{{ t('exams.history.open') }}</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="item in items"
          :key="item.id"
          class="border-b border-[var(--color-hairline)] last:border-0 hover:bg-[var(--color-paper)]"
        >
          <td class="py-3.5 pr-4">
            <p class="font-medium">{{ item.title }}</p>
            <p class="text-[0.75rem] text-[var(--color-ink-muted)]">
              {{ t('exams.history.questions', { count: item.questionCount }) }}
            </p>
          </td>
          <td class="py-3.5 pr-4 text-[var(--color-ink-soft)]">
            {{ t(`exams.mode.${item.mode}`) }}
          </td>
          <td class="py-3.5 pr-4 text-right font-semibold tabular-nums">{{ score(item) }}</td>
          <td class="py-3.5 pr-4">
            <UiBadge v-if="item.status === 'in_progress'" tone="info" size="sm" dot>{{
              t('exams.history.in_progress')
            }}</UiBadge>
            <UiBadge v-else-if="item.passed" tone="success" size="sm" icon="check">{{
              t('exams.history.passed')
            }}</UiBadge>
            <UiBadge v-else tone="danger" size="sm">{{ t('exams.history.not_passed') }}</UiBadge>
          </td>
          <td class="py-3.5 pr-4 text-[var(--color-ink-soft)]">{{ when(item) }}</td>
          <td class="py-3.5 text-right">
            <Link
              :href="href(item)"
              class="inline-flex items-center gap-1 font-medium text-[var(--color-accent-ink)] hover:underline"
            >
              {{
                item.status === 'in_progress'
                  ? t('exams.history.resume')
                  : t('exams.history.result')
              }}
              <Icon name="arrow-right" class="size-3.5" />
              <span class="sr-only">{{ t('exams.history.for', { title: item.title }) }}</span>
            </Link>
          </td>
        </tr>
      </tbody>
    </table>

    <!-- < md: cards -->
    <ul class="grid grid-cols-1 gap-3 md:hidden" role="list">
      <li v-for="item in items" :key="item.id">
        <Link
          :href="href(item)"
          class="flex items-center gap-3 rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface)] p-3.5"
        >
          <div class="min-w-0 flex-1">
            <p class="truncate font-medium">{{ item.title }}</p>
            <p class="text-[0.75rem] text-[var(--color-ink-muted)]">
              {{ t(`exams.mode.${item.mode}`) }} · {{ when(item) }}
            </p>
          </div>
          <span class="font-semibold tabular-nums">{{ score(item) }}</span>
          <UiBadge v-if="item.status === 'in_progress'" tone="info" size="sm">{{
            t('exams.history.resume')
          }}</UiBadge>
          <UiBadge v-else-if="item.passed" tone="success" size="sm" icon="check">{{
            t('exams.history.passed')
          }}</UiBadge>
          <UiBadge v-else tone="danger" size="sm" class="shrink-0">{{
            t('exams.history.not_passed')
          }}</UiBadge>
        </Link>
      </li>
    </ul>
  </div>
</template>
