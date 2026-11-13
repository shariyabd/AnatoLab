<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import LessonCard from '@/Components/Lessons/LessonCard.vue'
import { DIFFICULTY_KEYS } from '@/Components/Lessons/stepMeta'
import {
  UiButton,
  UiCard,
  UiEmptyState,
  UiPageHeader,
  UiProgressRing,
  UiSegmented,
  UiSkeleton,
  type UiOption,
} from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { LessonCard as LessonCardDto, LessonDifficulty, LessonFilters } from '@/types/lessons'

/**
 * The lesson library — PRD §8, handover 06, restyled in handover 18.
 *
 * Body-system and difficulty filtering is a partial reload asking for
 * `lessons` alone, with the filter state in the URL: a filtered library is
 * deep-linkable, and the server stays the only thing that decides which
 * lessons a student may see. The status filter (not started / in progress /
 * done) is local, because it only sorts the student's own cards.
 *
 * `filterOptions` comes from the server, derived from the lessons that exist,
 * so a filter never offers something that returns nothing.
 */
const props = defineProps<{
  lessons: LessonCardDto[]
  filters: LessonFilters
  filterOptions: {
    organs: { slug: string; name: string }[]
    systems: { slug: string; name: string }[]
    difficulties: LessonDifficulty[]
  }
}>()

type StatusFilter = 'all' | 'in_progress' | 'not_started' | 'completed'

const { t, n } = useI18n()

const status = ref<StatusFilter>('all')
const loading = ref(false)
const loadFailed = ref(false)

const hasFilters = computed(
  () =>
    props.filters.organ !== null ||
    props.filters.system !== null ||
    props.filters.difficulty !== null ||
    status.value !== 'all',
)

const completedCount = computed(
  () => props.lessons.filter((lesson) => lesson.progress?.status === 'completed').length,
)

const systemOptions = computed<UiOption[]>(() => [
  { value: '', label: t('lessons.index.all_systems') },
  ...props.filterOptions.systems.map((system) => ({ value: system.slug, label: system.name })),
])

const difficultyOptions = computed<UiOption[]>(() => [
  { value: '', label: t('lessons.index.any_level') },
  ...props.filterOptions.difficulties.map((difficulty) => ({
    value: difficulty,
    label: t(DIFFICULTY_KEYS[difficulty]),
  })),
])

const statusOptions = computed<UiOption<StatusFilter>[]>(() => [
  { value: 'all', label: t('lessons.index.status_all') },
  { value: 'in_progress', label: t('lessons.index.status_in_progress') },
  { value: 'not_started', label: t('lessons.index.status_not_started') },
  { value: 'completed', label: t('lessons.index.status_completed') },
])

const systemModel = computed({
  get: () => props.filters.system ?? '',
  set: (value: string) => applyFilter('system', value),
})

const difficultyModel = computed({
  get: () => props.filters.difficulty ?? '',
  set: (value: string) => applyFilter('difficulty', value),
})

function statusOf(lesson: LessonCardDto): Exclude<StatusFilter, 'all'> {
  if (lesson.progress === null) return 'not_started'
  return lesson.progress.status
}

const visible = computed(() =>
  status.value === 'all'
    ? props.lessons
    : props.lessons.filter((lesson) => statusOf(lesson) === status.value),
)

/** Cards grouped under their body system, in the order the server sorted them. */
const groups = computed(() => {
  const byKey = new Map<string, { key: string; name: string; lessons: LessonCardDto[] }>()

  for (const lesson of visible.value) {
    const system = lesson.organ?.bodySystem ?? null
    const key = system?.slug ?? 'other'
    const group = byKey.get(key) ?? {
      key,
      name: system?.name ?? t('lessons.index.other_group'),
      lessons: [],
    }
    group.lessons.push(lesson)
    byKey.set(key, group)
  }

  return [...byKey.values()]
})

/** The lesson the student most recently worked on and has not finished. */
const resume = computed<LessonCardDto | null>(() => {
  const started = props.lessons.filter((lesson) => lesson.progress?.status === 'in_progress')

  if (started.length === 0) return null

  return (
    [...started].sort((a, b) => {
      const byTime = (b.progress?.updatedAt ?? '').localeCompare(a.progress?.updatedAt ?? '')
      return byTime !== 0
        ? byTime
        : (b.progress?.progressPercent ?? 0) - (a.progress?.progressPercent ?? 0)
    })[0] ?? null
  )
})

/**
 * One place builds the query string, so an empty choice clears its parameter
 * instead of sending `?organ=`.
 */
function applyFilter(key: keyof LessonFilters, value: string): void {
  const merged: LessonFilters = { ...props.filters, [key]: value === '' ? null : value }
  const next: Record<string, string> = {}

  if (merged.organ !== null) next.organ = merged.organ
  if (merged.system !== null) next.system = merged.system
  if (merged.difficulty !== null) next.difficulty = merged.difficulty

  reload(next)
}

function clearFilters(): void {
  status.value = 'all'
  reload({})
}

function retry(): void {
  const next: Record<string, string> = {}
  if (props.filters.organ !== null) next.organ = props.filters.organ
  if (props.filters.system !== null) next.system = props.filters.system
  if (props.filters.difficulty !== null) next.difficulty = props.filters.difficulty
  reload(next)
}

function reload(data: Record<string, string>): void {
  let succeeded = false

  router.visit('/lessons', {
    data,
    only: ['lessons', 'filters'],
    preserveState: true,
    preserveScroll: true,
    onStart: () => {
      loading.value = true
      loadFailed.value = false
    },
    onSuccess: () => {
      succeeded = true
    },
    onCancel: () => {
      succeeded = true
    },
    onFinish: () => {
      loading.value = false
      loadFailed.value = !succeeded
    },
  })
}
</script>

<template>
  <Head :title="t('lessons.head_title')" />

  <div>
    <UiPageHeader
      :eyebrow="t('lessons.index.eyebrow')"
      :title="t('lessons.index.title')"
      :lead="t('lessons.index.lead')"
    >
      <template #actions>
        <div
          class="flex items-center gap-3 rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)] px-4 py-3 shadow-card"
        >
          <UiProgressRing
            :value="completedCount"
            :max="Math.max(lessons.length, 1)"
            :size="48"
            :stroke="5"
            tone="success"
            :label="t('lessons.index.completed_ring')"
          >
            {{ n(completedCount / Math.max(lessons.length, 1), { style: 'percent' }) }}
          </UiProgressRing>
          <div>
            <p class="font-display text-[1.25rem] leading-none font-semibold tabular-nums">
              {{ n(completedCount)
              }}<span class="text-[var(--color-ink-muted)]">/{{ n(lessons.length) }}</span>
            </p>
            <p class="mt-1 text-[0.75rem] text-[var(--color-ink-soft)]">
              {{ t('lessons.index.completed_caption') }}
            </p>
          </div>
        </div>
      </template>
    </UiPageHeader>

    <!-- Continue where you left off. -->
    <UiCard
      v-if="resume && !loading"
      tone="accent"
      padding="none"
      class="atelier-rise-in mb-8 overflow-hidden"
    >
      <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:p-6">
        <div
          class="flex size-20 shrink-0 items-center justify-center rounded-card bg-[var(--color-surface)] shadow-card sm:size-24"
          aria-hidden="true"
        >
          <img
            v-if="resume.organ?.thumbnailUrl"
            :src="resume.organ.thumbnailUrl"
            alt=""
            class="size-full object-contain p-2"
          />
          <Icon v-else name="book-open" class="size-8 text-[var(--color-accent-strong)]" />
        </div>

        <div class="min-w-0 flex-1">
          <SectionLabel :dot-color="resume.organ?.accentColor ?? null">
            {{ t('lessons.index.resume_label') }}
          </SectionLabel>
          <p class="mt-1.5 font-display text-[1.375rem] leading-snug font-semibold">
            {{ resume.title }}
          </p>
          <div class="mt-3 flex items-center gap-3">
            <div
              class="h-1.5 w-full max-w-xs overflow-hidden rounded-full bg-[var(--color-surface)]"
              aria-hidden="true"
            >
              <div
                class="h-full rounded-full bg-[var(--color-accent-strong)]"
                :style="{ width: `${String(resume.progress?.progressPercent ?? 0)}%` }"
              />
            </div>
            <span class="text-[0.8125rem] whitespace-nowrap text-[var(--color-accent-ink)]">
              {{
                t('lessons.index.resume_percent', {
                  percent: resume.progress?.progressPercent ?? 0,
                })
              }}
            </span>
          </div>
        </div>

        <UiButton :href="`/lessons/${resume.slug}`" size="lg" icon-right="arrow-right">
          {{ t('lessons.index.continue') }}
        </UiButton>
      </div>
    </UiCard>

    <section :aria-label="t('lessons.index.filter_region')" class="mb-8 space-y-3">
      <div class="-mx-4 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
        <UiSegmented
          v-model="systemModel"
          class="w-max"
          :options="systemOptions"
          :label="t('lessons.index.filter_system')"
          size="sm"
        />
      </div>
      <div class="flex flex-wrap items-center gap-3">
        <div class="-mx-4 max-w-full overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
          <UiSegmented
            v-model="difficultyModel"
            class="w-max"
            :options="difficultyOptions"
            :label="t('lessons.index.filter_difficulty')"
            size="sm"
          />
        </div>
        <div class="-mx-4 max-w-full overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
          <UiSegmented
            class="w-max"
            v-model="status"
            :options="statusOptions"
            :label="t('lessons.index.filter_progress')"
            size="sm"
          />
        </div>
        <UiButton v-if="hasFilters" variant="ghost" size="sm" icon="x" @click="clearFilters">
          {{ t('lessons.index.clear_filters') }}
        </UiButton>
      </div>
    </section>

    <div v-if="loading" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-busy="true">
      <span class="sr-only" role="status">{{ t('lessons.index.loading') }}</span>
      <UiSkeleton v-for="slot in 6" :key="slot" height="9.5rem" rounded="card" />
    </div>

    <UiEmptyState
      v-else-if="loadFailed"
      icon="alert"
      :title="t('lessons.index.load_failed_title')"
      :description="t('lessons.index.load_failed_body')"
    >
      <template #actions>
        <UiButton icon="refresh" @click="retry">{{ t('lessons.index.try_again') }}</UiButton>
      </template>
    </UiEmptyState>

    <div v-else-if="groups.length > 0" class="space-y-10">
      <section
        v-for="group in groups"
        :key="group.key"
        :aria-labelledby="`lesson-group-${group.key}`"
        class="atelier-fade-in"
      >
        <div class="mb-4 flex items-baseline justify-between gap-3">
          <h2
            :id="`lesson-group-${group.key}`"
            class="font-display text-[1.375rem] leading-tight font-semibold"
          >
            {{ group.name }}
          </h2>
          <span class="text-[0.8125rem] text-[var(--color-ink-muted)]">
            {{ t('lessons.index.group_count', { count: group.lessons.length }) }}
          </span>
        </div>

        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          <li v-for="lesson in group.lessons" :key="lesson.id">
            <LessonCard :lesson="lesson" />
          </li>
        </ul>
      </section>
    </div>

    <UiEmptyState
      v-else
      icon="book-open"
      :title="hasFilters ? t('lessons.index.empty_filtered_title') : t('lessons.index.empty_title')"
      :description="
        hasFilters ? t('lessons.index.empty_filtered_body') : t('lessons.index.empty_body')
      "
    >
      <template v-if="hasFilters" #actions>
        <UiButton variant="secondary" icon="x" @click="clearFilters">{{
          t('lessons.index.clear_filters')
        }}</UiButton>
      </template>
    </UiEmptyState>
  </div>
</template>
