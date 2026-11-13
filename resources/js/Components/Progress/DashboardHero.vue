<script setup lang="ts">
import { computed } from 'vue'
import { UiProgressRing } from '@/Components/Ui'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { GamificationDto } from '@/types/progress'

/**
 * The dashboard's greeting: name, level ring, XP and streak.
 *
 * The ring is `xpIntoLevel / xpForLevel` exactly as the server sent it — the
 * level curve is GamificationService's rule, not this component's.
 */
const props = defineProps<{
  name: string | null
  firstRun: boolean
  gamification: GamificationDto
}>()

const { t, n } = useI18n()

const greeting = computed(() => {
  const hour = new Date().getHours()
  const part = t(
    hour < 12
      ? 'dashboard.hero.greeting_morning'
      : hour < 18
        ? 'dashboard.hero.greeting_afternoon'
        : 'dashboard.hero.greeting_evening',
  )
  return props.name
    ? t('dashboard.hero.greeting_named', { greeting: part, name: props.name.split(' ')[0] })
    : part
})

const toNext = computed(() =>
  Math.max(0, props.gamification.xpForLevel - props.gamification.xpIntoLevel),
)
</script>

<template>
  <section
    class="relative overflow-hidden rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)] p-6 shadow-card sm:p-8"
    aria-labelledby="dashboard-greeting"
  >
    <div
      class="pointer-events-none absolute -top-24 -right-16 size-72 rounded-full bg-[var(--color-accent-soft)] opacity-70 blur-2xl"
      aria-hidden="true"
    />

    <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
      <div class="min-w-0">
        <p class="text-label uppercase text-[var(--color-ink-soft)]">
          {{ firstRun ? t('dashboard.hero.eyebrow_welcome') : t('dashboard.hero.eyebrow_desk') }}
        </p>
        <h1
          id="dashboard-greeting"
          class="mt-1 font-display text-[2rem] leading-tight font-semibold sm:text-[2.5rem]"
        >
          {{ greeting }}
        </h1>
        <p class="mt-2 max-w-lg font-body text-[var(--color-ink-soft)]">
          <template v-if="firstRun">{{ t('dashboard.hero.lead_first_run') }}</template>
          <template v-else-if="gamification.streakDays > 0">
            {{ t('dashboard.hero.lead_streak', { count: gamification.streakDays }) }}
          </template>
          <template v-else>{{ t('dashboard.hero.lead_default') }}</template>
        </p>
      </div>

      <div class="flex shrink-0 items-center gap-5">
        <UiProgressRing
          :value="gamification.xpIntoLevel"
          :max="Math.max(1, gamification.xpForLevel)"
          :size="92"
          :stroke="8"
          :label="
            t('dashboard.hero.ring_label', {
              level: gamification.level,
              current: gamification.xpIntoLevel,
              target: gamification.xpForLevel,
            })
          "
        >
          <span class="flex flex-col items-center leading-none">
            <span
              class="text-[0.625rem] font-semibold tracking-wider text-[var(--color-ink-soft)] uppercase"
              >{{ t('dashboard.hero.level') }}</span
            >
            <span class="mt-0.5 font-display text-[1.75rem] font-semibold">{{
              n(gamification.level)
            }}</span>
          </span>
        </UiProgressRing>

        <dl class="space-y-2">
          <div>
            <dt class="sr-only">{{ t('dashboard.hero.experience') }}</dt>
            <dd class="flex items-baseline gap-1.5">
              <span class="font-display text-[1.375rem] font-semibold">{{
                n(gamification.xp)
              }}</span>
              <span class="text-[0.8125rem] text-[var(--color-ink-soft)]">{{
                t('dashboard.hero.xp')
              }}</span>
            </dd>
            <dd class="text-[0.75rem] text-[var(--color-ink-muted)]">
              {{ t('dashboard.hero.to_next', { xp: toNext, level: gamification.level + 1 }) }}
            </dd>
          </div>
          <div class="flex items-center gap-1.5">
            <dt class="sr-only">{{ t('dashboard.hero.streak') }}</dt>
            <Icon
              name="flame"
              class="size-5"
              :class="
                gamification.streakDays > 0
                  ? 'text-[var(--color-accent-strong)] motion-safe:animate-pulse'
                  : 'text-[var(--color-ink-muted)]'
              "
            />
            <dd
              class="text-[0.875rem] font-medium"
              :class="gamification.streakDays > 0 ? '' : 'text-[var(--color-ink-soft)]'"
            >
              {{
                gamification.streakDays > 0
                  ? t('dashboard.hero.streak_days', { count: gamification.streakDays })
                  : t('dashboard.hero.no_streak')
              }}
            </dd>
          </div>
        </dl>
      </div>
    </div>
  </section>
</template>
