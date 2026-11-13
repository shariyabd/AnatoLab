<script setup lang="ts">
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import { UiCard, UiEmptyState, UiSegmented, UiStat, type UiOption } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AnalyticsOverview } from '@/types/admin'

/**
 * Basic usage analytics — PRD §19, §29, §30.
 *
 * Aggregate only: nothing here identifies a student. Per-student breakdowns are
 * teacher functionality, which PRD §19 defers to Phase 2.
 *
 * Read-only. It reads `learning_events` and `learning_mastery`, which F10 owns
 * and writes; handover 13 creates no tables.
 *
 * The activity chart is inline SVG rather than a charting dependency: it is one
 * polyline over at most 90 points, and adding a library for that would need
 * approval and a licence check (docs/engineering.md §5).
 */
const props = defineProps<{ days: number; overview: AnalyticsOverview }>()

const { t, n, d } = useI18n()

const peak = computed(() =>
  Math.max(1, ...props.overview.dailyActivity.map((point) => point.events)),
)

/** The polyline for the activity sparkline, in a 100×30 viewBox. */
const activityPath = computed(() => {
  const points = props.overview.dailyActivity

  if (points.length === 0) return ''

  return points
    .map((point, index) => {
      const x = points.length === 1 ? 0 : (index / (points.length - 1)) * 100
      const y = 30 - (point.events / peak.value) * 28

      return `${x.toFixed(2)},${y.toFixed(2)}`
    })
    .join(' ')
})

/** The same polyline closed to the baseline, for the soft fill under it. */
const activityArea = computed(() =>
  activityPath.value === '' ? '' : `0,30 ${activityPath.value} 100,30`,
)

const windowOptions = computed<UiOption[]>(() =>
  [7, 30, 90].map((count) => ({
    value: String(count),
    label: t('admin.analytics.days', { count }),
  })),
)

const windowDays = computed<string>({
  get: () => String(props.days),
  set: (days) => {
    router.visit('/admin/analytics', {
      data: { days },
      preserveState: true,
      preserveScroll: true,
    })
  },
})

const eventRows = computed(() =>
  Object.entries(props.overview.eventCounts).sort(([, a], [, b]) => b - a),
)

const eventPeak = computed(() => Math.max(1, ...eventRows.value.map(([, count]) => count)))

/**
 * `learning_mastery.mastery_score` is stored on a 0–100 scale (see its
 * migration), so it is already a percentage: clamp and round, never ×100.
 */
function percent(mastery: number): number {
  return Math.round(Math.min(100, Math.max(0, mastery)))
}

/** An event type's name from the catalog; unknown types are made readable. */
function eventName(key: string): string {
  const catalogKey = `admin.analytics.event_types.${key}`
  const name = t(catalogKey)

  if (name !== catalogKey) return name

  const words = key.replace(/[._-]+/g, ' ').trim()

  return words.charAt(0).toUpperCase() + words.slice(1)
}

/** `YYYY-MM-DD` from the server, as a date in the admin's language. */
function day(value: string, style: 'short' | 'medium' = 'medium'): string {
  // Midday, so no time zone can move the calendar date.
  const date = new Date(`${value}T12:00:00`)

  if (Number.isNaN(date.getTime())) return value

  return style === 'short' ? d(date, { day: 'numeric', month: 'short' }) : d(date)
}

function percentText(mastery: number): string {
  return n(percent(mastery) / 100, { style: 'percent', maximumFractionDigits: 0 })
}
</script>

<template>
  <AdminPage
    :title="t('admin.analytics.title')"
    :description="
      t('admin.analytics.description', { since: day(overview.since), until: day(overview.until) })
    "
  >
    <template #actions>
      <UiSegmented
        v-model="windowDays"
        :options="windowOptions"
        :label="t('admin.analytics.window')"
        size="sm"
      />
    </template>

    <div class="grid gap-4 sm:grid-cols-3">
      <UiCard>
        <UiStat
          :label="t('admin.analytics.active_learners')"
          :value="n(overview.activeLearners)"
          icon="users"
        />
      </UiCard>
      <UiCard>
        <UiStat
          :label="t('admin.analytics.learning_events')"
          :value="n(overview.totalEvents)"
          icon="activity"
          tone="info"
        />
      </UiCard>
      <UiCard>
        <UiStat
          :label="t('admin.analytics.awaiting_review')"
          :value="n(overview.questionsAwaitingReview)"
          icon="clock"
          tone="warning"
        />
      </UiCard>
    </div>

    <UiCard class="mt-6" padding="lg">
      <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <h2 class="font-display text-[1.25rem] font-semibold">
          {{ t('admin.analytics.daily_activity') }}
        </h2>
        <p v-if="activityPath !== ''" class="text-[0.8125rem] text-[var(--color-ink-muted)]">
          {{ t('admin.analytics.busiest_day') }}
          <span class="font-medium text-[var(--color-ink)] tabular-nums">
            {{ t('admin.analytics.events', { count: peak }) }}
          </span>
        </p>
      </div>

      <svg
        v-if="activityPath !== ''"
        class="mt-4 h-32 w-full"
        viewBox="0 0 100 30"
        preserveAspectRatio="none"
        role="img"
        :aria-label="t('admin.analytics.chart_label', { peak })"
      >
        <polygon :points="activityArea" fill="var(--color-accent-soft)" />
        <polyline
          :points="activityPath"
          fill="none"
          stroke="var(--color-accent-strong)"
          stroke-width="1.5"
          stroke-linejoin="round"
          vector-effect="non-scaling-stroke"
        />
      </svg>
      <div
        v-if="activityPath !== ''"
        class="mt-1.5 flex justify-between border-t border-[var(--color-hairline)] pt-1.5 text-[0.75rem] text-[var(--color-ink-muted)] tabular-nums"
        aria-hidden="true"
      >
        <span>{{ day(overview.dailyActivity[0]?.date ?? '', 'short') }}</span>
        <span>
          {{ day(overview.dailyActivity[overview.dailyActivity.length - 1]?.date ?? '', 'short') }}
        </span>
      </div>

      <UiEmptyState
        v-else
        compact
        icon="bar-chart"
        :title="t('admin.analytics.no_activity_title')"
        :description="t('admin.analytics.no_activity_description')"
      />

      <!-- The accessible equivalent of the chart above (PRD §31). -->
      <details v-if="overview.dailyActivity.length > 0" class="mt-3">
        <summary class="cursor-pointer text-ui text-[var(--color-ink-muted)]">
          {{ t('admin.analytics.as_table') }}
        </summary>
        <ul class="mt-2 grid grid-cols-2 gap-x-6 gap-y-0.5 text-[0.8125rem] sm:grid-cols-4">
          <li
            v-for="point in overview.dailyActivity"
            :key="point.date"
            class="flex justify-between gap-2"
          >
            <span class="text-[var(--color-ink-muted)]">{{ day(point.date, 'short') }}</span>
            <span class="tabular-nums">{{ n(point.events) }}</span>
          </li>
        </ul>
      </details>
    </UiCard>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
      <UiCard padding="lg">
        <h2 class="font-display text-[1.25rem] font-semibold">
          {{ t('admin.analytics.events_by_type') }}
        </h2>

        <ul v-if="eventRows.length > 0" class="mt-4 space-y-3 text-ui">
          <li v-for="[type, count] in eventRows" :key="type">
            <div class="flex justify-between gap-4">
              <span class="text-[var(--color-ink-soft)]">{{ eventName(type) }}</span>
              <span class="font-medium tabular-nums">{{ n(count) }}</span>
            </div>
            <div class="mt-1 h-1.5 rounded-full bg-[var(--color-surface-sunk)]" aria-hidden="true">
              <div
                class="h-full rounded-full bg-[var(--color-info-ink)]"
                :style="{ width: `${(count / eventPeak) * 100}%` }"
              />
            </div>
          </li>
        </ul>

        <UiEmptyState
          v-else
          compact
          icon="activity"
          :title="t('admin.analytics.nothing_recorded')"
        />
      </UiCard>

      <UiCard padding="lg">
        <h2 class="font-display text-[1.25rem] font-semibold">
          {{ t('admin.analytics.mastery_by_organ') }}
        </h2>
        <p class="mt-1 text-[0.8125rem] text-[var(--color-ink-muted)]">
          {{ t('admin.analytics.mastery_note') }}
        </p>

        <ul v-if="overview.masteryByOrgan.length > 0" class="mt-4 space-y-3 text-ui">
          <li v-for="row in overview.masteryByOrgan" :key="row.organ">
            <div class="flex flex-wrap justify-between gap-x-4 gap-y-0.5">
              <span>{{ row.organ }}</span>
              <span class="text-[var(--color-ink-muted)] tabular-nums">
                {{
                  t('admin.analytics.mastery_row', {
                    percent: percentText(row.mastery),
                    count: row.learners,
                  })
                }}
              </span>
            </div>
            <div class="mt-1 h-1.5 rounded-full bg-[var(--color-surface-sunk)]" aria-hidden="true">
              <div
                class="h-full rounded-full bg-[var(--color-accent-strong)]"
                :style="{ width: `${percent(row.mastery)}%` }"
              />
            </div>
          </li>
        </ul>

        <UiEmptyState v-else compact icon="trending-up" :title="t('admin.analytics.no_mastery')" />
      </UiCard>
    </div>
  </AdminPage>
</template>
