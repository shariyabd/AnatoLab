<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from '@/i18n'
import type { AccuracyDayDto } from '@/types/progress'
import { dayPercent, overallPercent, shortDate, trendGeometry, type TrendPoint } from './chartMath'

/**
 * Fourteen days of quiz accuracy (handover 18).
 *
 * One series, so no legend — the heading names it. A 2px line in the accent
 * with a 10% wash, 8px markers ringed in the surface colour, hairline grid at
 * 0/50/100 %. Days with no answers are gaps, never zeros: "did not practise"
 * and "got everything wrong" are different facts. Hover a point for the day's
 * numbers; the table view carries all of them.
 */
const props = defineProps<{ days: readonly AccuracyDayDto[] }>()

const { t, n, locale } = useI18n()

/** The window the server sends; named once so the headings follow it. */
const WINDOW_DAYS = 14

function pct(value: number): string {
  return n(value / 100, { style: 'percent', maximumFractionDigits: 0 })
}

// Close to the card's rendered width, so the 11px axis text stays about 11px
// rather than shrinking to ~6px in the three-column dashboard row.
const BOX = { width: 360, height: 180, left: 36, right: 14, top: 14, bottom: 24 }

const geometry = computed(() => trendGeometry(props.days, BOX))
const overall = computed(() => overallPercent(props.days))
const answered = computed(() => props.days.reduce((sum, day) => sum + day.attempts, 0))
const last = computed(() => geometry.value.points.at(-1) ?? null)

const hovered = ref<TrendPoint | null>(null)
const showTable = ref(false)

const ticks = [0, 50, 100].map((value) => ({
  value,
  y: BOX.top + (BOX.height - BOX.top - BOX.bottom) * (1 - value / 100),
}))

const xLabels = computed(() => {
  const count = props.days.length
  if (count === 0) return []
  const step = count > 1 ? (BOX.width - BOX.left - BOX.right) / (count - 1) : 0
  return [0, Math.floor((count - 1) / 2), count - 1]
    .filter((index, position, all) => all.indexOf(index) === position)
    .map((index) => ({
      x: BOX.left + step * index,
      text: shortDate(props.days[index]?.date ?? '', locale.value),
      anchor: index === 0 ? 'start' : index === count - 1 ? 'end' : 'middle',
    }))
})

function pointLabel(point: TrendPoint): string {
  return t('progress.accuracy.point', {
    date: shortDate(point.date, locale.value),
    percent: pct(point.percent),
    count: point.attempts,
  })
}
</script>

<template>
  <figure class="space-y-3">
    <figcaption class="flex flex-wrap items-baseline justify-between gap-2">
      <span class="text-[0.875rem] text-[var(--color-ink-soft)]">
        <template v-if="overall !== null">
          {{ t('progress.accuracy.summary', { percent: pct(overall), count: answered }) }}
        </template>
        <template v-else>{{ t('progress.accuracy.no_answers', { days: WINDOW_DAYS }) }}</template>
      </span>
      <button
        v-if="overall !== null"
        type="button"
        class="text-[0.8125rem] font-medium text-[var(--color-accent-ink)] underline-offset-2 hover:underline"
        :aria-expanded="showTable"
        @click="showTable = !showTable"
      >
        {{ showTable ? t('progress.chart.show_chart') : t('progress.chart.show_table') }}
      </button>
    </figcaption>

    <p
      v-if="overall === null"
      class="rounded-tile bg-[var(--color-surface-sunk)] px-4 py-8 text-center text-[0.875rem] text-[var(--color-ink-soft)]"
    >
      {{ t('progress.accuracy.empty') }}
    </p>

    <div v-else-if="!showTable" class="relative">
      <svg
        :viewBox="`0 0 ${BOX.width} ${BOX.height}`"
        class="block h-auto w-full"
        role="img"
        :aria-label="t('progress.accuracy.aria', { days: WINDOW_DAYS, percent: pct(overall) })"
        @mouseleave="hovered = null"
      >
        <g v-for="tick in ticks" :key="tick.value">
          <line
            :x1="BOX.left"
            :x2="BOX.width - BOX.right"
            :y1="tick.y"
            :y2="tick.y"
            stroke="var(--color-hairline)"
            stroke-width="1"
          />
          <text
            :x="BOX.left - 8"
            :y="tick.y + 4"
            text-anchor="end"
            class="fill-[var(--color-ink-muted)] text-[11px] tabular-nums"
          >
            {{ pct(tick.value) }}
          </text>
        </g>

        <text
          v-for="label in xLabels"
          :key="label.x"
          :x="label.x"
          :y="BOX.height - 6"
          :text-anchor="label.anchor"
          class="fill-[var(--color-ink-muted)] text-[11px]"
        >
          {{ label.text }}
        </text>

        <path :d="geometry.area" fill="var(--color-accent)" fill-opacity="0.1" />
        <path
          :d="geometry.line"
          fill="none"
          stroke="var(--color-accent-strong)"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
        />

        <g v-for="point in geometry.points" :key="point.date">
          <circle
            :cx="point.x"
            :cy="point.y"
            :r="hovered?.date === point.date ? 6 : 4"
            fill="var(--color-accent-strong)"
            stroke="var(--color-surface)"
            stroke-width="2"
          />
          <!-- A hit target larger than the mark. -->
          <circle
            :cx="point.x"
            :cy="point.y"
            r="14"
            fill="transparent"
            class="cursor-pointer"
            @mouseenter="hovered = point"
          >
            <title>{{ pointLabel(point) }}</title>
          </circle>
        </g>

        <text
          v-if="last && !hovered"
          :x="Math.min(last.x, BOX.width - BOX.right)"
          :y="Math.max(last.y - 10, BOX.top + 8)"
          text-anchor="end"
          class="fill-[var(--color-ink)] text-[12px] font-semibold"
        >
          {{ pct(last.percent) }}
        </text>
      </svg>

      <div
        v-if="hovered"
        class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-[calc(100%+10px)] rounded-tile bg-[var(--color-ink)] px-2.5 py-1.5 text-[0.75rem] whitespace-nowrap text-[var(--color-paper)] shadow-[var(--shadow-overlay)]"
        :style="{
          left: `${(100 * hovered.x) / BOX.width}%`,
          top: `${(100 * hovered.y) / BOX.height}%`,
        }"
        aria-hidden="true"
      >
        {{ pointLabel(hovered) }}
      </div>
    </div>

    <div v-else class="max-h-72 overflow-auto rounded-tile border border-[var(--color-hairline)]">
      <table class="w-full text-left text-[0.8125rem]">
        <caption class="sr-only">
          {{
            t('progress.accuracy.table_caption', { days: WINDOW_DAYS })
          }}
        </caption>
        <thead class="sticky top-0 bg-[var(--color-surface-sunk)]">
          <tr>
            <th scope="col" class="px-3 py-2 font-semibold">{{ t('progress.chart.day') }}</th>
            <th scope="col" class="px-3 py-2 text-right font-semibold">
              {{ t('progress.accuracy.col_answers') }}
            </th>
            <th scope="col" class="px-3 py-2 text-right font-semibold">
              {{ t('progress.accuracy.col_correct') }}
            </th>
            <th scope="col" class="px-3 py-2 text-right font-semibold">
              {{ t('progress.accuracy.col_accuracy') }}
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
            <td class="px-3 py-1.5 text-right tabular-nums">{{ n(day.attempts) }}</td>
            <td class="px-3 py-1.5 text-right tabular-nums">{{ n(day.correct) }}</td>
            <td class="px-3 py-1.5 text-right tabular-nums">
              {{ dayPercent(day) === null ? '—' : pct(dayPercent(day) ?? 0) }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </figure>
</template>
