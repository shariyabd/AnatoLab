<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { AchievementStatusDto } from '@/types/progress'

/**
 * Every badge, earned and locked, with progress toward the locked ones.
 *
 * Progress is two numbers the server computed ("12 of 50") — never the rule
 * behind them. A badge whose rule cannot be evaluated shows locked with no
 * bar rather than an impossible target.
 */
const props = defineProps<{ achievements: readonly AchievementStatusDto[] }>()

const { t, d } = useI18n()

const earnedCount = computed(() => props.achievements.filter((badge) => badge.earned).length)

function earnedOn(iso: string | null): string {
  if (iso === null) return ''
  return d(iso, { day: 'numeric', month: 'short' })
}
</script>

<template>
  <div>
    <p class="mb-4 text-[0.875rem] text-[var(--color-ink-soft)]">
      {{
        t('progress.achievements.earned_count', {
          earned: earnedCount,
          count: achievements.length,
        })
      }}
    </p>

    <ul class="grid grid-cols-1 gap-3 min-[420px]:grid-cols-2 xl:grid-cols-3">
      <li
        v-for="badge in achievements"
        :key="badge.slug"
        class="flex gap-3 rounded-tile border p-3.5 transition-colors"
        :class="
          badge.earned
            ? 'border-transparent bg-[var(--color-accent-soft)]'
            : 'border-[var(--color-hairline)] bg-[var(--color-surface)]'
        "
        :data-earned="badge.earned"
      >
        <span
          class="relative flex size-11 shrink-0 items-center justify-center rounded-full"
          :class="
            badge.earned
              ? 'bg-[var(--color-accent-strong)] text-[var(--color-on-accent)]'
              : 'bg-[var(--color-surface-sunk)] text-[var(--color-ink-muted)]'
          "
          aria-hidden="true"
        >
          <Icon :name="badge.icon" class="size-5" />
          <span
            v-if="!badge.earned"
            class="absolute -right-0.5 -bottom-0.5 flex size-4.5 items-center justify-center rounded-full border-2 border-[var(--color-surface)] bg-[var(--color-ink-muted)] text-[var(--color-surface)]"
          >
            <Icon name="lock" class="size-2.5" />
          </span>
        </span>

        <div class="min-w-0 flex-1">
          <p class="flex items-center gap-1.5 text-[0.9375rem] font-semibold">
            {{ badge.name }}
            <span class="sr-only">{{
              badge.earned
                ? t('progress.achievements.earned_sr')
                : t('progress.achievements.locked_sr')
            }}</span>
          </p>
          <p class="text-[0.8125rem] leading-snug text-[var(--color-ink-soft)]">
            {{ badge.description }}
          </p>

          <p
            v-if="badge.earned"
            class="mt-1.5 text-[0.75rem] font-medium text-[var(--color-accent-ink)]"
          >
            {{ t('progress.achievements.earned_on', { date: earnedOn(badge.earnedAt) }) }}
          </p>

          <div v-else-if="badge.progress" class="mt-2">
            <div
              class="h-1.5 overflow-hidden rounded-full bg-[var(--color-surface-sunk)]"
              role="progressbar"
              :aria-label="t('progress.achievements.progress_label', { name: badge.name })"
              :aria-valuenow="badge.progress.current"
              aria-valuemin="0"
              :aria-valuemax="badge.progress.target"
            >
              <div
                class="h-full rounded-full bg-[var(--color-accent)]"
                :style="{ width: `${badge.progress.percent}%` }"
              />
            </div>
            <p class="mt-1 text-[0.75rem] tabular-nums text-[var(--color-ink-muted)]">
              {{
                t('progress.achievements.progress_value', {
                  current: badge.progress.current,
                  target: badge.progress.target,
                })
              }}
            </p>
          </div>
        </div>
      </li>
    </ul>
  </div>
</template>
