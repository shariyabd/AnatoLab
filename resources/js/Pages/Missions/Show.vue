<script setup lang="ts">
import { computed, useTemplateRef, watch } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import ViewerStage from '@/Components/Anatomy/ViewerStage.vue'
import MissionSummary from '@/Components/Missions/MissionSummary.vue'
import StepPanel from '@/Components/Missions/StepPanel.vue'
import StepTrail from '@/Components/Missions/StepTrail.vue'
import { UiBadge, UiButton, UiCard } from '@/Components/Ui'
import { useMission } from '@/composables/useMission'
import { usePrefersReducedMotion } from '@/composables/usePrefersReducedMotion'
import { useSound } from '@/composables/useSound'
import { useI18n } from '@/i18n'
import type { MissionDto, StructureDto, StructureId } from '@/types/missions'

/**
 * One run at a mission — PRD §13 and handover 09.
 *
 * The page follows the mounting pattern `ViewerStage` documents: one viewer,
 * constructed once, never remounted, driven through the exposed commands, with
 * lane chrome in the `overlay` slot. It adds no viewer method — `setMode`,
 * `focusStructure` and `flashStructure` are all in handover 04's merged
 * interface (docs/architecture.md §5.2).
 *
 * Three things are specific to this lane.
 *
 * **The viewer is told nothing during the run.** No flash, no colour, no
 * highlight on a pick — the run has not been graded, and this page could not
 * grade it: `MissionDto` carries no target
 * (docs/handovers/09-missions.md, "the rule that matters"). `mode="mission"`
 * makes a click report `structure:picked` without changing selection, so a
 * pick leaves no sticky highlight to read backwards, and the callout is off
 * because a callout naming the structure under the cursor would answer every
 * step.
 *
 * **Feedback arrives in one piece, afterwards.** When the server returns the
 * outcomes, the page walks the student back through the pathway: choosing a
 * step in the trail flies the camera to what they picked and flashes it in its
 * true colour, and on the step that broke it also rings the right structure
 * green. Red on what was clicked, green on what was right — the audited
 * behaviour, and the reason it exists: a student told only that they were wrong
 * has learned nothing (docs/project-context.md §2.4).
 *
 * **The run is playable with no WebGL at all.** The prompt, the hint, the trail
 * and the keyboard structure list are DOM, and every step is answerable from
 * that list alone (docs/architecture.md §5.4 rule 5).
 */
const props = defineProps<{
  mission: MissionDto
}>()

const { t, intlLocale } = useI18n()

const stage = useTemplateRef<InstanceType<typeof ViewerStage>>('stage')
const prefersReducedMotion = usePrefersReducedMotion()

const run = useMission(props.mission)
const { play } = useSound()

const organ = computed(() => props.mission.organ)
const structures = computed<readonly StructureDto[]>(() => props.mission.organ.structures)
const prompts = computed<readonly string[]>(() => props.mission.steps.map((step) => step.prompt))

const running = computed(() => run.phase.value === 'running')

/**
 * The one place the viewer is told anything about correctness, and it happens
 * strictly downstream of a server verdict.
 *
 * Driven by which step is being reviewed rather than fired once on arrival, so
 * walking back and forth through the trail replays the choreography for each
 * step instead of only ever showing the first.
 */
watch(run.reviewed, (step) => {
  if (step === null) return

  const correct = step.outcome !== 'wrong'

  if (step.selectedStructureId !== null) {
    stage.value?.focusStructure(step.selectedStructureId)
    stage.value?.flashStructure(step.selectedStructureId, correct)
  }

  // On the step that broke, also ring the right one green — including when the
  // student answered from the keyboard list, or skipped it entirely and never
  // picked a marker at all.
  if (step.revealedStructureId !== null && step.revealedStructureId !== step.selectedStructureId) {
    stage.value?.focusStructure(step.revealedStructureId)
    stage.value?.flashStructure(step.revealedStructureId, true)
  }
})

/**
 * The run's result arrives in one piece; so does its sound. A neutral 'select' on
 * every pick says "recorded" without saying right or wrong — the walk must not
 * be steerable by ear either.
 */
watch(run.outcome, (outcome) => {
  if (outcome === null) return
  play(outcome.completed ? 'complete' : outcome.correctCount > 0 ? 'tick' : 'wrong')
})

function onPicked(structure: StructureDto): void {
  if (!running.value) return
  play('select')
  run.commit(structure.id)
}

function onPickStructure(structureId: StructureId): void {
  if (!running.value) return
  play('select')
  run.commit(structureId)
}

function runAgain(): void {
  run.restart()
  stage.value?.resetView()
}
</script>

<template>
  <Head :title="t('missions.show_head_title', { title: mission.title })" />

  <div class="atelier-fade-in space-y-6">
    <header class="space-y-2">
      <Link
        href="/missions"
        class="inline-flex items-center gap-1.5 text-[0.8125rem] font-medium text-[var(--color-ink-soft)] transition-colors hover:text-[var(--color-ink)]"
      >
        <Icon name="arrow-left" class="size-4" />
        {{ t('missions.show.all_missions') }}
      </Link>
      <SectionLabel :dot-color="mission.organ.accentColor">{{ mission.organ.name }}</SectionLabel>
      <h1
        class="font-display text-[2rem] leading-[1.1] font-semibold tracking-[-0.015em] sm:text-[2.5rem]"
      >
        {{ mission.title }}
      </h1>
      <p
        v-if="mission.description"
        class="max-w-2xl font-body text-subtitle text-[var(--color-ink-soft)]"
      >
        {{ mission.description }}
      </p>
      <div class="flex flex-wrap gap-2">
        <UiBadge tone="accent" size="sm" :icon="mission.ordered ? 'route' : 'target'">
          {{ mission.typeLabel }}
        </UiBadge>
        <UiBadge size="sm">{{ t('missions.meta.steps', { count: mission.stepCount }) }}</UiBadge>
        <UiBadge size="sm" icon="star">{{
          t('missions.meta.points', { count: mission.maxScore })
        }}</UiBadge>
        <UiBadge size="sm">{{ t('missions.meta.level', { level: mission.difficulty }) }}</UiBadge>
      </div>
    </header>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,24rem)] lg:gap-6">
      <UiCard padding="none" class="self-start overflow-hidden lg:sticky lg:top-24">
        <ViewerStage
          ref="stage"
          :organ="organ"
          mode="mission"
          :show-callout="false"
          :reduced-motion="prefersReducedMotion"
          class="aspect-[4/3] w-full"
          @picked="onPicked"
        />
      </UiCard>

      <div class="min-w-0 space-y-4">
        <StepPanel
          v-if="run.current.value"
          :step="run.current.value"
          :index="run.index.value"
          :total="run.total.value"
          :structures="structures"
          :ordered="mission.ordered"
          :disabled="!running"
          :hint-shown="run.hintShown.value"
          :can-go-back="run.index.value > 0"
          :points-correct="mission.scoring.correct"
          :points-after-hint="mission.scoring.afterHint"
          @pick="onPickStructure"
          @skip="run.skip"
          @back="run.back"
          @show-hint="run.showHint"
        />

        <p
          v-else-if="run.phase.value === 'submitting'"
          role="status"
          class="flex items-center gap-2 text-ui text-[var(--color-ink-soft)]"
        >
          <Icon name="loader" class="size-4 animate-spin motion-reduce:animate-none" />
          {{ t('missions.show.checking') }}
        </p>

        <MissionSummary
          v-if="run.outcome.value"
          :outcome="run.outcome.value"
          :max-score="mission.maxScore"
        />

        <div v-if="run.outcome.value" class="flex flex-wrap gap-2">
          <UiButton icon="refresh" @click="runAgain">{{ t('missions.show.run_again') }}</UiButton>
          <UiButton variant="secondary" icon="compass" :href="`/explore/${mission.organ.slug}`">
            {{
              t('missions.show.explore_organ', {
                organ: mission.organ.name.toLocaleLowerCase(intlLocale),
              })
            }}
          </UiButton>
        </div>

        <p
          v-if="run.error.value"
          role="alert"
          class="rounded-tile bg-[var(--color-danger-soft)] px-4 py-3 text-[0.8125rem] text-[var(--color-danger-ink)]"
        >
          {{ run.error.value }}
        </p>

        <section aria-labelledby="mission-trail" class="space-y-2">
          <h2 id="mission-trail" class="atelier-eyebrow">
            {{ t('missions.show.pathway_heading') }}
          </h2>
          <StepTrail
            :prompts="prompts"
            :picks="run.picks.value"
            :structures="structures"
            :outcome="run.outcome.value"
            :active-index="run.phase.value === 'running' ? run.index.value : run.reviewIndex.value"
            @select="run.review"
          />
        </section>
      </div>
    </div>
  </div>
</template>
