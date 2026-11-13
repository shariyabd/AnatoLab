<script setup lang="ts">
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AdminDeleteButton from '@/Components/Admin/AdminDeleteButton.vue'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import TranslationTabs from '@/Components/Admin/TranslationTabs.vue'
import { seedTranslations } from '@/Components/Admin/translations'
import { UiButton, UiCard, UiInput, UiSelect, UiTextarea, type UiOption } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AdminLesson, ContentTranslation, EnumOption, OrganOption } from '@/types/admin'

/**
 * Create and edit a lesson.
 *
 * `content.steps` is edited as a repeating list rather than raw JSON: the
 * server validates each step's shape, and a textarea of JSON turns a typo into
 * a validation error nobody can locate.
 *
 * The Bangla tab (handover 19, C4) edits the translated title, objective and
 * description. Step text stays with the content seeders: it is JSON, and a
 * per-step translation editor is a larger tool than this form.
 */
const props = defineProps<{
  lesson: AdminLesson | null
  options: {
    organs: OrganOption[]
    difficulties: EnumOption[]
    stepTypes: EnumOption[]
    statuses: string[]
  }
  translations?: ContentTranslation[]
}>()

const { t, n } = useI18n()

interface StepRow {
  type: string
  title: string
  body: string
  structureSlug: string
}

function seedSteps(): StepRow[] {
  const steps = props.lesson?.content.steps ?? []

  return steps.map((step) => ({
    type: String(step.type ?? 'explanation'),
    title: String(step.title ?? ''),
    body: String(step.body ?? ''),
    structureSlug: String(step.structureSlug ?? ''),
  }))
}

const form = useForm({
  // `null`, not '': it is UiSelect's placeholder value, so the picker says "Choose…".
  organ_id: (props.lesson?.organ?.id ?? null) as string | null,
  slug: props.lesson?.slug ?? '',
  title: props.lesson?.title ?? '',
  description: props.lesson?.description ?? '',
  objective: props.lesson?.objective ?? '',
  difficulty: props.lesson?.difficulty ?? 'beginner',
  estimated_minutes: props.lesson?.estimatedMinutes ?? 10,
  content: { steps: seedSteps() },
  translations: seedTranslations(props.translations),
})

const sources = computed(() => ({
  title: form.title,
  objective: form.objective,
  description: form.description,
}))

function addStep(): void {
  form.content.steps.push({ type: 'explanation', title: '', body: '', structureSlug: '' })
}

function removeStep(index: number): void {
  form.content.steps.splice(index, 1)
}

const organOptions = computed<UiOption[]>(() =>
  props.options.organs.map((organ) => ({ value: organ.id, label: organ.name })),
)

const difficultyOptions = computed<UiOption[]>(() =>
  props.options.difficulties.map(({ value, label }) => ({ value, label })),
)

const stepTypeOptions = computed<UiOption[]>(() =>
  props.options.stepTypes.map(({ value, label }) => ({ value, label })),
)

function submit(): void {
  if (props.lesson === null) {
    form.post('/admin/lessons')
    return
  }

  form.put(`/admin/lessons/${props.lesson.slug}`, { preserveScroll: true })
}
</script>

<template>
  <AdminPage
    :title="
      lesson === null
        ? t('admin.lessons.new_title')
        : t('admin.lessons.edit_title', { title: lesson.localizedTitle ?? lesson.title })
    "
  >
    <UiCard padding="lg" class="max-w-4xl">
      <form class="space-y-5" novalidate @submit.prevent="submit">
        <TranslationTabs
          :translations="translations ?? []"
          :values="form.translations"
          :errors="form.errors"
          :sources="sources"
          id-prefix="lesson"
        >
          <UiSelect
            id="lesson-organ"
            v-model="form.organ_id"
            :label="t('admin.common.organ')"
            :placeholder="t('admin.common.choose')"
            :options="organOptions"
            required
            :error="form.errors.organ_id ?? null"
          />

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
        </TranslationTabs>

        <div class="flex flex-wrap items-center gap-3 border-t border-[var(--color-hairline)] pt-5">
          <UiButton type="submit" icon="check" :loading="form.processing">
            {{ lesson === null ? t('admin.common.create_draft') : t('admin.common.save') }}
          </UiButton>
          <UiButton href="/admin/lessons" variant="ghost">{{ t('admin.common.cancel') }}</UiButton>
          <div v-if="lesson !== null" class="ml-auto">
            <AdminDeleteButton :href="`/admin/lessons/${lesson.slug}`" kind="lesson" />
          </div>
        </div>
      </form>
    </UiCard>
  </AdminPage>
</template>
