<script setup lang="ts">
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import AdminDeleteButton from '@/Components/Admin/AdminDeleteButton.vue'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import { UiButton, UiCard, UiInput, UiSelect, UiTextarea, type UiOption } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AdminMission, EnumOption, OrganOption } from '@/types/admin'

/**
 * Create and edit a mission, target sequence included.
 *
 * This is the only screen in the application that renders a mission's
 * `configuration`. It arrives only when `MissionPolicy::viewTargetSequence`
 * allowed it, so the field is optional on the DTO and the form seeds from an
 * empty list rather than assuming the admin area implies it (invariant 4).
 *
 * Steps name their target by **slug**, not id: that is what the server reads,
 * and slugs survive a reseed while auto-increment ids do not.
 */
const props = defineProps<{
  mission: AdminMission | null
  options: { organs: OrganOption[]; types: EnumOption[]; statuses: string[] }
}>()

const { t, n } = useI18n()

interface StepRow {
  structure_id: string
  prompt: string
  hint: string
  explanation: string
}

function seedSteps(): StepRow[] {
  const steps = props.mission?.configuration?.steps ?? []

  return steps.map((step) => ({
    structure_id: step.structure_id,
    prompt: step.prompt,
    hint: step.hint ?? '',
    explanation: step.explanation ?? '',
  }))
}

const form = useForm({
  // `null`, not '': it is UiSelect's placeholder value, so the picker says "Choose…".
  organ_id: (props.mission?.organ?.id ?? null) as string | null,
  slug: props.mission?.slug ?? '',
  title: props.mission?.title ?? '',
  description: props.mission?.description ?? '',
  type: props.mission?.type ?? props.options.types[0]?.value ?? 'trace_pathway',
  difficulty: props.mission?.difficulty ?? 1,
  configuration: { steps: seedSteps() },
})

function addStep(): void {
  form.configuration.steps.push({ structure_id: '', prompt: '', hint: '', explanation: '' })
}

function removeStep(index: number): void {
  form.configuration.steps.splice(index, 1)
}

const organOptions = computed<UiOption[]>(() =>
  props.options.organs.map((organ) => ({ value: organ.id, label: organ.name })),
)

const typeOptions = computed<UiOption[]>(() =>
  props.options.types.map(({ value, label }) => ({ value, label })),
)

function submit(): void {
  if (props.mission === null) {
    form.post('/admin/missions')
    return
  }

  form.put(`/admin/missions/${props.mission.slug}`, { preserveScroll: true })
}
</script>

<template>
  <AdminPage
    :title="
      mission === null
        ? t('admin.missions.new_title')
        : t('admin.missions.edit_title', { title: mission.localizedTitle ?? mission.title })
    "
  >
    <div
      v-if="mission !== null && mission.configuration === undefined"
      role="note"
      class="mb-5 flex max-w-4xl items-start gap-3 rounded-tile bg-[var(--color-warning-soft)] px-4 py-3 text-ui text-[var(--color-warning-ink)]"
    >
      <Icon name="lock" class="mt-0.5 size-4 shrink-0" />
      <p>{{ t('admin.missions.no_access') }}</p>
    </div>

    <UiCard padding="lg" class="max-w-4xl">
      <form class="space-y-5" novalidate @submit.prevent="submit">
        <UiSelect
          id="mission-organ"
          v-model="form.organ_id"
          :label="t('admin.common.organ')"
          :placeholder="t('admin.common.choose')"
          :options="organOptions"
          required
          :error="form.errors.organ_id ?? null"
        />

        <div class="grid gap-5 sm:grid-cols-2">
          <UiInput
            id="mission-title"
            v-model="form.title"
            :label="t('admin.common.title')"
            required
            :error="form.errors.title ?? null"
          />
          <UiInput
            id="mission-slug"
            v-model="form.slug"
            :label="t('admin.common.slug')"
            required
            class="font-mono"
            :error="form.errors.slug ?? null"
          />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
          <UiSelect
            id="mission-type"
            v-model="form.type"
            :label="t('admin.common.type')"
            :options="typeOptions"
            :error="form.errors.type ?? null"
          />
          <UiInput
            id="mission-difficulty"
            v-model.number="form.difficulty"
            :label="t('admin.common.difficulty_1_5')"
            type="number"
            min="1"
            max="5"
            :error="form.errors.difficulty ?? null"
          />
        </div>

        <UiTextarea
          id="mission-description"
          v-model="form.description"
          :label="t('admin.common.description')"
          :rows="2"
          :error="form.errors.description ?? null"
        />

        <section
          class="rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface-sunk)] p-4"
          aria-labelledby="mission-steps-heading"
        >
          <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="mission-steps-heading" class="text-ui font-semibold">
              {{ t('admin.missions.target_sequence') }}
            </h2>
            <UiButton variant="secondary" size="sm" icon="plus" @click="addStep">
              {{ t('admin.common.add_step') }}
            </UiButton>
          </div>

          <p class="mt-1 flex items-start gap-1.5 text-[0.8125rem] text-[var(--color-ink-muted)]">
            <Icon name="lock" class="mt-0.5 size-3.5 shrink-0" />
            {{ t('admin.missions.order_note') }}
          </p>

          <ol class="mt-3 space-y-3">
            <li
              v-for="(step, index) in form.configuration.steps"
              :key="index"
              class="rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface)] p-4"
            >
              <div class="flex items-center justify-between gap-2">
                <span
                  class="flex size-7 items-center justify-center rounded-full bg-[var(--color-accent-soft)] text-[0.75rem] font-semibold text-[var(--color-accent-ink)]"
                >
                  {{ n(index + 1) }}
                </span>
                <UiButton
                  variant="ghost"
                  size="sm"
                  icon="trash"
                  :aria-label="t('admin.common.remove_step', { position: index + 1 })"
                  @click="removeStep(index)"
                />
              </div>

              <div class="mt-2 grid gap-3 sm:grid-cols-[14rem_minmax(0,1fr)]">
                <UiInput
                  :id="`mission-step-${index}-structure`"
                  v-model="step.structure_id"
                  :label="t('admin.missions.structure_slug')"
                  class="font-mono"
                />
                <UiInput
                  :id="`mission-step-${index}-prompt`"
                  v-model="step.prompt"
                  :label="t('admin.missions.prompt')"
                />
              </div>
              <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <UiInput
                  :id="`mission-step-${index}-hint`"
                  v-model="step.hint"
                  :label="t('admin.missions.hint')"
                />
                <UiInput
                  :id="`mission-step-${index}-explanation`"
                  v-model="step.explanation"
                  :label="t('admin.common.explanation')"
                  :hint="t('admin.missions.explanation_hint')"
                />
              </div>
            </li>
          </ol>

          <p
            v-if="form.configuration.steps.length === 0"
            class="mt-3 text-[0.8125rem] text-[var(--color-ink-muted)]"
          >
            {{ t('admin.common.no_steps') }}
          </p>

          <p
            v-if="form.errors['configuration.steps']"
            class="mt-2 text-[0.8125rem] text-[var(--color-danger-ink)]"
          >
            {{ form.errors['configuration.steps'] }}
          </p>
        </section>

        <div class="flex flex-wrap items-center gap-3 border-t border-[var(--color-hairline)] pt-5">
          <UiButton type="submit" icon="check" :loading="form.processing">
            {{ mission === null ? t('admin.common.create_draft') : t('admin.common.save') }}
          </UiButton>
          <UiButton href="/admin/missions" variant="ghost">
            {{ t('admin.common.cancel') }}
          </UiButton>
          <div v-if="mission !== null" class="ml-auto">
            <AdminDeleteButton :href="`/admin/missions/${mission.slug}`" kind="mission" />
          </div>
        </div>
      </form>
    </UiCard>
  </AdminPage>
</template>
