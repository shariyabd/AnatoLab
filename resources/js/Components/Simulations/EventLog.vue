<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/i18n'
import type { SimulationActionDto, SimulationLogEntry } from '@/types/simulations'

/**
 * Every action this run has taken, in order, as a timeline.
 *
 * The list a student uses to see how they got here, and — because the log *is*
 * the run rather than a record of it — the list that would have to be identical
 * for a replay to be identical (see the `simulation_sessions` migration).
 *
 * Displays only. `snake_case` keys because this is the stored column verbatim
 * (`@/types/simulations`). The state key is humanised for display; it is the
 * server's own name for the state, not something derived here.
 */
const props = withDefaults(
  defineProps<{
    events: readonly SimulationLogEntry[]
    /** The simulation's actions in the current locale, to name each entry. */
    actions?: readonly SimulationActionDto[]
    /** State key → label in the current locale (SimulationResource `states`). */
    stateLabels?: Readonly<Record<string, string>>
  }>(),
  { actions: () => [], stateLabels: () => ({}) },
)

const { t, n } = useI18n()

const actionLabels = computed(
  () => new Map(props.actions.map((action) => [action.id, action.label] as const)),
)

/**
 * The log stores labels in the language the run was played in; the current
 * locale's label is preferred, looked up by id, and the stored one is the
 * fallback for an action or state the simulation no longer has.
 */
function actionName(entry: SimulationLogEntry): string {
  return (
    (entry.action_id !== null ? actionLabels.value.get(entry.action_id) : undefined) ??
    entry.action_label ??
    entry.action_id ??
    ''
  )
}

function stateName(key: string): string {
  const label = props.stateLabels[key]
  if (label !== undefined) return label

  const words = key.replace(/[_-]+/g, ' ').trim()

  return words.charAt(0).toUpperCase() + words.slice(1)
}
</script>

<template>
  <section aria-labelledby="simulation-log">
    <h2 id="simulation-log" class="text-label uppercase text-[var(--color-ink-soft)]">
      {{ t('simulations.log.heading') }}
    </h2>

    <ol v-if="events.length > 0" class="relative mt-4 space-y-4 pl-8">
      <span
        class="absolute top-1.5 bottom-1.5 left-[0.6875rem] w-px bg-[var(--color-hairline)]"
        aria-hidden="true"
      />
      <li v-for="(entry, index) in events" :key="entry.sequence" class="atelier-rise-in relative">
        <span
          class="absolute top-0.5 -left-8 flex size-[1.375rem] items-center justify-center rounded-full border text-[0.6875rem] font-semibold tabular-nums"
          :class="
            index === events.length - 1
              ? 'border-[var(--color-accent-strong)] bg-[var(--color-accent-strong)] text-[var(--color-on-accent)]'
              : 'border-[var(--color-hairline-strong)] bg-[var(--color-surface)] text-[var(--color-ink-soft)]'
          "
          aria-hidden="true"
        >
          {{ n(entry.sequence) }}
        </span>
        <p class="text-ui font-medium text-[var(--color-ink)]">
          <span class="sr-only">{{
            t('simulations.log.entry_number', { number: entry.sequence })
          }}</span>
          {{ actionName(entry) }}
        </p>
        <p class="mt-0.5 text-[0.8125rem] text-[var(--color-ink-muted)]">
          → {{ stateName(entry.state_key) }}
        </p>
      </li>
    </ol>

    <p
      v-else
      class="mt-3 rounded-tile border border-dashed border-[var(--color-hairline-strong)] px-4 py-5 text-center text-ui text-[var(--color-ink-muted)]"
    >
      {{ t('simulations.log.empty') }}
    </p>
  </section>
</template>
