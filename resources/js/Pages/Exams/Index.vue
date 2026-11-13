<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import HistoryTable from '@/Components/Exam/HistoryTable.vue'
import {
  UiBadge,
  UiButton,
  UiCard,
  UiEmptyState,
  UiPageHeader,
  UiSegmented,
  UiStat,
  UiSwitch,
  type UiOption,
} from '@/Components/Ui'
import {
  QUESTION_COUNTS,
  builderInitialFromUrl,
  useExamBuilder,
  type BuilderDifficulty,
  type BuilderScope,
} from '@/composables/useExamBuilder'
import { examErrorText } from '@/composables/useExamApi'
import { useI18n } from '@/i18n'
import type { ExamMode, ExamScopes, ExamStats, HistoryItem } from '@/types/exams'

/**
 * The exam hub — handover 18, contract C2.
 *
 * Build a session (scope, mode, length, difficulty, proctoring), see your
 * numbers, and revisit past sessions. The builder's rules live in
 * useExamBuilder; this page only binds controls to them.
 *
 * Handover 19: every string is an `exams.*` catalog key. Organ and system
 * names arrive already localised from ExamScopesResource.
 */
const props = defineProps<{
  scopes: ExamScopes
  history: readonly HistoryItem[]
  stats: ExamStats
}>()

// "Take as exam" on the quiz cards links here with ?scope=organ&slug=…&mode=exam.
const builder = useExamBuilder(props.scopes, {
  initial: typeof window === 'undefined' ? {} : builderInitialFromUrl(window.location.search),
})
const navigating = ref(false)
const { t, n, intlLocale } = useI18n()

/** Organ cards in the reader's alphabet order (the server sorts by English slug). */
const sortedOrgans = computed(() => {
  const collator = new Intl.Collator(intlLocale.value)
  return [...props.scopes.organs].sort((a, b) => collator.compare(a.name, b.name))
})

/** Mirrors AssessmentSessionService::CERTIFICATE_MIN_QUESTIONS and ::PASS_MARK. */
const CERTIFICATE_MIN_QUESTIONS = 10
const PASS_MARK = 70

const hasQuestions = computed(() => builder.totalQuestions.value > 0)

const SCOPE_OPTIONS = computed<UiOption<BuilderScope>[]>(() => [
  { value: 'organ', label: t('exams.index.scope.organ'), icon: 'cube' },
  { value: 'system', label: t('exams.index.scope.system'), icon: 'layers' },
  { value: 'mixed', label: t('exams.index.scope.mixed'), icon: 'shuffle' },
])

const COUNT_OPTIONS = computed<UiOption<number>[]>(() =>
  QUESTION_COUNTS.map((value) => ({ value, label: n(value) })),
)

const DIFFICULTY_OPTIONS = computed<UiOption<BuilderDifficulty>[]>(() =>
  (['any', '1', '2', '3'] as const).map((value) => ({
    value,
    label: t(`exams.difficulty.${value}`),
  })),
)

const MODES = computed<{ value: ExamMode; title: string; icon: string; points: string[] }[]>(() => [
  {
    value: 'practice',
    title: t('exams.mode.practice'),
    icon: 'target',
    points: [t('exams.index.practice_points.feedback'), t('exams.index.practice_points.untimed')],
  },
  {
    value: 'exam',
    title: t('exams.mode.exam'),
    icon: 'graduation-cap',
    points: [
      t('exams.index.exam_points.timed'),
      t('exams.index.exam_points.certificate', { count: CERTIFICATE_MIN_QUESTIONS }),
    ],
  },
])

/** The builder names the chosen organ/system, or hands back a catalog key. */
const scopeLabel = computed(() => {
  const label = builder.scopeLabel.value

  return label.startsWith('exams.') ? t(label) : label
})

const errorText = computed(() => examErrorText(builder.error.value, t))

function percentText(value: number): string {
  return n(Math.round(value) / 100, { style: 'percent' })
}

async function start(): Promise<void> {
  const session = await builder.start()
  if (session === null) return
  navigating.value = true
  router.visit(`/exams/${session.id}`, { onFinish: () => (navigating.value = false) })
}

const difficultyLabel = computed(() => t(`exams.difficulty.${builder.difficulty.value}`))

function initials(name: string): string {
  return name.slice(0, 2).toUpperCase()
}
</script>

<template>
  <Head :title="t('exams.index.meta_title')" />

  <div class="space-y-10">
    <UiPageHeader
      :eyebrow="t('exams.index.eyebrow')"
      :title="t('exams.index.title')"
      :lead="t('exams.index.lead')"
    />

    <!-- Stats -->
    <UiCard padding="md">
      <div class="grid grid-cols-2 gap-x-4 gap-y-6 lg:grid-cols-4">
        <UiStat
          :label="t('exams.index.stats.taken')"
          :value="n(stats.taken)"
          icon="history"
          tone="neutral"
        />
        <UiStat
          :label="t('exams.index.stats.passed')"
          :value="n(stats.passed)"
          icon="check-circle"
          tone="success"
        />
        <UiStat
          :label="t('exams.index.stats.average')"
          :value="stats.averagePercent === null ? '—' : percentText(stats.averagePercent)"
          icon="bar-chart"
          tone="info"
        />
        <UiStat
          :label="t('exams.index.stats.certificates')"
          :value="n(stats.certificates)"
          icon="award"
          tone="accent"
        />
      </div>
    </UiCard>

    <UiCard v-if="!hasQuestions" padding="lg">
      <UiEmptyState
        icon="help"
        :title="t('exams.index.empty_title')"
        :description="t('exams.index.empty_body')"
      >
        <template #actions>
          <UiButton href="/explore" variant="secondary" icon="compass">{{
            t('exams.index.empty_action')
          }}</UiButton>
        </template>
      </UiEmptyState>
    </UiCard>

    <!-- Builder -->
    <section
      v-else
      aria-labelledby="builder-title"
      class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]"
    >
      <div class="min-w-0 space-y-6">
        <h2 id="builder-title" class="sr-only">{{ t('exams.index.builder_title') }}</h2>

        <!-- 1. Scope -->
        <UiCard padding="lg">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <p class="atelier-eyebrow">{{ t('exams.index.step', { number: 1 }) }}</p>
              <h3 class="atelier-display text-[1.25rem] font-semibold">
                {{ t('exams.index.scope_title') }}
              </h3>
            </div>
            <div class="exam-segmented w-full sm:w-auto">
              <UiSegmented
                v-model="builder.scope.value"
                :options="SCOPE_OPTIONS"
                :label="t('exams.index.scope_label')"
              />
            </div>
          </div>

          <!-- Organ cards -->
          <div v-if="builder.scope.value === 'organ'" class="mt-6">
            <ul
              class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4"
              role="radiogroup"
              :aria-label="t('exams.index.organ_group')"
            >
              <li v-for="organ in sortedOrgans" :key="organ.slug">
                <button
                  type="button"
                  role="radio"
                  :aria-checked="builder.organSlug.value === organ.slug ? 'true' : 'false'"
                  :disabled="organ.questionCount === 0"
                  class="group flex h-full w-full cursor-pointer flex-col items-center gap-2 rounded-card border-2 p-3 text-center transition-[border-color,box-shadow,transform] duration-[var(--duration-quick)] ease-[var(--ease-atelier)] hover:-translate-y-0.5 hover:shadow-[var(--shadow-lift)] disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0 disabled:hover:shadow-none motion-reduce:transform-none"
                  :class="
                    builder.organSlug.value === organ.slug
                      ? 'border-[var(--color-accent-strong)] bg-[var(--color-accent-soft)]'
                      : 'border-[var(--color-hairline)] bg-[var(--color-surface)]'
                  "
                  @click="builder.organSlug.value = organ.slug"
                >
                  <span
                    class="relative flex aspect-square w-full max-w-28 items-center justify-center overflow-hidden rounded-full"
                    :style="{
                      background: `color-mix(in srgb, ${organ.accentColor} 14%, var(--color-surface-sunk))`,
                    }"
                  >
                    <img
                      v-if="organ.thumbnailUrl"
                      :src="organ.thumbnailUrl"
                      alt=""
                      loading="lazy"
                      class="size-[88%] object-contain transition-transform duration-[var(--duration-slow)] group-hover:scale-105 motion-reduce:transform-none"
                    />
                    <span
                      v-else
                      class="atelier-display text-[1.5rem] font-semibold"
                      :style="{ color: organ.accentColor }"
                    >
                      {{ initials(organ.name) }}
                    </span>
                    <span
                      v-if="builder.organSlug.value === organ.slug"
                      class="absolute right-1.5 top-1.5 flex size-6 items-center justify-center rounded-full bg-[var(--color-accent-strong)] text-[var(--color-on-accent)]"
                      aria-hidden="true"
                    >
                      <Icon name="check" class="size-3.5" :weight="2.4" />
                    </span>
                  </span>
                  <span class="font-medium leading-tight">{{ organ.name }}</span>
                  <span class="text-[0.75rem] text-[var(--color-ink-soft)]">
                    {{ organ.system.name }} ·
                    {{ t('exams.index.organ_questions', { count: organ.questionCount }) }}
                  </span>
                </button>
              </li>
            </ul>
          </div>

          <!-- Systems -->
          <div v-else-if="builder.scope.value === 'system'" class="mt-6">
            <UiEmptyState
              v-if="scopes.systems.length === 0"
              compact
              icon="layers"
              :title="t('exams.index.no_systems')"
            />
            <ul
              v-else
              class="grid gap-3 sm:grid-cols-2"
              role="radiogroup"
              :aria-label="t('exams.index.system_group')"
            >
              <li v-for="system in scopes.systems" :key="system.slug">
                <button
                  type="button"
                  role="radio"
                  :aria-checked="builder.systemSlug.value === system.slug ? 'true' : 'false'"
                  :disabled="system.questionCount === 0"
                  class="flex w-full cursor-pointer items-center gap-3 rounded-card border-2 p-4 text-left transition-[border-color,box-shadow] duration-[var(--duration-quick)] hover:shadow-[var(--shadow-card)] disabled:cursor-not-allowed disabled:opacity-50"
                  :class="
                    builder.systemSlug.value === system.slug
                      ? 'border-[var(--color-accent-strong)] bg-[var(--color-accent-soft)]'
                      : 'border-[var(--color-hairline)] bg-[var(--color-surface)]'
                  "
                  @click="builder.systemSlug.value = system.slug"
                >
                  <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[var(--color-surface-sunk)] text-[var(--color-ink-soft)]"
                    aria-hidden="true"
                  >
                    <Icon name="layers" class="size-4.5" />
                  </span>
                  <span class="min-w-0 flex-1">
                    <span class="block font-medium">{{ system.name }}</span>
                    <span class="text-[0.75rem] text-[var(--color-ink-soft)]">
                      {{ t('exams.index.system_organs', { count: system.organCount }) }} ·
                      {{ t('exams.index.system_questions', { count: system.questionCount }) }}
                    </span>
                  </span>
                </button>
              </li>
            </ul>
          </div>

          <!-- Adaptive -->
          <div
            v-else
            class="mt-6 flex items-start gap-3 rounded-tile bg-[var(--color-surface-sunk)] p-4"
          >
            <Icon name="sparkles" class="mt-0.5 size-5 shrink-0 text-[var(--color-accent-ink)]" />
            <p class="text-ui text-[var(--color-ink-soft)]">
              {{ t('exams.index.adaptive_body') }}
            </p>
          </div>
        </UiCard>

        <!-- 2. Mode -->
        <UiCard padding="lg">
          <p class="atelier-eyebrow">{{ t('exams.index.step', { number: 2 }) }}</p>
          <h3 class="atelier-display text-[1.25rem] font-semibold">
            {{ t('exams.index.mode_title') }}
          </h3>

          <div
            class="mt-5 grid gap-3 sm:grid-cols-2"
            role="radiogroup"
            :aria-label="t('exams.index.mode_group')"
          >
            <button
              v-for="option in MODES"
              :key="option.value"
              type="button"
              role="radio"
              :aria-checked="builder.mode.value === option.value ? 'true' : 'false'"
              class="flex cursor-pointer flex-col gap-3 rounded-card border-2 p-5 text-left transition-[border-color,box-shadow] duration-[var(--duration-quick)] hover:shadow-[var(--shadow-card)]"
              :class="
                builder.mode.value === option.value
                  ? 'border-[var(--color-accent-strong)] bg-[var(--color-accent-soft)]'
                  : 'border-[var(--color-hairline)] bg-[var(--color-surface)]'
              "
              @click="builder.mode.value = option.value"
            >
              <span class="flex items-center gap-2.5">
                <span
                  class="flex size-9 items-center justify-center rounded-full bg-[var(--color-surface)] text-[var(--color-accent-ink)] shadow-[var(--shadow-card)]"
                  aria-hidden="true"
                >
                  <Icon :name="option.icon" class="size-4.5" />
                </span>
                <span class="atelier-display text-[1.125rem] font-semibold">{{
                  option.title
                }}</span>
              </span>
              <ul class="space-y-1 text-[0.8125rem] text-[var(--color-ink-soft)]">
                <li v-for="point in option.points" :key="point" class="flex gap-1.5">
                  <Icon name="check" class="mt-0.5 size-3.5 shrink-0" />{{ point }}
                </li>
              </ul>
            </button>
          </div>

          <div
            v-if="builder.mode.value === 'exam'"
            class="mt-5 space-y-3 rounded-tile border border-[var(--color-hairline)] p-4"
          >
            <UiSwitch
              v-model="builder.proctored.value"
              :label="t('exams.index.proctored')"
              :description="t('exams.index.proctored_body')"
            />
            <p
              class="flex items-start gap-2 text-[0.8125rem] leading-relaxed text-[var(--color-ink-soft)]"
            >
              <Icon
                name="shield-check"
                class="mt-0.5 size-4 shrink-0 text-[var(--color-info-ink)]"
              />
              {{ t('exams.index.privacy') }}
            </p>
          </div>
        </UiCard>

        <!-- 3. Length & difficulty -->
        <UiCard padding="lg">
          <p class="atelier-eyebrow">{{ t('exams.index.step', { number: 3 }) }}</p>
          <h3 class="atelier-display text-[1.25rem] font-semibold">
            {{ t('exams.index.length_title') }}
          </h3>
          <div class="mt-5 flex flex-wrap gap-x-6 gap-y-5">
            <div class="space-y-2">
              <p class="text-[0.8125rem] font-medium text-[var(--color-ink-soft)]">
                {{ t('exams.index.questions') }}
              </p>
              <UiSegmented
                v-model="builder.count.value"
                :options="COUNT_OPTIONS"
                :label="t('exams.index.count_label')"
              />
            </div>
            <div class="exam-segmented exam-segmented--grid w-full space-y-2 sm:w-auto">
              <p class="text-[0.8125rem] font-medium text-[var(--color-ink-soft)]">
                {{ t('exams.index.difficulty') }}
              </p>
              <UiSegmented
                v-model="builder.difficulty.value"
                :options="DIFFICULTY_OPTIONS"
                :label="t('exams.index.difficulty')"
              />
            </div>
          </div>
          <p
            v-if="builder.available.value > 0 && builder.available.value < builder.count.value"
            class="mt-4 flex items-start gap-2 text-[0.8125rem] text-[var(--color-warning-ink)]"
          >
            <Icon name="info" class="mt-0.5 size-4 shrink-0" />
            {{ t('exams.index.short_notice', { count: builder.available.value }) }}
          </p>
          <p
            v-else-if="builder.difficulty.value !== 'any'"
            class="mt-4 flex items-start gap-2 text-[0.8125rem] text-[var(--color-ink-soft)]"
          >
            <Icon name="info" class="mt-0.5 size-4 shrink-0" />
            {{ t('exams.index.topup_notice') }}
          </p>
        </UiCard>
      </div>

      <!-- Summary -->
      <aside class="lg:sticky lg:top-24 lg:self-start">
        <UiCard padding="lg">
          <div class="space-y-5">
            <div>
              <p class="atelier-eyebrow">{{ t('exams.index.summary_eyebrow') }}</p>
              <p class="atelier-display mt-1 text-[1.5rem] leading-tight font-semibold">
                {{ scopeLabel }}
              </p>
            </div>
            <dl class="space-y-2.5 text-ui">
              <div class="flex justify-between gap-3">
                <dt class="text-[var(--color-ink-soft)]">{{ t('exams.index.summary.mode') }}</dt>
                <dd class="text-right font-medium">{{ t(`exams.mode.${builder.mode.value}`) }}</dd>
              </div>
              <div class="flex justify-between gap-3">
                <dt class="text-[var(--color-ink-soft)]">
                  {{ t('exams.index.summary.questions') }}
                </dt>
                <dd class="text-right font-medium tabular-nums">
                  {{ n(builder.effectiveCount.value) }}
                </dd>
              </div>
              <div class="flex justify-between gap-3">
                <dt class="text-[var(--color-ink-soft)]">{{ t('exams.index.summary.time') }}</dt>
                <dd class="text-right font-medium">
                  {{
                    builder.timeLimitMinutes.value === null
                      ? t('exams.index.summary.untimed')
                      : t('exams.index.summary.minutes', { count: builder.timeLimitMinutes.value })
                  }}
                </dd>
              </div>
              <div class="flex justify-between gap-3">
                <dt class="text-[var(--color-ink-soft)]">
                  {{ t('exams.index.summary.difficulty') }}
                </dt>
                <dd class="text-right font-medium">{{ difficultyLabel }}</dd>
              </div>
              <div class="flex justify-between gap-3">
                <dt class="text-[var(--color-ink-soft)]">
                  {{ t('exams.index.summary.pass_mark') }}
                </dt>
                <dd class="text-right font-medium">{{ percentText(PASS_MARK) }}</dd>
              </div>
              <div v-if="builder.mode.value === 'exam'" class="flex justify-between gap-3">
                <dt class="text-[var(--color-ink-soft)]">
                  {{ t('exams.index.summary.proctoring') }}
                </dt>
                <dd>
                  <UiBadge :tone="builder.proctored.value ? 'info' : 'neutral'" size="sm">
                    {{
                      builder.proctored.value
                        ? t('exams.index.summary.on')
                        : t('exams.index.summary.off')
                    }}
                  </UiBadge>
                </dd>
              </div>
            </dl>

            <p
              v-if="errorText"
              role="alert"
              class="rounded-tile bg-[var(--color-danger-soft)] px-3 py-2 text-[0.8125rem] text-[var(--color-danger-ink)]"
            >
              {{ errorText }}
            </p>

            <UiButton
              size="lg"
              block
              icon-right="arrow-right"
              sound="open"
              :loading="builder.starting.value || navigating"
              :disabled="!builder.canStart.value"
              @click="start"
            >
              {{
                builder.mode.value === 'exam'
                  ? t('exams.index.start_exam')
                  : t('exams.index.start_practice')
              }}
            </UiButton>
            <p
              v-if="builder.available.value === 0"
              class="text-center text-[0.75rem] text-[var(--color-ink-muted)]"
            >
              {{ t('exams.index.pick_scope') }}
            </p>
          </div>
        </UiCard>
      </aside>
    </section>

    <!-- History -->
    <section aria-labelledby="history-title" class="space-y-4">
      <h2 id="history-title" class="atelier-display text-[1.5rem] font-semibold">
        {{ t('exams.index.history_title') }}
      </h2>
      <UiCard padding="md">
        <HistoryTable v-if="history.length > 0" :items="history" />
        <UiEmptyState
          v-else
          compact
          icon="history"
          :title="t('exams.index.history_empty_title')"
          :description="t('exams.index.history_empty_body')"
        />
      </UiCard>
    </section>
  </div>
</template>

<style scoped>
/* Phones: the segmented controls take the card's width instead of overflowing it. */
@media (max-width: 639px) {
  .exam-segmented :deep([role='radiogroup']) {
    display: flex;
    width: 100%;
  }

  .exam-segmented :deep([role='radio']) {
    flex: 1 1 0;
    min-width: 0;
    padding-inline: 0.25rem;
    font-size: 0.8125rem;
    white-space: nowrap;
  }

  .exam-segmented :deep([role='radio'] svg) {
    display: none;
  }

  /* Four difficulty levels do not fit one row at 360px: two by two. */
  .exam-segmented--grid :deep([role='radiogroup']) {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    border-radius: 1.25rem;
  }
}
</style>
