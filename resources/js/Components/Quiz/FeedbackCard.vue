<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { AttemptVerdict, StructureDto } from '@/types/quiz'

/**
 * What the server said, placed where it does not cover what it is talking about.
 *
 * Reproduces the audited feedback behaviour (docs/project-context.md §2.4):
 * the card sits on the **opposite half of the screen** from the structure being
 * revealed, so it never lands on the dot it is pointing at. How long it stays
 * is the student's decision: it stays until they continue (handover 18). The
 * explanation and the Continue button live in the side panel (VerdictPanel);
 * this is the short on-canvas echo of the verdict.
 *
 * The side is derived from the revealed structure's `anchorPosition.x`. Every
 * model is normalised into the same origin-centred cube and the quiz camera
 * faces it head-on (docs/architecture.md §5.4 rule 1), so the sign of x is the
 * screen half. That is an approximation while the model is rotated, and a
 * deliberate one: the exact answer is a projection, and `ViewerStage` — which
 * Handover 05 owns — does not expose one. If it ever does, this becomes exact
 * with no change to the rest of the lane.
 *
 * It carries correctness on purpose, and this is the one place that is allowed
 * to: the attempt has already been graded and written server-side, and the
 * reveal is docs/architecture.md §9's specified response.
 */
const props = defineProps<{
  verdict: AttemptVerdict
  /** The structure the answer turned out to be, when the question was spatial. */
  correctStructure: StructureDto | null
}>()

const { t } = useI18n()

/**
 * Left when the structure is on the right, and vice versa. Centre-left by
 * default: an MCQ has no structure to avoid.
 */
const side = computed<'left' | 'right'>(() => {
  const x = props.correctStructure?.anchorPosition[0]
  if (x === undefined) return 'left'
  return x >= 0 ? 'left' : 'right'
})
</script>

<template>
  <!--
    aria-hidden: VerdictPanel beside the viewer announces the same verdict as
    a status, with the explanation. Announcing both would read it twice.
  -->
  <div
    aria-hidden="true"
    class="pointer-events-none absolute bottom-4 z-20 max-w-[min(20rem,calc(100%-2rem))]"
    :class="side === 'left' ? 'left-4' : 'right-4'"
  >
    <div
      class="flex items-center gap-2.5 rounded-full border bg-[var(--color-surface)] py-2 pr-4 pl-2 shadow-[var(--shadow-lift)] motion-safe:[animation:atelier-pop-in_var(--duration-base)_var(--ease-atelier)_both]"
      :class="
        verdict.isCorrect
          ? 'border-[var(--color-success-ink)]/40'
          : 'border-[var(--color-danger-ink)]/40'
      "
    >
      <span
        class="flex size-7 shrink-0 items-center justify-center rounded-full"
        :class="
          verdict.isCorrect
            ? 'bg-[var(--color-success-soft)] text-[var(--color-success-ink)]'
            : 'bg-[var(--color-danger-soft)] text-[var(--color-danger-ink)]'
        "
      >
        <Icon :name="verdict.isCorrect ? 'check' : 'x'" class="size-4" />
      </span>
      <p class="text-ui text-[var(--color-ink)]">
        <strong class="font-semibold">{{
          verdict.isCorrect ? t('quiz.verdict.correct') : t('quiz.verdict.not_quite')
        }}</strong>
        <template v-if="!verdict.isCorrect && correctStructure">
          {{ t('quiz.verdict.it_is', { name: correctStructure.name }) }}</template
        >
      </p>
    </div>
  </div>
</template>
