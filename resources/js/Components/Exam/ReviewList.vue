<script setup lang="ts">
import { computed, ref } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiEmptyState, UiSegmented, type UiOption } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { ReviewItem } from '@/types/exams'

/**
 * Every question, the student's answer beside the correct one, and the
 * explanation. This is the post-submit reveal C2 allows: the session is
 * graded and closed, so the answers can finally be shown.
 */
const props = defineProps<{ items: readonly ReviewItem[] }>()

const { t, n } = useI18n()

type Filter = 'all' | 'incorrect' | 'correct'

const filter = ref<Filter>('all')

const wrongCount = computed(() => props.items.filter((item) => !item.wasCorrect).length)

const options = computed<UiOption<Filter>[]>(() => [
  { value: 'all', label: t('exams.review.all', { count: props.items.length }) },
  { value: 'incorrect', label: t('exams.review.to_review', { count: wrongCount.value }) },
  {
    value: 'correct',
    label: t('exams.review.correct_filter', { count: props.items.length - wrongCount.value }),
  },
])

const visible = computed(() =>
  props.items
    .map((item, position) => ({ item, number: position + 1 }))
    .filter(({ item }) =>
      filter.value === 'all'
        ? true
        : filter.value === 'correct'
          ? item.wasCorrect
          : !item.wasCorrect,
    ),
)
</script>

<template>
  <div class="space-y-5">
    <div class="review-filter">
      <UiSegmented
        v-model="filter"
        :options="options"
        :label="t('exams.review.filter_label')"
        size="sm"
      />
    </div>

    <UiEmptyState
      v-if="visible.length === 0"
      compact
      :icon="filter === 'incorrect' ? 'trophy' : 'help'"
      :title="
        filter === 'incorrect' ? t('exams.review.nothing_title') : t('exams.review.empty_title')
      "
      :description="filter === 'incorrect' ? t('exams.review.nothing_body') : null"
    />

    <ol v-else class="space-y-3" role="list">
      <li
        v-for="{ item, number } in visible"
        :key="item.questionId"
        class="rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)] p-4 sm:p-5"
      >
        <div class="flex items-start gap-3">
          <span
            class="flex size-8 shrink-0 items-center justify-center rounded-full text-[var(--color-on-accent)]"
            :class="
              item.wasCorrect ? 'bg-[var(--color-success-ink)]' : 'bg-[var(--color-danger-ink)]'
            "
          >
            <Icon :name="item.wasCorrect ? 'check' : 'x'" class="size-4" :weight="2.2" />
            <span class="sr-only">{{
              item.wasCorrect ? t('exams.review.correct') : t('exams.review.incorrect')
            }}</span>
          </span>
          <div class="min-w-0 flex-1 space-y-3">
            <p class="font-medium leading-snug">
              <span class="text-[var(--color-ink-muted)] tabular-nums">{{ n(number) }}.</span>
              {{ item.question }}
            </p>
            <dl class="grid gap-2 text-ui sm:grid-cols-2">
              <div
                class="rounded-tile px-3 py-2"
                :class="
                  item.wasCorrect
                    ? 'bg-[var(--color-success-soft)]'
                    : 'bg-[var(--color-danger-soft)]'
                "
              >
                <dt class="atelier-eyebrow">{{ t('exams.review.your_answer') }}</dt>
                <dd
                  class="mt-0.5"
                  :class="
                    item.wasCorrect
                      ? 'text-[var(--color-success-ink)]'
                      : 'text-[var(--color-danger-ink)]'
                  "
                >
                  {{ item.yourAnswer ?? t('exams.review.not_answered') }}
                </dd>
              </div>
              <div
                v-if="!item.wasCorrect"
                class="rounded-tile bg-[var(--color-success-soft)] px-3 py-2"
              >
                <dt class="atelier-eyebrow">{{ t('exams.review.correct_answer') }}</dt>
                <dd class="mt-0.5 text-[var(--color-success-ink)]">{{ item.correctLabel }}</dd>
              </div>
            </dl>
            <p v-if="item.explanation" class="text-ui leading-relaxed text-[var(--color-ink-soft)]">
              {{ item.explanation }}
            </p>
          </div>
        </div>
      </li>
    </ol>
  </div>
</template>
