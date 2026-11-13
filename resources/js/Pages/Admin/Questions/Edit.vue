<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import AdminDeleteButton from '@/Components/Admin/AdminDeleteButton.vue'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import StatusBadge from '@/Components/Admin/StatusBadge.vue'
import TranslationTabs from '@/Components/Admin/TranslationTabs.vue'
import { seedTranslations } from '@/Components/Admin/translations'
import {
  UiBadge,
  UiButton,
  UiCard,
  UiInput,
  UiSelect,
  UiTextarea,
  type UiOption,
} from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type {
  AdminQuestion,
  ContentTranslation,
  EnumOption,
  OrganOption,
  QuestionStatus,
  QuestionType,
} from '@/types/admin'

/**
 * Create and edit a question, answer key included.
 *
 * The key is editable here for the same reason the review queue displays it: a
 * reviewer who spots a wrong correct-option fixes it and approves, rather than
 * rejecting a question that was one checkbox away from correct.
 *
 * `question.options` is optional on the DTO — the Resource omits it when the
 * policy denies the ability — so the form seeds from an empty list rather than
 * assuming it is there.
 *
 * ---
 *
 * **Note for /boundary-audit.** This file contains the identifiers `is_correct`
 * and `correct_structure_id`, which the answer-key sweep greps for. They are
 * here legitimately and this is the only place in `resources/js/` that they
 * appear:
 *
 * - They are **request field names**, not response fields. The form posts what
 *   an administrator typed to StoreQuestionRequest / UpdateQuestionRequest,
 *   which validate under those names because they are the column names. A
 *   client *sending* an answer key an admin authored is not the direction
 *   invariant 4 is about.
 * - The values seeded into the form arrive through AdminQuestionResource, which
 *   asks `QuestionPolicy::viewAnswerKey()` and omits them otherwise. This page
 *   is admin-only twice over — `admin` middleware and that policy.
 * - No student-facing page contains any of these identifiers, and
 *   Tests\Feature\Admin\AnswerKeyExposureTest asserts the Resource itself
 *   withholds the key from a non-admin — a stronger check than the grep, since
 *   it tests the decision rather than the spelling.
 *
 * The chunk Vite emits for this page carries these *names*; it carries no
 * answers (docs/handovers/13-admin-content.md; docs/handovers/parallel-execution-plan.md C7).
 *
 * The Bangla tab (handover 19, C4) edits the translated stem, explanation and
 * option labels. Option labels are keyed by the option's stable key, never by
 * which one is correct: the translation carries no answer key.
 */
const props = defineProps<{
  question: AdminQuestion | null
  options: {
    organs: OrganOption[]
    types: EnumOption[]
    statuses: EnumOption[]
    /** The spatial answer picker; the editor routes send it. */
    structures?: { id: string; name: string; organId: string; published: boolean }[]
  }
  translations?: ContentTranslation[]
}>()

const { t } = useI18n()

interface OptionRow {
  label: string
  value: string
  is_correct: boolean
}

// Unset pickers start at `null`, not '': UiSelect's placeholder option is
// the `null` value, so '' would render a blank select instead of "Choose…".
const form = useForm<{
  organ_id: string | null
  type: QuestionType
  question: string
  difficulty: number
  explanation: string
  correct_structure_id: string | null
  status: QuestionStatus
  options: OptionRow[]
  translations: ReturnType<typeof seedTranslations>
}>({
  organ_id: props.question?.organ?.id ?? null,
  type: props.question?.type ?? 'mcq',
  question: props.question?.question ?? '',
  difficulty: props.question?.difficulty ?? 1,
  explanation: props.question?.explanation ?? '',
  correct_structure_id: props.question?.correctStructureId ?? null,
  status: props.question?.status ?? 'draft',
  // A new multiple-choice question starts with the two rows it needs at
  // minimum, keyed a and b, so the admin types text rather than clicks first.
  options:
    props.question === null
      ? [
          { label: '', value: 'a', is_correct: false },
          { label: '', value: 'b', is_correct: false },
        ]
      : (props.question.options ?? []).map((option) => ({
          label: option.label,
          value: option.value,
          is_correct: option.isCorrect,
        })),
  translations: seedTranslations(props.translations),
})

const sources = computed(() => ({ question: form.question, explanation: form.explanation }))

/** The Bangla tab's option rows follow the English tab's, as typed. */
const optionSources = computed(() =>
  form.type === 'mcq'
    ? form.options.map((option) => ({ value: option.value, label: option.label }))
    : null,
)

/**
 * `label` is the text a student reads; `value` is the short stable key
 * (question_options.value, 32 chars). A new option gets the next free letter
 * as its key, so the admin only has to type the text.
 */
function nextKey(): string {
  const used = new Set(form.options.map((option) => option.value))

  return 'abcdefgh'.split('').find((key) => !used.has(key)) ?? String(form.options.length + 1)
}

function addOption(): void {
  if (form.options.length >= 8) return
  form.options.push({ label: '', value: nextKey(), is_correct: false })
}

/**
 * Every error about the options, the list-level one and each row's
 * (`options.2.label`). The server already names the row in the admin's
 * language ("option 3 text", "বিকল্প ৩-এর লেখা"), so a failed save says which
 * row to fix.
 */
const optionErrors = computed<string[]>(() =>
  Object.entries(form.errors as Record<string, string | undefined>)
    .filter(([key, message]) => key.startsWith('options') && typeof message === 'string')
    .map(([, message]) => message as string),
)

function removeOption(index: number): void {
  form.options.splice(index, 1)
}

/** Exactly one correct option, enforced in the UI as well as on the server. */
function markCorrect(index: number): void {
  form.options.forEach((option, i) => {
    option.is_correct = i === index
  })
}

const organOptions = computed<UiOption[]>(() =>
  props.options.organs.map((organ) => ({ value: organ.id, label: organ.name })),
)

/**
 * The chosen organ's structures, for a spatial question's answer. Unpublished
 * ones stay pickable (a draft can be written ahead of its hotspot) but say so,
 * because publishing the question is refused until the structure is live.
 */
const structureOptions = computed<UiOption[]>(() =>
  (props.options.structures ?? [])
    .filter((structure) => structure.organId === String(form.organ_id))
    .map((structure) => ({
      value: structure.id,
      label: structure.published
        ? structure.name
        : t('admin.questions.unpublished_structure', { name: structure.name }),
    })),
)

// A structure answer belongs to one organ; switching organ clears it rather
// than submit an answer the chosen organ does not have.
watch(
  () => form.organ_id,
  () => {
    const stillValid = structureOptions.value.some(
      (option) => option.value === form.correct_structure_id,
    )
    if (!stillValid) form.correct_structure_id = null
  },
)

const typeOptions = computed<UiOption[]>(() =>
  props.options.types.map(({ value, label }) => ({ value, label })),
)

/*
 * Publication. Publishing is a POST to `questions.publish` — the one door to
 * `published`, with the answerable check on it — and withdrawing is a status
 * PATCH. Both act on the *saved* question, so they wait until the form has no
 * unsaved edits rather than publish something other than what is on screen.
 */
const page = usePage()
const publishError = computed<string | null>(() => {
  const errors = page.props.errors as Record<string, string> | undefined

  return errors?.status ?? null
})
const statusPending = ref(false)

function publish(): void {
  if (props.question === null) return
  statusPending.value = true
  router.post(
    `/admin/questions/${props.question.id}/publish`,
    {},
    { preserveScroll: true, onFinish: () => (statusPending.value = false) },
  )
}

function moveTo(status: QuestionStatus): void {
  if (props.question === null) return
  statusPending.value = true
  router.patch(
    `/admin/questions/${props.question.id}/status`,
    { status },
    { preserveScroll: true, onFinish: () => (statusPending.value = false) },
  )
}

function submit(): void {
  // Options only mean something for multiple choice. For the other types send
  // none, so a spatial question is not rejected over blank option rows.
  // The Bangla option labels follow: only keys the English tab still has.
  form.transform((data) => {
    const keys = new Set(data.type === 'mcq' ? data.options.map((option) => option.value) : [])
    const translations = Object.fromEntries(
      Object.entries(data.translations).map(([locale, values]) => {
        const labels = values.options

        if (typeof labels !== 'object') return [locale, values]

        return [
          locale,
          {
            ...values,
            options: Object.fromEntries(Object.entries(labels).filter(([key]) => keys.has(key))),
          },
        ]
      }),
    )

    return data.type === 'mcq' ? { ...data, translations } : { ...data, options: [], translations }
  })

  if (props.question === null) {
    form.post('/admin/questions')
    return
  }

  form.put(`/admin/questions/${props.question.id}`, { preserveScroll: true })
}
</script>

<template>
  <AdminPage
    :title="question === null ? t('admin.questions.new_title') : t('admin.questions.edit_title')"
  >
    <UiCard v-if="question !== null" class="mb-5 max-w-3xl" data-testid="question-publication">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex min-w-0 flex-wrap items-center gap-2">
          <span class="text-label uppercase text-[var(--color-ink-soft)]">
            {{ t('admin.common.status') }}
          </span>
          <StatusBadge :status="question.status" :label="question.statusLabel" />
          <UiBadge v-if="question.generatedByAi" tone="info" icon="sparkles" size="sm">
            {{ t('admin.common.ai_generated') }}
          </UiBadge>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <UiButton
            v-if="question.status !== 'draft'"
            variant="ghost"
            size="sm"
            icon="undo"
            :disabled="statusPending"
            @click="moveTo('draft')"
          >
            {{ t('admin.questions.move_to_draft') }}
          </UiButton>
          <UiButton
            v-if="question.status !== 'published'"
            size="sm"
            icon="check"
            sound="correct"
            :loading="statusPending"
            :disabled="form.isDirty"
            @click="publish"
          >
            {{ t('admin.common.publish') }}
          </UiButton>
        </div>
      </div>
      <p
        v-if="question.status !== 'published' && form.isDirty"
        class="mt-2 text-[0.8125rem] text-[var(--color-ink-muted)]"
      >
        {{ t('admin.questions.save_before_publishing') }}
      </p>
      <p
        v-if="publishError"
        role="alert"
        class="mt-2 flex items-start gap-1.5 text-[0.8125rem] text-[var(--color-danger-ink)]"
      >
        <Icon name="alert" class="mt-0.5 size-3.5 shrink-0" />
        {{ publishError }}
      </p>
    </UiCard>

    <UiCard padding="lg" class="max-w-3xl">
      <form class="space-y-5" novalidate @submit.prevent="submit">
        <TranslationTabs
          :translations="translations ?? []"
          :values="form.translations"
          :errors="form.errors"
          :sources="sources"
          :options="optionSources"
          id-prefix="question"
        >
          <div class="grid gap-5 sm:grid-cols-2">
            <UiSelect
              id="question-organ"
              v-model="form.organ_id"
              :label="t('admin.common.organ')"
              :placeholder="t('admin.common.choose')"
              :options="organOptions"
              required
              :error="form.errors.organ_id ?? null"
            />
            <UiSelect
              id="question-type"
              v-model="form.type"
              :label="t('admin.common.type')"
              :options="typeOptions"
              :error="form.errors.type ?? null"
            />
          </div>

          <UiTextarea
            id="question-text"
            v-model="form.question"
            :label="t('admin.questions.question')"
            :rows="3"
            required
            :error="form.errors.question ?? null"
          />

          <UiInput
            id="question-difficulty"
            v-model.number="form.difficulty"
            :label="t('admin.common.difficulty_1_5')"
            type="number"
            min="1"
            max="5"
            class="max-w-40"
            :error="form.errors.difficulty ?? null"
          />

          <section
            v-if="form.type === 'mcq'"
            class="rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface-sunk)] p-4"
            aria-labelledby="question-options-heading"
          >
            <div class="flex flex-wrap items-center justify-between gap-3">
              <h2 id="question-options-heading" class="text-ui font-semibold">
                {{ t('admin.questions.options') }}
              </h2>
              <UiButton
                variant="secondary"
                size="sm"
                icon="plus"
                :disabled="form.options.length >= 8"
                @click="addOption"
              >
                {{ t('admin.questions.add_option') }}
              </UiButton>
            </div>

            <p class="mt-1 flex items-start gap-1.5 text-[0.8125rem] text-[var(--color-ink-muted)]">
              <Icon name="lock" class="mt-0.5 size-3.5 shrink-0" />
              {{ t('admin.questions.answer_key_note') }}
            </p>

            <ul class="mt-3 space-y-2">
              <li
                v-for="(option, index) in form.options"
                :key="index"
                class="flex flex-wrap items-center gap-2 rounded-tile border bg-[var(--color-surface)] p-2 sm:flex-nowrap"
                :class="
                  option.is_correct
                    ? 'border-[var(--color-success-ink)]'
                    : 'border-[var(--color-hairline)]'
                "
              >
                <input
                  v-model="option.value"
                  type="text"
                  maxlength="32"
                  :aria-label="t('admin.questions.option_key', { position: index + 1 })"
                  :title="t('admin.questions.option_key_title')"
                  class="h-9 w-16 rounded-md border border-[var(--color-hairline-strong)] bg-[var(--color-surface)] px-2 text-center font-mono text-[0.8125rem] text-[var(--color-ink-soft)] focus:border-[var(--color-accent-strong)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent-soft)]"
                />
                <input
                  v-model="option.label"
                  type="text"
                  maxlength="500"
                  :aria-label="t('admin.questions.option_text', { position: index + 1 })"
                  :placeholder="t('admin.questions.option_placeholder')"
                  class="order-last h-9 min-w-0 basis-full rounded-md sm:order-none sm:basis-auto sm:flex-1 border border-[var(--color-hairline-strong)] bg-[var(--color-surface)] px-3 text-ui focus:border-[var(--color-accent-strong)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent-soft)]"
                />
                <label
                  class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-full px-3 text-[0.8125rem]"
                  :class="
                    option.is_correct
                      ? 'bg-[var(--color-success-soft)] font-medium text-[var(--color-success-ink)]'
                      : 'text-[var(--color-ink-soft)]'
                  "
                >
                  <input
                    type="radio"
                    :checked="option.is_correct"
                    name="correct-option"
                    class="accent-[var(--color-success-ink)]"
                    @change="markCorrect(index)"
                  />
                  {{ t('admin.questions.correct') }}
                </label>
                <UiButton
                  variant="ghost"
                  size="sm"
                  icon="trash"
                  :aria-label="t('admin.questions.remove_option', { position: index + 1 })"
                  @click="removeOption(index)"
                />
              </li>
            </ul>

            <p
              v-if="form.options.length === 0"
              class="mt-3 text-[0.8125rem] text-[var(--color-ink-muted)]"
            >
              {{ t('admin.questions.no_options') }}
            </p>

            <ul
              v-if="optionErrors.length > 0"
              role="alert"
              class="mt-2 space-y-0.5 text-[0.8125rem] text-[var(--color-danger-ink)]"
            >
              <li v-for="message in optionErrors" :key="message">{{ message }}</li>
            </ul>
          </section>

          <UiSelect
            v-if="form.type === 'spatial'"
            id="question-correct-structure"
            v-model="form.correct_structure_id"
            :label="t('admin.questions.correct_structure')"
            required
            :placeholder="
              form.organ_id ? t('admin.common.choose') : t('admin.questions.choose_organ_first')
            "
            :options="structureOptions"
            :disabled="!form.organ_id"
            :hint="t('admin.questions.correct_structure_hint')"
            :error="form.errors.correct_structure_id ?? null"
          />

          <UiTextarea
            id="question-explanation"
            v-model="form.explanation"
            :label="t('admin.common.explanation')"
            :rows="2"
            :hint="t('admin.questions.explanation_hint')"
            :error="form.errors.explanation ?? null"
          />
        </TranslationTabs>

        <div class="flex flex-wrap items-center gap-3 border-t border-[var(--color-hairline)] pt-5">
          <UiButton type="submit" icon="check" :loading="form.processing">
            {{ question === null ? t('admin.common.create') : t('admin.common.save') }}
          </UiButton>
          <UiButton href="/admin/questions" variant="ghost">
            {{ t('admin.common.cancel') }}
          </UiButton>
          <div v-if="question !== null" class="ml-auto">
            <AdminDeleteButton :href="`/admin/questions/${question.id}`" kind="question" />
          </div>
        </div>
      </form>
    </UiCard>
  </AdminPage>
</template>
