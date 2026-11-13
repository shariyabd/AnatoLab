<script setup lang="ts">
/**
 * What a student sees before they have done anything (handover 14, PRD §36
 * phase 7 "onboarding").
 *
 * The dashboard is a page of numbers about work you have done. On the first
 * visit there is no work, so it is a page of zeroes — accurate, and useless as
 * a place to start. This replaces the zeroes with the three things worth doing
 * first, in the order PRD §2.3 walks them, so a new student and a judge both
 * arrive somewhere rather than at a report about nothing.
 *
 * It is presentation only: it takes no props it has to compute anything from,
 * links to routes that already exist, and adds no feature. The one rule it
 * follows is that each step says what the student will *do*, not what the
 * platform *has* — "rotate the heart and click a chamber" rather than
 * "3D viewer with structure selection". The words live in
 * lang/<locale>/ui/dashboard.json under `first_run`.
 */
import { Link } from '@inertiajs/vue3'
import { useI18n } from '@/i18n'

defineProps<{ name: string | null }>()

const { t, n } = useI18n()

const steps = [
  { key: 'heart', href: '/explore/heart' },
  { key: 'circulation', href: '/lessons/blood-circulation' },
  { key: 'mission', href: '/missions/trace-the-blood' },
] as const
</script>

<template>
  <section
    aria-labelledby="first-run-heading"
    class="rounded-lg border border-[var(--color-accent)] bg-[var(--color-surface-raised)] p-5"
  >
    <h2 id="first-run-heading" class="text-lg font-semibold tracking-tight">
      {{
        name
          ? t('dashboard.first_run.heading', { name })
          : t('dashboard.first_run.heading_anonymous')
      }}
    </h2>

    <p class="mt-1 max-w-2xl text-sm text-[var(--color-ink-muted)]">
      {{ t('dashboard.first_run.intro') }}
    </p>

    <ol class="mt-4 grid gap-3 sm:grid-cols-3">
      <li v-for="(step, index) in steps" :key="step.href">
        <Link
          :href="step.href"
          class="flex h-full flex-col rounded-md border border-[var(--color-border-subtle)] bg-[var(--color-surface)] p-4 transition-colors hover:border-[var(--color-accent)]"
        >
          <span
            class="text-[0.6875rem] font-semibold uppercase tracking-wide text-[var(--color-ink-muted)]"
          >
            {{
              t('dashboard.first_run.step_label', {
                number: n(index + 1),
                kicker: t(`dashboard.first_run.steps.${step.key}.kicker`),
              })
            }}
          </span>

          <span class="mt-1 text-sm font-semibold">
            {{ t(`dashboard.first_run.steps.${step.key}.title`) }}
          </span>

          <span class="mt-2 text-xs leading-relaxed text-[var(--color-ink-muted)]">
            {{ t(`dashboard.first_run.steps.${step.key}.body`) }}
          </span>
        </Link>
      </li>
    </ol>
  </section>
</template>
