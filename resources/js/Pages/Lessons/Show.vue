<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, provide, ref, useTemplateRef } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import ViewerStage from '@/Components/Anatomy/ViewerStage.vue'
import LessonCard from '@/Components/Lessons/LessonCard.vue'
import LessonProgressBar from '@/Components/Lessons/LessonProgressBar.vue'
import StepRenderer from '@/Components/Lessons/StepRenderer.vue'
import { DIFFICULTY_KEYS, DIFFICULTY_TONES, STEP_ICONS } from '@/Components/Lessons/stepMeta'
import { UiBadge, UiButton, UiCard, UiModal } from '@/Components/Ui'
import { KNOWLEDGE_CHECK_KEY, useLessonProgress } from '@/composables/useLessonProgress'
import { usePrefersReducedMotion } from '@/composables/usePrefersReducedMotion'
import { useSound } from '@/composables/useSound'
import { useI18n } from '@/i18n'
import type {
  ActivityPayload,
  ExplorationPayload,
  LessonCard as LessonCardDto,
  LessonDto,
  LessonStep,
  StructureDto,
  StructureId,
} from '@/types/lessons'

/**
 * One lesson, one step at a time — PRD §8, handover 06, restyled as an
 * immersive stepper in handover 18 (W2-PAGES-B).
 *
 * **The viewer is mounted once, here, and never torn down.** It is not inside
 * a step and not behind a `v-if` on the step type: remounting it would drop
 * the WebGL context and re-decode the model on every "next"
 * (docs/architecture.md §5.4 rules 6 and 7). Steps ask for a structure by id
 * and the page relays it; a step with structures of its own also brings the
 * first of them into view when it opens.
 *
 * **Progress is recorded server-side from the step index**, never from a
 * percentage the client computed (see `useLessonProgress`). Knowledge checks
 * are graded server-side too; the page only provides the bridge
 * (KNOWLEDGE_CHECK_KEY) the check step posts through.
 *
 * ←/→ move between steps unless focus is in a field or a choice group.
 */
const props = withDefaults(
  defineProps<{
    lesson: LessonDto
    nextLesson?: LessonCardDto | null
    xpReward?: number | null
  }>(),
  { nextLesson: null, xpReward: null },
)

const { t, intlLocale } = useI18n()

const stage = useTemplateRef<InstanceType<typeof ViewerStage>>('stage')
const rail = useTemplateRef<HTMLOListElement>('rail')

/**
 * Keep the current step visible in the phone-width strip. Scrolls the strip
 * only — scrollIntoView would also move the page vertically.
 */
function revealInRail(index: number): void {
  const list = rail.value
  const item = list?.querySelector<HTMLElement>(`[data-step="${index}"]`)
  if (!list || !item || list.scrollWidth <= list.clientWidth) return

  const left = item.offsetLeft - list.offsetLeft
  const right = left + item.offsetWidth
  if (left >= list.scrollLeft && right <= list.scrollLeft + list.clientWidth) return

  list.scrollTo({
    left: Math.max(0, left - 24),
    behavior: prefersReducedMotion.value ? 'auto' : 'smooth',
  })
}

const prefersReducedMotion = usePrefersReducedMotion()
const { play } = useSound()

const {
  progress,
  failed: saveFailed,
  isSaving,
  reachStep,
  complete,
  prime,
  answers,
  checkKnowledge,
} = useLessonProgress(props.lesson.slug)

provide(KNOWLEDGE_CHECK_KEY, { answers, check: checkKnowledge })

const steps = computed(() => props.lesson.steps)

const structures = computed(() => props.lesson.organ.structures)

/**
 * Where to open.
 *
 * A part-finished lesson resumes at the furthest step the student reached. A
 * finished one opens at the beginning: re-reading a completed lesson from its
 * last step is the one place "resume" is the wrong answer.
 */
function initialIndex(): number {
  const existing = props.lesson.progress

  if (existing === null || existing.status === 'completed' || steps.value.length === 0) return 0

  const reached = Math.round((existing.progressPercent / 100) * steps.value.length) - 1

  return Math.min(Math.max(reached, 0), steps.value.length - 1)
}

const currentIndex = ref(initialIndex())
/** The furthest step opened this visit (or before it), for the rail's ticks. */
const furthest = ref(currentIndex.value)
/** Which way the last move went, so the step card slides the right way. */
const direction = ref<'forward' | 'back'>('forward')

const currentStep = computed(() => steps.value[currentIndex.value] ?? null)

const isFirst = computed(() => currentIndex.value === 0)
const isLast = computed(() => currentIndex.value >= steps.value.length - 1)

const isComplete = computed(() => progress.value?.status === 'completed')

const percent = computed(() => {
  if (steps.value.length === 0) return 0

  return ((currentIndex.value + 1) / steps.value.length) * 100
})

const celebrating = ref(false)
const completing = ref(false)

/** The structure the viewer was last asked to look at, named under the canvas. */
const focusedStructure = ref<StructureDto | null>(null)

const transitionName = computed(() =>
  prefersReducedMotion.value ? 'lesson-step-fade' : `lesson-step-${direction.value}`,
)

function stepState(index: number): 'done' | 'current' | 'upcoming' {
  if (index === currentIndex.value) return 'current'
  if (isComplete.value || index < furthest.value) return 'done'
  return 'upcoming'
}

/** Structures a step names, resolved from slugs to the organ's own records. */
function structuresOf(step: LessonStep | null): StructureDto[] {
  if (step === null || (step.type !== 'exploration' && step.type !== 'activity')) return []

  const payload = step.payload as ExplorationPayload | ActivityPayload

  return payload.structures
    .map((slug) => structures.value.find((structure) => structure.slug === slug))
    .filter((structure): structure is StructureDto => structure !== undefined)
}

function goToStep(index: number): void {
  if (index < 0 || index >= steps.value.length || index === currentIndex.value) return

  direction.value = index > currentIndex.value ? 'forward' : 'back'
  currentIndex.value = index
  furthest.value = Math.max(furthest.value, index)
  // Clearing the highlight is not optional: the marker belongs to the step
  // that asked for it, and leaving it lit makes the next step look wrong.
  stage.value?.highlightStructure(null)
  reachStep(index)
  void nextTick(() => revealInRail(index))

  // A step about particular structures opens looking at the first of them.
  const first = structuresOf(steps.value[index] ?? null)[0]
  if (first !== undefined) focusStructure(first.id)
}

function focusStructure(id: StructureId): void {
  focusedStructure.value = structures.value.find((structure) => structure.id === id) ?? null
  stage.value?.selectStructure(id)
  void stage.value?.focusStructure(id)
}

function highlightStructure(id: StructureId | null): void {
  stage.value?.highlightStructure(id)
}

async function finish(): Promise<void> {
  if (completing.value || isComplete.value) return

  completing.value = true
  const done = await complete()
  completing.value = false

  if (done) {
    play('complete')
    celebrating.value = true
  }
}

/**
 * ←/→ between steps. Ignored while typing, inside a choice group (whose own
 * arrow keys move the choice), with a modifier held, or behind the dialog.
 */
function onKeydown(event: KeyboardEvent): void {
  if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return
  if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey || celebrating.value) return

  const target = event.target
  if (
    target instanceof HTMLElement &&
    (target.isContentEditable ||
      target.closest('input, textarea, select, [role="radiogroup"], [role="slider"]') !== null)
  ) {
    return
  }

  event.preventDefault()
  goToStep(currentIndex.value + (event.key === 'ArrowRight' ? 1 : -1))
}

onMounted(() => {
  prime(props.lesson.progress, steps.value.length)
  // Records the resumed position, so opening a lesson and reading nothing
  // still leaves an honest row rather than none at all.
  reachStep(currentIndex.value)
  revealInRail(currentIndex.value)
  window.addEventListener('keydown', onKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
})
</script>

<template>
  <Head :title="t('lessons.show_head_title', { title: lesson.title })" />

  <div class="atelier-fade-in space-y-6 sm:space-y-8">
    <header class="space-y-3">
      <Link
        href="/lessons"
        class="inline-flex items-center gap-1.5 text-[0.8125rem] font-medium text-[var(--color-ink-soft)] transition-colors hover:text-[var(--color-ink)]"
      >
        <Icon name="arrow-left" class="size-4" />
        {{ t('lessons.show.all_lessons') }}
      </Link>

      <SectionLabel :dot-color="lesson.organ.accentColor">{{ lesson.organ.name }}</SectionLabel>

      <h1
        class="max-w-3xl font-display text-[2rem] leading-[1.1] font-semibold tracking-[-0.015em] sm:text-[2.5rem]"
      >
        {{ lesson.title }}
      </h1>

      <p class="max-w-2xl font-body text-subtitle text-[var(--color-ink-soft)]">
        {{ lesson.objective }}
      </p>

      <div class="flex flex-wrap items-center gap-2">
        <UiBadge :tone="DIFFICULTY_TONES[lesson.difficulty]" size="sm">
          {{ t(DIFFICULTY_KEYS[lesson.difficulty]) }}
        </UiBadge>
        <UiBadge icon="clock" size="sm">{{
          t('lessons.meta.minutes', { count: lesson.estimatedMinutes })
        }}</UiBadge>
        <UiBadge icon="list" size="sm">{{
          t('lessons.meta.steps', { count: steps.length })
        }}</UiBadge>
        <UiBadge v-if="isComplete" tone="success" icon="check" size="sm">{{
          t('lessons.meta.completed')
        }}</UiBadge>
      </div>
    </header>

    <div
      class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,22rem)] lg:gap-6 xl:grid-cols-[13.5rem_minmax(0,1fr)_minmax(0,24rem)]"
    >
      <!--
        The step rail: the table of contents, the keyboard path and the
        screen-reader outline in one. A scrolling row below xl, a column at xl.
      -->
      <nav
        :aria-label="t('lessons.show.steps_nav')"
        class="min-w-0 lg:col-start-1 lg:row-start-1 xl:row-span-2 xl:self-start xl:sticky xl:top-24"
      >
        <LessonProgressBar
          :percent="percent"
          :complete="isComplete"
          :label="t('lessons.show.progress_label', { title: lesson.title })"
          class="mb-3"
        />

        <!--
          `relative` is load-bearing: each button's sr-only prefix is absolutely
          positioned, and without a containing block here it escapes the
          scroller and widens the whole page on phones.
        -->
        <ol
          v-if="steps.length > 0"
          ref="rail"
          class="lesson-rail relative -mx-1 flex snap-x scroll-px-1 gap-1.5 overflow-x-auto px-1 pb-1 xl:snap-none xl:flex-col xl:overflow-visible"
        >
          <li
            v-for="step in steps"
            :key="step.index"
            :data-step="step.index"
            class="shrink-0 snap-start xl:shrink"
          >
            <button
              type="button"
              class="group flex w-full cursor-pointer items-center gap-2.5 rounded-full py-1.5 pr-3.5 pl-1.5 text-left transition-colors duration-[var(--duration-quick)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)] xl:rounded-tile"
              :class="
                stepState(step.index) === 'current'
                  ? 'bg-[var(--color-surface)] shadow-card ring-1 ring-[var(--color-hairline)]'
                  : 'hover:bg-[var(--color-surface-sunk)]'
              "
              :aria-current="step.index === currentIndex ? 'step' : undefined"
              @click="goToStep(step.index)"
            >
              <span
                aria-hidden="true"
                class="flex size-7 shrink-0 items-center justify-center rounded-full transition-colors duration-[var(--duration-base)]"
                :class="{
                  'bg-[var(--color-accent-strong)] text-[var(--color-on-accent)]':
                    stepState(step.index) === 'current',
                  'bg-[var(--color-success-soft)] text-[var(--color-success-ink)]':
                    stepState(step.index) === 'done',
                  'border border-[var(--color-hairline-strong)] text-[var(--color-ink-soft)]':
                    stepState(step.index) === 'upcoming',
                }"
              >
                <Icon
                  :name="stepState(step.index) === 'done' ? 'check' : STEP_ICONS[step.type]"
                  class="size-3.5"
                />
              </span>
              <span class="min-w-0">
                <span class="sr-only"
                  >{{ t('lessons.show.step_prefix', { number: step.index + 1 }) }}
                </span>
                <span
                  class="block truncate text-[0.8125rem] font-medium"
                  :class="
                    stepState(step.index) === 'current'
                      ? 'text-[var(--color-ink)]'
                      : 'text-[var(--color-ink-soft)]'
                  "
                >
                  {{ step.label }}
                </span>
                <span
                  class="hidden truncate text-[0.75rem] text-[var(--color-ink-muted)] xl:block"
                  aria-hidden="true"
                >
                  {{ step.title }}
                </span>
              </span>
            </button>
          </li>
        </ol>
      </nav>

      <!--
        Mounted once for the whole lesson, alongside the steps rather than
        inside one. Sticky beside the card on wide screens.
      -->
      <aside
        class="min-w-0 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:self-start lg:sticky lg:top-24 xl:col-start-3"
        :aria-label="t('lessons.show.model_region')"
      >
        <UiCard padding="none" class="overflow-hidden">
          <ViewerStage
            ref="stage"
            :organ="lesson.organ"
            :reduced-motion="prefersReducedMotion"
            class="aspect-[4/3] w-full lg:aspect-square"
          />
          <div class="flex items-center gap-3 border-t border-[var(--color-hairline)] px-4 py-3">
            <span
              aria-hidden="true"
              class="size-2.5 shrink-0 rounded-full"
              :style="{
                backgroundColor: focusedStructure?.markerColor ?? lesson.organ.accentColor,
              }"
            />
            <p class="min-w-0 text-[0.8125rem] text-[var(--color-ink-soft)]" aria-live="polite">
              <template v-if="focusedStructure">
                {{ t('lessons.show.looking_at') }}
                <strong class="font-medium text-[var(--color-ink)]">{{
                  focusedStructure.name
                }}</strong>
              </template>
              <template v-else>
                {{ t('lessons.show.choose_structure', { organ: lesson.organ.name }) }}
              </template>
            </p>
          </div>
        </UiCard>
      </aside>

      <!-- The step itself. -->
      <div class="min-w-0 space-y-4 lg:col-start-1 lg:row-start-2 xl:col-start-2 xl:row-start-1">
        <div class="relative">
          <Transition :name="transitionName" mode="out-in">
            <UiCard
              v-if="currentStep"
              :key="currentStep.index"
              as="section"
              padding="lg"
              aria-labelledby="lesson-step-heading"
            >
              <p class="flex items-center gap-2 atelier-eyebrow">
                <Icon :name="STEP_ICONS[currentStep.type]" class="size-3.5" />
                {{
                  t('lessons.show.step_of', {
                    number: currentStep.index + 1,
                    total: steps.length,
                    label: currentStep.label,
                  })
                }}
              </p>

              <h2
                id="lesson-step-heading"
                class="mt-2 mb-5 font-display text-[1.625rem] leading-tight font-semibold"
              >
                {{ currentStep.title }}
              </h2>

              <StepRenderer
                :step="currentStep"
                :structures="structures"
                @focus="focusStructure"
                @highlight="highlightStructure"
              />
            </UiCard>

            <UiCard v-else padding="lg">
              <p class="text-ui text-[var(--color-ink-soft)]">{{ t('lessons.show.no_steps') }}</p>
            </UiCard>
          </Transition>
        </div>

        <nav class="flex flex-wrap items-center gap-3" :aria-label="t('lessons.show.lesson_nav')">
          <UiButton
            variant="secondary"
            icon="arrow-left"
            :disabled="isFirst"
            @click="goToStep(currentIndex - 1)"
            >{{ t('lessons.show.previous') }}</UiButton
          >

          <UiButton v-if="!isLast" icon-right="arrow-right" @click="goToStep(currentIndex + 1)">{{
            t('lessons.show.next')
          }}</UiButton>

          <UiButton
            v-else
            :icon="isComplete ? 'check' : 'award'"
            :disabled="isComplete"
            :loading="completing"
            @click="finish"
            >{{
              isComplete ? t('lessons.show.completed') : t('lessons.show.mark_complete')
            }}</UiButton
          >

          <p
            class="ml-auto hidden items-center gap-1.5 text-[0.75rem] text-[var(--color-ink-muted)] sm:flex"
          >
            <Icon name="keyboard" class="size-3.5" />
            {{ t('lessons.show.keyboard_hint') }}
          </p>
        </nav>

        <p
          v-if="isComplete"
          class="flex items-center gap-2 text-[0.8125rem] text-[var(--color-success-ink)]"
        >
          <Icon name="check-circle" class="size-4" />
          {{ t('lessons.show.finished') }}
        </p>

        <p
          v-else-if="saveFailed && !isSaving"
          class="rounded-tile bg-[var(--color-warning-soft)] px-4 py-3 text-[0.8125rem] text-[var(--color-warning-ink)]"
        >
          {{ t('lessons.show.save_failed') }}
        </p>
      </div>
    </div>

    <UiModal
      v-model:open="celebrating"
      :title="t('lessons.complete.title')"
      :description="t('lessons.complete.description', { title: lesson.title })"
      size="md"
    >
      <div class="space-y-5 text-center">
        <div
          class="mx-auto flex size-20 items-center justify-center rounded-full bg-[var(--color-accent-soft)] text-[var(--color-accent-strong)] motion-safe:[animation:atelier-pop-in_var(--duration-slow)_var(--ease-atelier)_both]"
        >
          <Icon name="trophy" class="size-10" />
        </div>

        <p v-if="xpReward" class="font-display text-[1.75rem] font-semibold">
          {{ t('lessons.complete.xp', { xp: xpReward }) }}
        </p>

        <p class="font-body text-body text-[var(--color-ink-soft)]">
          {{
            t('lessons.complete.body', {
              count: steps.length,
              organ: lesson.organ.name.toLocaleLowerCase(intlLocale),
            })
          }}
        </p>

        <div v-if="nextLesson" class="space-y-2 text-left">
          <p class="atelier-eyebrow">{{ t('lessons.complete.up_next') }}</p>
          <LessonCard :lesson="nextLesson" compact />
        </div>
      </div>

      <template #footer="{ close }">
        <UiButton variant="ghost" @click="close">{{ t('lessons.complete.review') }}</UiButton>
        <UiButton v-if="nextLesson" :href="`/lessons/${nextLesson.slug}`" icon-right="arrow-right">
          {{ t('lessons.complete.start_next') }}
        </UiButton>
        <UiButton v-else href="/lessons" icon-right="arrow-right">{{
          t('lessons.complete.back_to_lessons')
        }}</UiButton>
      </template>
    </UiModal>
  </div>
</template>

<style scoped>
/* A thin, quiet scrollbar on the phone strip rather than none at all:
   it is the only cue that more steps sit off to the right. */
.lesson-rail {
  scrollbar-width: thin;
  scrollbar-color: var(--color-hairline-strong) transparent;
}

.lesson-step-forward-enter-active,
.lesson-step-forward-leave-active,
.lesson-step-back-enter-active,
.lesson-step-back-leave-active,
.lesson-step-fade-enter-active,
.lesson-step-fade-leave-active {
  transition:
    opacity var(--duration-base) var(--ease-atelier),
    transform var(--duration-base) var(--ease-atelier);
}

.lesson-step-forward-enter-from,
.lesson-step-back-leave-to {
  opacity: 0;
  transform: translateX(16px);
}

.lesson-step-forward-leave-to,
.lesson-step-back-enter-from {
  opacity: 0;
  transform: translateX(-16px);
}

.lesson-step-fade-enter-from,
.lesson-step-fade-leave-to {
  opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
  .lesson-step-forward-enter-active,
  .lesson-step-forward-leave-active,
  .lesson-step-back-enter-active,
  .lesson-step-back-leave-active {
    transition: opacity var(--duration-quick) linear;
  }

  .lesson-step-forward-enter-from,
  .lesson-step-forward-leave-to,
  .lesson-step-back-enter-from,
  .lesson-step-back-leave-to {
    transform: none;
  }
}
</style>
