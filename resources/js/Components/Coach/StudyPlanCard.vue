<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiButton, UiCard, UiEmptyState, UiSkeleton } from '@/Components/Ui'
import { useStudyPlan } from '@/composables/useStudyPlan'
import { useTutorI18n } from '@/composables/useTutorI18n'
import type { StudyPlanStepKind } from '@/types/tutor'

/**
 * The Study Coach's plan — handover 18 (C3).
 *
 * Self-loading with no required props, so any page (the tutor workspace, the
 * dashboard) can drop it in. All HTTP is in useStudyPlan (invariant 8); this
 * component only displays the plan and its loading, empty and error states.
 *
 * Strings are `coach.*` catalog keys (handover 19); the plan itself arrives in
 * the page's language from the server, and is fetched again when it changes.
 */
const props = withDefaults(
  defineProps<{
    heading?: string
    /** Heading level, for placement inside another section. */
    headingTag?: 'h2' | 'h3'
    /** Cap the number of steps shown. */
    maxSteps?: number
  }>(),
  { heading: undefined, headingTag: 'h2', maxSteps: 6 },
)

const { t, locale } = useTutorI18n()
const { plan, isLoading, error, load, cancel } = useStudyPlan()

onMounted(() => void load())
// A language switch keeps the page mounted; the plan is written server-side
// in the request's language, so it is asked for again.
watch(locale, () => void load())

const headingText = computed(() => props.heading ?? t('coach.heading'))
onBeforeUnmount(cancel)

const subHeadingTag = computed(() => (props.headingTag === 'h2' ? 'h3' : 'h4'))
const steps = computed(() => plan.value?.steps.slice(0, props.maxSteps) ?? [])
const focusAreas = computed(() => plan.value?.focusAreas ?? [])
const isEmpty = computed(
  () => plan.value !== null && focusAreas.value.length === 0 && steps.value.length === 0,
)

const KIND_ICONS: Record<string, string> = {
  lesson: 'book-open',
  quiz: 'help',
  practice: 'target',
  exam: 'graduation-cap',
  review: 'cards',
  flashcards: 'cards',
  explore: 'compass',
  atlas: 'body',
  mission: 'route',
  simulation: 'activity',
  tutor: 'message',
}

function iconFor(kind: StudyPlanStepKind): string {
  return KIND_ICONS[kind] ?? 'arrow-right'
}

function clampPercent(value: number): number {
  return Math.max(0, Math.min(100, Math.round(Number.isFinite(value) ? value : 0)))
}

function barColour(percent: number): string {
  if (percent < 40) return 'bg-[var(--color-warning-ink)]'
  if (percent < 70) return 'bg-[var(--color-accent-strong)]'
  return 'bg-[var(--color-success-ink)]'
}

defineExpose({ refresh: load })
</script>

<template>
  <UiCard as="section" padding="none" :aria-label="t('coach.aria')" data-study-plan>
    <div class="flex items-start gap-3 px-5 pt-5">
      <div class="min-w-0 flex-1">
        <p class="atelier-eyebrow flex items-center gap-1.5 text-[var(--color-ink-muted)]">
          <Icon name="compass" class="size-3.5" />
          {{ t('coach.eyebrow') }}
        </p>
        <component
          :is="headingTag"
          class="mt-1 font-display text-[1.25rem] leading-tight font-semibold tracking-[-0.01em]"
        >
          {{ headingText }}
        </component>
      </div>
      <UiButton
        variant="ghost"
        size="sm"
        icon="refresh"
        :aria-label="t('coach.refresh_aria')"
        :title="t('coach.refresh')"
        :loading="isLoading && plan !== null"
        :disabled="isLoading"
        data-refresh
        @click="load"
      />
    </div>

    <div class="px-5 pt-3 pb-5">
      <!-- Loading, first time only: a refresh keeps the old plan on screen. -->
      <div
        v-if="plan === null && (isLoading || error === null)"
        class="space-y-4"
        data-state="loading"
        aria-busy="true"
      >
        <UiSkeleton :lines="2" />
        <div class="space-y-2.5">
          <UiSkeleton height="0.75rem" width="55%" />
          <UiSkeleton height="0.5rem" rounded="full" />
          <UiSkeleton height="0.75rem" width="45%" />
          <UiSkeleton height="0.5rem" rounded="full" />
        </div>
        <UiSkeleton height="3rem" rounded="md" />
        <UiSkeleton height="3rem" rounded="md" />
        <span class="sr-only">{{ t('coach.loading') }}</span>
      </div>

      <UiEmptyState
        v-else-if="error && plan === null"
        compact
        icon="alert"
        :title="t('coach.error_title')"
        :description="error"
        data-state="error"
      >
        <template #actions>
          <UiButton variant="secondary" size="sm" icon="refresh" @click="load">{{
            t('coach.try_again')
          }}</UiButton>
        </template>
      </UiEmptyState>

      <UiEmptyState
        v-else-if="isEmpty"
        compact
        icon="sparkles"
        :title="t('coach.empty_title')"
        :description="t('coach.empty_description')"
        data-state="empty"
      >
        <template #actions>
          <UiButton size="sm" href="/quizzes" icon="target">{{ t('coach.take_quiz') }}</UiButton>
        </template>
      </UiEmptyState>

      <div v-else-if="plan" class="space-y-5" data-state="ready">
        <p
          v-if="error"
          class="rounded-tile bg-[var(--color-danger-soft)] px-3 py-2 text-[0.8125rem] text-[var(--color-danger-ink)]"
          role="alert"
        >
          {{ error }}
        </p>

        <p
          v-if="plan.summary"
          class="font-body text-[0.9375rem] leading-relaxed text-[var(--color-ink-soft)]"
        >
          {{ plan.summary }}
        </p>

        <div v-if="focusAreas.length > 0">
          <component :is="subHeadingTag" class="atelier-eyebrow text-[var(--color-ink-muted)]">
            {{ t('coach.focus_areas') }}
          </component>
          <ul class="mt-2.5 space-y-3">
            <li
              v-for="area in focusAreas"
              :key="`${area.organSlug}-${area.structureId ?? 'organ'}-${area.name}`"
              data-focus-area
            >
              <div class="flex items-baseline justify-between gap-3 text-ui">
                <span class="min-w-0 truncate font-medium text-[var(--color-ink)]">
                  {{ area.name }}
                </span>
                <span class="shrink-0 text-[0.75rem] text-[var(--color-ink-muted)] tabular-nums">
                  {{ t('coach.mastery', { percent: clampPercent(area.masteryPercent) }) }}
                </span>
              </div>
              <div
                class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-[var(--color-surface-sunk)]"
                role="progressbar"
                :aria-label="t('coach.mastery_aria', { name: area.name })"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-valuenow="clampPercent(area.masteryPercent)"
              >
                <div
                  class="h-full rounded-full transition-[width] duration-[var(--duration-slow)] ease-[var(--ease-atelier)] motion-reduce:transition-none"
                  :class="barColour(clampPercent(area.masteryPercent))"
                  :style="{ width: `${clampPercent(area.masteryPercent)}%` }"
                />
              </div>
              <p v-if="area.reason" class="mt-1 text-[0.75rem] text-[var(--color-ink-muted)]">
                {{ area.reason }}
              </p>
            </li>
          </ul>
        </div>

        <div v-if="steps.length > 0">
          <component :is="subHeadingTag" class="atelier-eyebrow text-[var(--color-ink-muted)]">
            {{ t('coach.next_steps') }}
          </component>
          <ol class="mt-2.5 space-y-2">
            <li v-for="(step, index) in steps" :key="`${index}-${step.title}`" data-step>
              <component
                :is="step.href ? Link : 'div'"
                :href="step.href ?? undefined"
                class="group flex items-start gap-3 rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface)] px-3 py-2.5 transition-[border-color,box-shadow] duration-[var(--duration-quick)]"
                :class="
                  step.href
                    ? 'hover:border-[var(--color-hairline-strong)] hover:shadow-[var(--shadow-lift)]'
                    : ''
                "
              >
                <span
                  class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]"
                  aria-hidden="true"
                >
                  <Icon :name="iconFor(step.kind)" class="size-4" />
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block text-ui font-medium text-[var(--color-ink)]">
                    {{ step.title }}
                  </span>
                  <span
                    v-if="step.detail"
                    class="mt-0.5 block text-[0.8125rem] text-[var(--color-ink-soft)]"
                  >
                    {{ step.detail }}
                  </span>
                </span>
                <Icon
                  v-if="step.href"
                  name="arrow-right"
                  class="mt-2 size-4 shrink-0 text-[var(--color-ink-muted)] transition-transform duration-[var(--duration-quick)] group-hover:translate-x-0.5 group-hover:text-[var(--color-accent-strong)] motion-reduce:transition-none"
                />
              </component>
            </li>
          </ol>
        </div>
      </div>
    </div>
  </UiCard>
</template>
