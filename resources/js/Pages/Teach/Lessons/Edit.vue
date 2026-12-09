<script setup lang="ts">
import { computed } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import AdminDeleteButton from '@/Components/Admin/AdminDeleteButton.vue'
import {
  UiButton,
  UiCard,
  UiInput,
  UiPageHeader,
  UiSelect,
  UiTextarea,
  type UiOption,
} from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AdminLesson, EnumOption, OrganOption } from '@/types/admin'

/**
 * Create and edit a class lesson (handover 44).
 *
 * The same form shape as Pages/Admin/Lessons/Edit.vue — the server validates
 * it with the admin editor's own rules — built from the shared Ui and admin
 * components, plus a status picker: a teacher publishes to their own class.
 * No Bangla tab: a class lesson is written in the teacher's language.
 */
const props = defineProps<{
  classroom: { uuid: string; name: string }
  lesson: AdminLesson | null
  options: {
    organs: OrganOption[]
    difficulties: EnumOption[]
    stepTypes: EnumOption[]
    statuses: string[]
  }
}>()

const { t, n } = useI18n()

const base = `/teach/classes/${props.classroom.uuid}/lessons`

interface StepRow {
  type: string
  title: string
  body: string
  structureSlug: string
}

function seedSteps(): StepRow[] {
  return (props.lesson?.content.steps ?? []).map((step) => ({
    type: String(step.type ?? 'explanation'),
    title: String(step.title ?? ''),
    body: String(step.body ?? ''),
    structureSlug: String(step.structureSlug ?? ''),
  }))
}

const form = useForm({
  organ_id: (props.lesson?.organ?.id ?? null) as string | null,
  slug: props.lesson?.slug ?? '',
  title: props.lesson?.title ?? '',
  description: props.lesson?.description ?? '',
  objective: props.lesson?.objective ?? '',
  difficulty: props.lesson?.difficulty ?? 'beginner',
  estimated_minutes: props.lesson?.estimatedMinutes ?? 10,
  status: props.lesson?.status ?? 'draft',
  content: { steps: seedSteps() },
})

const organOptions = computed<UiOption[]>(() =>
  props.options.organs.map((organ) => ({ value: organ.id, label: organ.name })),
)
const difficultyOptions = computed<UiOption[]>(() =>
  props.options.difficulties.map(({ value, label }) => ({ value, label })),
)
const stepTypeOptions = computed<UiOption[]>(() =>
  props.options.stepTypes.map(({ value, label }) => ({ value, label })),
)
const statusOptions = computed<UiOption[]>(() => [
  { value: 'draft', label: t('classroom.lessons.status_draft') },
  { value: 'published', label: t('classroom.lessons.status_published') },
])

function addStep(): void {
  form.content.steps.push({ type: 'explanation', title: '', body: '', structureSlug: '' })
}

function removeStep(index: number): void {
  form.content.steps.splice(index, 1)
}

function submit(): void {
  if (props.lesson === null) {
    form.post(base)
    return
  }

  form.put(`${base}/${props.lesson.slug}`, { preserveScroll: true })
}
</script>

<template>
  <Head
    :title="
      lesson === null
        ? t('classroom.lessons.new_title')
        : t('classroom.lessons.edit_title', { title: lesson.title })
    "
  />

  <UiPageHeader
    :eyebrow="classroom.name"
    :title="
      lesson === null
        ? t('classroom.lessons.new_title')
        : t('classroom.lessons.edit_title', { title: lesson.title })
    "
  />

  <UiCard padding="lg" class="max-w-4xl">
    <form class="space-y-5" novalidate @submit.prevent="submit">
      <div class="grid gap-5 sm:grid-cols-2">
        <UiSelect
          id="lesson-organ"
          v-model="form.organ_id"
          :label="t('admin.common.organ')"
          :placeholder="t('admin.common.choose')"
          :options="organOptions"
          required
          :error="form.errors.organ_id ?? null"
        />
        <UiSelect
          id="lesson-status"
          v-model="form.status"
          :label="t('classroom.lessons.status')"
          :options="statusOptions"
          :error="form.errors.status ?? null"
        />
      </div>

      <div class="grid gap-5 sm:grid-cols-2">
        <UiInput
          id="lesson-title"
          v-model="form.title"
          :label="t('admin.common.title')"
          required
          :error="form.errors.title ?? null"
        />
        <UiInput
          id="lesson-slug"
          v-model="form.slug"
          :label="t('admin.common.slug')"
          required
          class="font-mono"
          :error="form.errors.slug ?? null"
        />
      </div>

      <UiTextarea
        id="lesson-objective"
        v-model="form.objective"
        :label="t('admin.lessons.objective')"
        :rows="2"
        required
        :error="form.errors.objective ?? null"
      />
      <UiTextarea
        id="lesson-description"
        v-model="form.description"
        :label="t('admin.common.description')"
        :rows="2"
        :error="form.errors.description ?? null"
      />

      <div class="grid gap-5 sm:grid-cols-2">
        <UiSelect
          id="lesson-difficulty"
          v-model="form.difficulty"
          :label="t('admin.lessons.difficulty')"
          :options="difficultyOptions"
          :error="form.errors.difficulty ?? null"
        />
        <UiInput
          id="lesson-minutes"
          v-model.number="form.estimated_minutes"
          :label="t('admin.lessons.estimated_minutes')"
          type="number"
          min="1"
          max="240"
          :error="form.errors.estimated_minutes ?? null"
        />
      </div>

      <section
        class="rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface-sunk)] p-4"
        aria-labelledby="lesson-steps-heading"
      >
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 id="lesson-steps-heading" class="text-ui font-semibold">
            {{ t('admin.common.steps') }}
            <span class="font-normal text-[var(--color-ink-muted)]">
              ({{ n(form.content.steps.length) }})
            </span>
          </h2>
          <UiButton variant="secondary" size="sm" icon="plus" @click="addStep">
            {{ t('admin.common.add_step') }}
          </UiButton>
        </div>

        <ol class="mt-3 space-y-3">
          <li
            v-for="(step, index) in form.content.steps"
            :key="index"
            class="rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface)] p-4"
          >
            <div class="flex items-center justify-between gap-2">
              <span class="text-label uppercase text-[var(--color-ink-soft)]">
                {{ t('admin.lessons.step_number', { position: index + 1 }) }}
              </span>
              <UiButton
                variant="ghost"
                size="sm"
                icon="trash"
                :aria-label="t('admin.common.remove_step', { position: index + 1 })"
                @click="removeStep(index)"
              />
            </div>
            <div class="mt-2 grid gap-3 sm:grid-cols-[12rem_minmax(0,1fr)]">
              <UiSelect
                :id="`lesson-step-${index}-type`"
                v-model="step.type"
                :label="t('admin.common.type')"
                :options="stepTypeOptions"
              />
              <UiInput
                :id="`lesson-step-${index}-title`"
                v-model="step.title"
                :label="t('admin.common.title')"
              />
            </div>
            <div class="mt-3 space-y-3">
              <UiTextarea
                :id="`lesson-step-${index}-body`"
                v-model="step.body"
                :label="t('admin.lessons.step_body')"
                :rows="2"
              />
              <UiInput
                :id="`lesson-step-${index}-structure`"
                v-model="step.structureSlug"
                :label="t('admin.lessons.structure_slug')"
                :hint="t('admin.lessons.structure_slug_hint')"
                class="font-mono"
              />
            </div>
          </li>
        </ol>

        <p
          v-if="form.content.steps.length === 0"
          class="mt-3 text-[0.8125rem] text-[var(--color-ink-muted)]"
        >
          {{ t('admin.common.no_steps') }}
        </p>
        <p
          v-if="form.errors['content.steps']"
          class="mt-2 text-[0.8125rem] text-[var(--color-danger-ink)]"
        >
          {{ form.errors['content.steps'] }}
        </p>
      </section>

      <div class="flex flex-wrap items-center gap-3 border-t border-[var(--color-hairline)] pt-5">
        <UiButton type="submit" icon="check" :loading="form.processing">
          {{ lesson === null ? t('classroom.lessons.create') : t('classroom.lessons.save') }}
        </UiButton>
        <UiButton :href="base" variant="ghost">{{ t('classroom.lessons.cancel') }}</UiButton>
        <div v-if="lesson !== null" class="ml-auto">
          <AdminDeleteButton :href="`${base}/${lesson.slug}`" kind="lesson" />
        </div>
      </div>
    </form>
  </UiCard>
</template>
