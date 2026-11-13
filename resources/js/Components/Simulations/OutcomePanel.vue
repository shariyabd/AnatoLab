<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiBadge, type UiTone } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { SimulationOutcome, SimulationReadout, SimulationStep } from '@/types/simulations'

/**
 * What the model says is now true, why it is saying it, and who wrote the words.
 *
 * Three things here are required rather than decorative:
 *
 * - **The notice.** PRD §14 and §24: an educational model, never a diagnosis.
 *   It ships with every step and is rendered with every step, because a
 *   disclaimer that appears once at the top of a page is a disclaimer for the
 *   first screenful only.
 * - **The source.** A student is told whether an author or a model wrote the
 *   explanation, because those are different claims.
 * - **The condition.** Each outcome shows the rule that fired it — `output <
 *   0.8` — so the simulation is legible rather than oracular. It is authored
 *   content, not a mechanism the client could run. When the variable is one
 *   of the page's readouts it is shown by that readout's (localised) label
 *   and the threshold in the locale's digits — `রক্তে প্রবেশ করা অক্সিজেন <
 *   ০.৯৩` — so the rule reads in Bangla too; anything else stays verbatim.
 *
 * The tone (baseline / changed / end state) is read from the step the server
 * sent — `sequence`, `outcomes`, `isTerminal` — never computed from numbers.
 */
const props = defineProps<{
  step: SimulationStep
  /** The page's dials, used to name a condition's variable. */
  readouts?: readonly SimulationReadout[]
}>()

const { t, n } = useI18n()

const CONDITION = /^\s*([A-Za-z_][A-Za-z0-9_]*)\s*(<=|>=|<|>|==|=)\s*(-?\d+(?:\.(\d+))?)\s*$/
const OPERATORS: Record<string, string> = {
  '<=': '≤',
  '>=': '≥',
  '==': '=',
  '=': '=',
  '<': '<',
  '>': '>',
}

/** The condition as a student reads it; the authored text when it cannot be parsed. */
function conditionText(outcome: SimulationOutcome): string {
  const match = CONDITION.exec(outcome.condition)
  const readout = match ? props.readouts?.find((dial) => dial.key === match[1]) : undefined
  if (!match || readout === undefined) return outcome.condition

  const decimals = match[4]?.length ?? 0
  const value = n(Number(match[3]), {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
  })

  return `${readout.label} ${OPERATORS[match[2]!] ?? match[2]} ${value}`
}

/** `label` is an i18n key under `simulations.outcome.source`. */
const SOURCE: Record<string, { label: string; icon: string }> = {
  curated: { label: 'simulations.outcome.source.curated', icon: 'book-open' },
  tutor: { label: 'simulations.outcome.source.tutor', icon: 'bot' },
  fallback: { label: 'simulations.outcome.source.fallback', icon: 'sliders' },
}

const state = computed<{ tone: UiTone; label: string; icon: string }>(() => {
  if (props.step.isTerminal) {
    return { tone: 'danger', label: t('simulations.outcome.state.terminal'), icon: 'alert' }
  }
  if (props.step.outcomes.length > 0) {
    return { tone: 'warning', label: t('simulations.outcome.state.changed'), icon: 'activity' }
  }
  if (props.step.sequence === 0) {
    return { tone: 'info', label: t('simulations.outcome.state.baseline'), icon: 'heart-pulse' }
  }

  return { tone: 'success', label: t('simulations.outcome.state.stable'), icon: 'check-circle' }
})

function sourceLabel(source: string): string {
  const key = SOURCE[source]?.label

  return key === undefined ? source : t(key)
}
</script>

<template>
  <section
    aria-labelledby="simulation-outcome"
    aria-live="polite"
    class="rounded-card border bg-[var(--color-surface)] p-5 shadow-card sm:p-6"
    :class="step.isTerminal ? 'border-[var(--color-danger-ink)]' : 'border-[var(--color-hairline)]'"
  >
    <div class="flex flex-wrap items-start justify-between gap-3">
      <h2
        id="simulation-outcome"
        class="font-display text-[1.375rem] leading-snug font-semibold sm:text-[1.5rem]"
      >
        {{ step.label }}
      </h2>
      <UiBadge :tone="state.tone" :icon="state.icon">{{ state.label }}</UiBadge>
    </div>

    <ul v-if="step.outcomes.length > 0" class="mt-4 flex flex-wrap gap-2">
      <li
        v-for="outcome in step.outcomes"
        :key="outcome.key"
        class="inline-flex flex-wrap items-center gap-2 rounded-tile bg-[var(--color-surface-sunk)] px-3 py-1.5 text-[0.8125rem]"
      >
        <span>{{ outcome.label }}</span>
        <code
          class="rounded-md border border-[var(--color-hairline)] bg-[var(--color-surface)] px-1.5 py-0.5 font-body text-[0.75rem] text-[var(--color-ink-soft)] tabular-nums"
          :data-condition="outcome.condition"
        >
          {{ conditionText(outcome) }}
        </code>
      </li>
    </ul>

    <p v-if="step.explanation" class="mt-4 font-body text-[1.0625rem] leading-relaxed">
      {{ step.explanation }}
    </p>

    <p
      v-if="step.explanationSource"
      class="mt-3 inline-flex items-center gap-1.5 text-[0.8125rem] text-[var(--color-ink-muted)]"
    >
      <Icon :name="SOURCE[step.explanationSource]?.icon ?? 'info'" class="size-3.5" />
      {{ sourceLabel(step.explanationSource) }}
    </p>

    <p
      class="mt-4 flex items-start gap-2 border-t border-[var(--color-hairline)] pt-4 text-[0.8125rem] text-[var(--color-ink-muted)]"
    >
      <Icon name="info" class="mt-0.5 size-3.5 shrink-0" />
      <span>{{ step.notice }}</span>
    </p>
  </section>
</template>
