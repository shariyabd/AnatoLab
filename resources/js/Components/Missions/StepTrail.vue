<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { MissionOutcome, MissionPick, StructureDto } from '@/types/missions'

/**
 * The pathway, step by step — the thing acceptance criterion 2 is about.
 *
 * It has two lives. **During the run** it shows what was picked and nothing
 * else: no ticks, no colour, because the run has not been graded and the page
 * has no way of grading it. **After the run** it shows each step's outcome and
 * lets the student walk back through the pathway a step at a time, which is
 * what the per-step feedback exists for (docs/architecture.md §9).
 *
 * Selecting a step is what drives the viewer during review — the page turns it
 * into `focusStructure` on what was picked, and on the revealed target when
 * there is one. The outcome wording comes from the server (`outcomeLabel`), so
 * a new outcome added to `App\Enums\MissionStepOutcome` needs no change here.
 */
const props = defineProps<{
  prompts: readonly string[]
  picks: readonly (MissionPick | null)[]
  structures: readonly StructureDto[]
  outcome: MissionOutcome | null
  activeIndex: number | null
}>()

const emit = defineEmits<{ (event: 'select', index: number): void }>()

const { t, n } = useI18n()

const byId = computed(() => new Map(props.structures.map((structure) => [structure.id, structure])))

function pickedName(index: number): string | null {
  const id = props.picks[index]?.structureId ?? null
  if (id === null) return null
  return byId.value.get(id)?.name ?? null
}

function revealedName(index: number): string | null {
  const id = props.outcome?.perStep[index]?.revealedStructureId ?? null
  if (id === null) return null
  return byId.value.get(id)?.name ?? null
}

type NodeState = 'current' | 'picked' | 'empty' | 'right' | 'hinted' | 'wrong'

function stateOf(index: number): NodeState {
  const step = props.outcome?.perStep[index]

  if (step !== undefined) {
    if (step.outcome === 'wrong') return 'wrong'
    return step.outcome === 'correct_after_hint' ? 'hinted' : 'right'
  }

  if (props.outcome === null && props.activeIndex === index) return 'current'
  return props.picks[index] != null ? 'picked' : 'empty'
}

const NODE_CLASSES: Record<NodeState, string> = {
  current:
    'bg-[var(--color-accent-strong)] text-[var(--color-on-accent)] ring-4 ring-[var(--color-accent-soft)]',
  picked: 'bg-[var(--color-ink)] text-[var(--color-surface)]',
  empty:
    'border border-[var(--color-hairline-strong)] bg-[var(--color-surface)] text-[var(--color-ink-soft)]',
  right: 'bg-[var(--color-success-ink)] text-[var(--color-on-accent)]',
  hinted: 'bg-[var(--color-warning-ink)] text-[var(--color-on-accent)]',
  wrong: 'bg-[var(--color-danger-ink)] text-[var(--color-on-accent)]',
}

const NODE_ICONS: Partial<Record<NodeState, string>> = {
  right: 'check',
  hinted: 'check',
  wrong: 'x',
}
</script>

<template>
  <ol class="relative" :aria-label="t('missions.trail.label')">
    <li v-for="(prompt, stepIndex) in prompts" :key="stepIndex" class="relative pb-2 last:pb-0">
      <span
        v-if="stepIndex < prompts.length - 1"
        aria-hidden="true"
        class="absolute top-9 bottom-0 left-[1.1875rem] w-px bg-[var(--color-hairline-strong)]/50"
      />
      <component
        :is="outcome === null ? 'div' : 'button'"
        :type="outcome === null ? undefined : 'button'"
        class="relative flex w-full gap-3 rounded-tile px-2 py-2 text-left transition-colors duration-[var(--duration-quick)]"
        :class="[
          activeIndex === stepIndex
            ? 'bg-[var(--color-surface)] shadow-card ring-1 ring-[var(--color-hairline)]'
            : '',
          outcome === null
            ? ''
            : 'cursor-pointer hover:bg-[var(--color-surface-sunk)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)]',
        ]"
        :aria-current="activeIndex === stepIndex ? 'step' : undefined"
        @click="outcome === null ? undefined : emit('select', stepIndex)"
      >
        <span
          aria-hidden="true"
          class="flex size-7 shrink-0 items-center justify-center rounded-full text-label tabular-nums transition-colors duration-[var(--duration-base)]"
          :class="NODE_CLASSES[stateOf(stepIndex)]"
        >
          <Icon
            v-if="NODE_ICONS[stateOf(stepIndex)]"
            :name="NODE_ICONS[stateOf(stepIndex)] ?? ''"
            class="size-3.5"
          />
          <template v-else>{{ n(stepIndex + 1) }}</template>
        </span>

        <span class="min-w-0 flex-1">
          <span class="block text-[0.75rem] text-[var(--color-ink-muted)]">
            {{ t('missions.trail.step', { number: stepIndex + 1 }) }}
            <template v-if="outcome?.perStep[stepIndex]">
              {{
                t('missions.trail.outcome', {
                  outcome: outcome.perStep[stepIndex]?.outcomeLabel ?? '',
                  points: t('missions.meta.points_short', {
                    count: outcome.perStep[stepIndex]?.points ?? 0,
                  }),
                })
              }}
            </template>
          </span>

          <span class="mt-0.5 block text-ui leading-snug text-[var(--color-ink)]">{{
            prompt
          }}</span>

          <span class="mt-1 block text-[0.8125rem] text-[var(--color-ink-soft)]">
            <template v-if="pickedName(stepIndex)">
              {{ t('missions.trail.chose', { name: pickedName(stepIndex) }) }}
            </template>
            <template v-else-if="picks[stepIndex] !== null">
              {{ t('missions.trail.skipped') }}
            </template>
            <template v-else>{{ t('missions.trail.unanswered') }}</template>
          </span>

          <!--
            Named in text, not only ringed on the model: the ring is invisible to
            a screen reader and to anyone whose model never loaded
            (docs/architecture.md §5.4 rule 5).
          -->
          <span
            v-if="revealedName(stepIndex)"
            class="mt-1 block text-[0.8125rem] font-medium text-[var(--color-success-ink)]"
          >
            {{ t('missions.trail.revealed', { name: revealedName(stepIndex) }) }}
          </span>

          <span
            v-if="outcome?.perStep[stepIndex]?.explanation"
            class="mt-1 block font-body text-[0.875rem] leading-relaxed text-[var(--color-ink-soft)]"
          >
            {{ outcome.perStep[stepIndex]?.explanation }}
          </span>
        </span>
      </component>
    </li>
  </ol>
</template>
