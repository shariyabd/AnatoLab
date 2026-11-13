<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from '@/i18n'
import type { ActivityDayDto } from '@/types/progress'
import {
  activeDays,
  heatCells,
  shortDate,
  weekdayLabels,
  type HeatCell,
  type HeatLevel,
} from './chartMath'

/**
 * Twelve weeks of activity, one square per day (handover 18).
 *
 * A single sequential hue — the coral accent mixed into the surface in four
 * steps — because the only job is "how much". A legend states the scale, a
 * hover tooltip gives the exact count, and the same numbers are available as a
 * table for anyone who cannot or would rather not read a colour grid.
 */
const props = defineProps<{ days: readonly ActivityDayDto[] }>()

const { t, n, locale } = useI18n()

const CELL = 14
const GAP = 3
const LABEL_WIDTH = 30

const LEVEL_FILL: Record<HeatLevel, string> = {
  0: 'var(--color-surface-sunk)',
  1: 'color-mix(in srgb, var(--color-accent) 30%, var(--color-surface))',
  2: 'color-mix(in srgb, var(--color-accent) 55%, var(--color-surface))',
  3: 'var(--color-accent)',
  4: 'var(--color-accent-deep)',
}

const cells = computed(() => heatCells(props.days))
const columns = computed(() => Math.max(1, Math.ceil(props.days.length / 7)))
const width = computed(() => LABEL_WIDTH + columns.value * (CELL + GAP))
const height = 7 * (CELL + GAP)
const total = computed(() => props.days.reduce((sum, day) => sum + day.count, 0))
const active = computed(() => activeDays(props.days))
const weeks = computed(() => Math.round(props.days.length / 7))
const weekdays = computed(() => weekdayLabels(locale.value))

const hovered = ref<HeatCell | null>(null)
const showTable = ref(false)

const tooltipStyle = computed(() => {
  const cell = hovered.value
  if (cell === null) return {}
  const x = LABEL_WIDTH + cell.column * (CELL + GAP) + CELL / 2
  const y = cell.row * (CELL + GAP)
  return {
    left: `${(100 * x) / width.value}%`,
    top: `${(100 * y) / height}%`,
  }
})

function x(cell: HeatCell): number {
  return LABEL_WIDTH + cell.column * (CELL + GAP)
}

function y(cell: HeatCell): number {
  return cell.row * (CELL + GAP)
}

function label(cell: HeatCell): string {
  return t('progress.heatmap.cell', {
    date: shortDate(cell.date, locale.value),
    count: cell.count,
  })
}
</script>

<template>
  <figure class="space-y-3">
    <figcaption class="flex flex-wrap items-baseline justify-between gap-2">
      <span class="text-[0.875rem] text-[var(--color-ink-soft)]">
        <span class="font-semibold text-[var(--color-ink)]">{{
          t('progress.heatmap.active_days', { count: active })
        }}</span>
        ·
        {{ t('progress.heatmap.activities_in_weeks', { count: total, weeks }) }}
      </span>
      <button
        type="button"
        class="text-[0.8125rem] font-medium text-[var(--color-accent-ink)] underline-offset-2 hover:underline"
        :aria-expanded="showTable"
        @click="showTable = !showTable"
      >
        {{ showTable ? t('progress.chart.show_chart') : t('progress.chart.show_table') }}
      </button>
    </figcaption>

    <div v-if="!showTable" class="relative">
      <svg
        :viewBox="`0 0 ${width} ${height}`"
        class="block h-auto w-full max-w-[34rem]"
        role="img"
        :aria-label="t('progress.heatmap.aria', { active, total, weeks })"
        @mouseleave="hovered = null"
      >
        <text
          v-for="(day, index) in weekdays"
          :key="index"
          :x="0"
          :y="index * (CELL + GAP) + CELL - 3"
          class="fill-[var(--color-ink-muted)] text-[9px]"
        >
          {{ day ?? '' }}
        </text>
        <rect
          v-for="cell in cells"
          :key="cell.date"
          :x="x(cell)"
          :y="y(cell)"
          :width="CELL"
          :height="CELL"
          rx="3"
          :fill="LEVEL_FILL[cell.level]"
          :stroke="hovered?.date === cell.date ? 'var(--color-ink)' : 'none'"
          stroke-width="1.5"
          :data-level="cell.level"
          @mouseenter="hovered = cell"
        >
          <title>{{ label(cell) }}</title>
        </rect>
      </svg>

      <div
        v-if="hovered"
        class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-[calc(100%+6px)] rounded-tile bg-[var(--color-ink)] px-2.5 py-1.5 text-[0.75rem] whitespace-nowrap text-[var(--color-paper)] shadow-[var(--shadow-overlay)]"
        :style="tooltipStyle"
        aria-hidden="true"
      >
        {{ label(hovered) }}
      </div>

      <div
        class="mt-2 flex items-center gap-1.5 text-[0.75rem] text-[var(--color-ink-muted)]"
        aria-hidden="true"
      >
        <span>{{ t('progress.chart.less') }}</span>
        <span
          v-for="level in [0, 1, 2, 3, 4] as HeatLevel[]"
          :key="level"
          class="size-3 rounded-[3px]"
          :style="{ backgroundColor: LEVEL_FILL[level] }"
        />
        <span>{{ t('progress.chart.more') }}</span>
      </div>
    </div>

    <div v-else class="max-h-72 overflow-auto rounded-tile border border-[var(--color-hairline)]">
      <table class="w-full text-left text-[0.8125rem]">
        <caption class="sr-only">
          {{
            t('progress.heatmap.table_caption', { weeks })
          }}
        </caption>
        <thead class="sticky top-0 bg-[var(--color-surface-sunk)]">
          <tr>
            <th scope="col" class="px-3 py-2 font-semibold">{{ t('progress.chart.day') }}</th>
            <th scope="col" class="px-3 py-2 text-right font-semibold">
              {{ t('progress.heatmap.col_activities') }}
            </th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="day in [...days].reverse()"
            :key="day.date"
            class="border-t border-[var(--color-hairline)]"
          >
            <td class="px-3 py-1.5">{{ shortDate(day.date, locale) }}</td>
            <td class="px-3 py-1.5 text-right tabular-nums">{{ n(day.count) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </figure>
</template>
