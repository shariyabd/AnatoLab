<script setup lang="ts">
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import AdminPagination from '@/Components/Admin/AdminPagination.vue'
import { UiBadge, UiButton, UiCard, UiEmptyState } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AdminQuestion, Paginated } from '@/types/admin'

/**
 * The AI question review queue — PRD §24's control before generated content
 * becomes canonical curriculum.
 *
 * This is one of exactly two screens in the application that render an answer
 * key, and it does so because approving a question you cannot see the answer to
 * is not review. The key arrives only when
 * `QuestionPolicy::viewAnswerKey` allowed it, so `question.options` and
 * `question.correctStructureName` are **optional** — a page that assumed the
 * admin area implies the field would be asserting authorization it did not
 * check (invariant 4, docs/architecture.md §14).
 *
 * Handover 18 adds who a question was generated for: the Quizmaster agent
 * writes practice questions for one student and stamps them, and
 * AdminQuestionResource resolves that to `generatedFor`.
 *
 * Approving is a POST to `questions.publish`, the only path a question takes to
 * `published`.
 */
type ReviewQuestion = AdminQuestion & {
  /** Present from handover 18: the student an AI practice question was written for. */
  readonly generatedFor?: { readonly id: string; readonly name: string } | null
}

defineProps<{ questions: Paginated<ReviewQuestion> }>()

const { t } = useI18n()

const pending = ref<string | null>(null)

function approve(question: ReviewQuestion): void {
  pending.value = question.id
  router.post(
    `/admin/questions/${question.id}/publish`,
    {},
    { preserveScroll: true, onFinish: () => (pending.value = null) },
  )
}

function sendBackToDraft(question: ReviewQuestion): void {
  pending.value = question.id
  router.patch(
    `/admin/questions/${question.id}/status`,
    { status: 'draft' },
    { preserveScroll: true, onFinish: () => (pending.value = null) },
  )
}
</script>

<template>
  <AdminPage :title="t('admin.review.title')" :description="t('admin.review.description')">
    <template #actions>
      <UiBadge v-if="questions.meta.total > 0" tone="warning" icon="clock">
        {{ t('admin.review.waiting', { count: questions.meta.total }) }}
      </UiBadge>
    </template>

    <UiCard v-if="questions.data.length === 0">
      <UiEmptyState
        icon="check-circle"
        :title="t('admin.review.empty_title')"
        :description="t('admin.review.empty_description')"
      >
        <template #actions>
          <UiButton href="/admin/questions" variant="secondary">
            {{ t('admin.review.back_to_bank') }}
          </UiButton>
        </template>
      </UiEmptyState>
    </UiCard>

    <ul v-else class="space-y-4">
      <li v-for="question in questions.data" :key="question.id">
        <UiCard padding="lg">
          <div class="flex flex-wrap items-center gap-2">
            <UiBadge v-if="question.generatedByAi" tone="info" icon="sparkles" size="sm">
              {{ t('admin.common.ai_generated') }}
            </UiBadge>
            <UiBadge
              v-if="question.generatedFor"
              tone="accent"
              icon="user"
              size="sm"
              data-testid="generated-for"
            >
              {{ t('admin.review.practice_for', { name: question.generatedFor.name }) }}
            </UiBadge>
            <UiBadge size="sm">{{ question.typeLabel }}</UiBadge>
            <UiBadge size="sm">
              {{ t('admin.review.difficulty', { level: question.difficulty }) }}
            </UiBadge>
            <UiBadge v-if="question.organ" size="sm" icon="cube">{{ question.organ.name }}</UiBadge>
          </div>

          <p class="mt-4 font-display text-[1.25rem] leading-snug font-semibold">
            {{ question.question }}
          </p>

          <!--
            The answer key. Absent — not null — when the policy denied it, so
            `v-if` is checking authorization, not emptiness.
          -->
          <div v-if="question.options !== undefined" class="mt-4">
            <p class="text-label uppercase text-[var(--color-ink-soft)]">
              {{ t('admin.review.options') }}
            </p>
            <ul class="mt-2 grid gap-2 sm:grid-cols-2">
              <li
                v-for="option in question.options"
                :key="option.id"
                class="flex items-start gap-2 rounded-tile border px-3 py-2 text-ui"
                :class="
                  option.isCorrect
                    ? 'border-transparent bg-[var(--color-success-soft)] font-medium text-[var(--color-success-ink)]'
                    : 'border-[var(--color-hairline)] text-[var(--color-ink-soft)]'
                "
              >
                <!-- `label` is the text the student reads; `value` is its key. -->
                <span class="flex-1">{{ option.label }}</span>
                <span v-if="option.isCorrect" class="inline-flex items-center gap-1">
                  <Icon name="check" class="size-4" />
                  {{ t('admin.review.correct') }}
                </span>
              </li>
            </ul>
          </div>

          <p
            v-if="question.correctStructureName"
            class="mt-4 inline-flex items-center gap-2 rounded-tile bg-[var(--color-success-soft)] px-3 py-2 text-ui font-medium text-[var(--color-success-ink)]"
          >
            <Icon name="crosshair" class="size-4" />
            {{ t('admin.review.answer', { name: question.correctStructureName }) }}
          </p>

          <p
            v-if="question.explanation"
            class="mt-4 border-l-2 border-[var(--color-hairline-strong)] pl-3 text-ui text-[var(--color-ink-soft)]"
          >
            {{ question.explanation }}
          </p>

          <div class="mt-6 flex flex-wrap gap-2">
            <UiButton
              icon="check"
              sound="correct"
              :loading="pending === question.id"
              @click="approve(question)"
            >
              {{ t('admin.review.approve') }}
            </UiButton>
            <UiButton
              :href="`/admin/questions/${question.id}/edit`"
              variant="secondary"
              icon="edit"
            >
              {{ t('admin.review.edit_first') }}
            </UiButton>
            <UiButton
              variant="ghost"
              icon="undo"
              :disabled="pending === question.id"
              @click="sendBackToDraft(question)"
            >
              {{ t('admin.review.send_back') }}
            </UiButton>
          </div>
        </UiCard>
      </li>
    </ul>

    <AdminPagination :page="questions" />
  </AdminPage>
</template>
