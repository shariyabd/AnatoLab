<script setup lang="ts">
import { computed, useTemplateRef, watch } from 'vue'
import { Head } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { UiButton } from '@/Components/Ui'
import ViewerStage from '@/Components/Anatomy/ViewerStage.vue'
import ActionList from '@/Components/Simulations/ActionList.vue'
import EventLog from '@/Components/Simulations/EventLog.vue'
import OutcomePanel from '@/Components/Simulations/OutcomePanel.vue'
import StateReadout from '@/Components/Simulations/StateReadout.vue'
import { usePrefersReducedMotion } from '@/composables/usePrefersReducedMotion'
import { useSimulation } from '@/composables/useSimulation'
import { useSound } from '@/composables/useSound'
import { useI18n } from '@/i18n'
import type { SimulationDto, SimulationLogEntry, SimulationStep } from '@/types/simulations'

/**
 * One run of a simulation — PRD §14, handover 12.
 *
 * The page follows the mounting pattern `ViewerStage` documents: one viewer,
 * constructed once, never remounted, driven through the exposed commands, with
 * lane chrome in the `overlay` slot. Two things are specific to this lane.
 *
 * **The viewer is told, never asked.** `applySimulationState` is called from a
 * watch on `step`, with the `visualDirectives` object the server sent, passed
 * through unchanged. This page computes no directive, maps no key, and knows
 * what none of them mean — the vocabulary is closed and the viewer is the only
 * thing that interprets it (docs/architecture.md §12).
 *
 * **The state is the server's.** Nothing here adds a delta or evaluates a
 * threshold; `useSimulation` has never seen the effects table. So a reload
 * shows the same run, and replaying the same actions shows the same numbers,
 * because there is only one place they are ever produced.
 *
 * The page is usable with no WebGL at all. The readouts, the outcomes, the
 * explanation and the action list are DOM, and the whole simulation is
 * runnable from them alone (docs/architecture.md §5.4 rule 5).
 */
const props = defineProps<{
  simulation: SimulationDto
  step: SimulationStep
  events: SimulationLogEntry[]
}>()

const { t, intlLocale } = useI18n()

const stage = useTemplateRef<InstanceType<typeof ViewerStage>>('stage')
const stageFrame = useTemplateRef<HTMLElement>('stageFrame')
const prefersReducedMotion = usePrefersReducedMotion()

const run = useSimulation(props.simulation, props.step, props.events)

const organ = computed(() => props.simulation.organ)

/**
 * The only place the 3D view is driven, and it maps nothing.
 *
 * The directive object goes to the viewer exactly as the server built it. This
 * page does not know what `pulseRate` or `crossSection` mean, and must not:
 * the vocabulary is closed and the viewer is the only thing that interprets it
 * (docs/architecture.md §12, `resources/js/anatomy/simulation.ts`).
 */
function applyToViewer(step: SimulationStep): void {
  stage.value?.applySimulationState({
    state: step.variables,
    visualDirectives: step.visualDirectives,
    explanation: step.explanation,
  })
}

watch(run.step, applyToViewer)

/**
 * Below lg the controls sit under the model and the outcome, so an action
 * tapped there changes things the student cannot see. Bring the model back
 * into view when it has scrolled away — never on a wide layout, where both
 * columns are on screen together.
 */
watch(run.step, (step, previous) => {
  if (previous === undefined || step === previous) return
  if (typeof window.matchMedia !== 'function') return
  if (window.matchMedia('(min-width: 1024px)').matches) return

  const frame = stageFrame.value
  if (!frame || frame.getBoundingClientRect().top >= 0) return

  frame.scrollIntoView({
    block: 'start',
    behavior: prefersReducedMotion.value ? 'auto' : 'smooth',
  })
})

/**
 * One cue per outcome, chosen from what the server said happened: an end
 * state is the "wrong" cue, a return to normal is "correct", any other change
 * a soft tick. Respects the global mute (lib/sound).
 */
const sound = useSound()

watch(run.step, (step, previous) => {
  if (previous === undefined || step === previous) return

  if (step.sequence === 0) {
    sound.play('whoosh')
  } else if (step.isTerminal) {
    sound.play('wrong')
  } else if (step.outcomes.length === 0) {
    sound.play('correct')
  } else {
    sound.play('tick')
  }
})

/**
 * A resumed run is applied when the model arrives, not at mount.
 *
 * A student who left the page mid-run must come back to the model they left,
 * rather than to an untouched one. It cannot be an `immediate` watch: the
 * viewer needs its GLB attached before a `focus` or a `highlight` has a marker
 * to address, and a directive issued into an empty scene is a directive
 * silently dropped — the exact failure the closed vocabulary exists to prevent
 * (docs/architecture.md §5.3).
 */
function onOrganLoaded(): void {
  applyToViewer(run.step.value)
}
</script>

<template>
  <Head :title="t('simulations.show_head_title', { title: simulation.title })" />

  <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_23rem] lg:gap-8">
    <div class="min-w-0 space-y-5">
      <header class="atelier-rise-in">
        <SectionLabel :dot-color="simulation.organ.accentColor">
          {{ t('simulations.show.eyebrow', { organ: simulation.organ.name }) }}
        </SectionLabel>
        <h1
          class="mt-2 font-display text-[1.875rem] leading-[1.1] font-semibold tracking-[-0.015em] sm:text-[2.375rem]"
        >
          {{ simulation.title }}
        </h1>
        <p class="mt-3 max-w-2xl font-body text-[1.0625rem] text-[var(--color-ink-soft)]">
          {{ simulation.premise }}
        </p>
      </header>

      <div
        ref="stageFrame"
        class="scroll-mt-20 overflow-hidden rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface-sunk)] shadow-card"
      >
        <ViewerStage
          ref="stage"
          :organ="organ"
          mode="explore"
          :reduced-motion="prefersReducedMotion"
          class="aspect-[4/3] w-full"
          @loaded="onOrganLoaded"
        />
      </div>

      <OutcomePanel :step="run.step.value" :readouts="simulation.readouts" />
    </div>

    <aside class="space-y-7" :aria-label="t('simulations.show.controls')">
      <ActionList
        :actions="simulation.actions"
        :disabled="run.isBusy.value"
        :accent-color="simulation.organ.accentColor"
        :active-id="run.step.value.actionId"
        @apply="run.apply"
      />

      <p
        v-if="run.error.value"
        role="alert"
        class="flex items-start gap-2 rounded-tile bg-[var(--color-danger-soft)] px-4 py-3 text-ui text-[var(--color-danger-ink)]"
      >
        <Icon name="alert" class="mt-0.5 size-4 shrink-0" />
        <span>{{ run.error.value }}</span>
      </p>

      <StateReadout
        :readouts="simulation.readouts"
        :step="run.step.value"
        :accent-color="simulation.organ.accentColor"
      />

      <EventLog
        :events="run.events.value"
        :actions="simulation.actions"
        :state-labels="simulation.states ?? {}"
      />

      <div class="flex flex-wrap gap-2">
        <UiButton
          variant="secondary"
          size="sm"
          icon="reset"
          :disabled="run.isBusy.value || run.step.value.sequence === 0"
          @click="run.reset"
        >
          {{ t('simulations.show.start_again') }}
        </UiButton>

        <UiButton
          :href="`/explore/${simulation.organ.slug}`"
          variant="ghost"
          size="sm"
          icon-right="arrow-right"
        >
          {{
            t('simulations.show.explore_organ', {
              organ: simulation.organ.name.toLocaleLowerCase(intlLocale),
            })
          }}
        </UiButton>
      </div>
    </aside>
  </div>
</template>
