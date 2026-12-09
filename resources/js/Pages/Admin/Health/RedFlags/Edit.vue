<script setup lang="ts">
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import ReviewStatusBadge from '@/Components/Admin/Health/ReviewStatusBadge.vue'
import { UiButton, UiCard, UiInput, UiSelect, UiTextarea, type UiOption } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AdminRedFlag, PickerOption } from '@/Components/Admin/Health/types'

/**
 * Edit a red flag — handover 36. Saving changes to an approved flag returns
 * it to draft; approval happens from the listing.
 */
const props = defineProps<{
  redFlag: AdminRedFlag
  bn: { label: string; description: string; action_text: string }
  options: { sources: PickerOption[]; bodySystems: PickerOption[] }
}>()

const { t } = useI18n()

const form = useForm({
  label: props.redFlag.label,
  description: props.redFlag.description,
  action_text: props.redFlag.actionText,
  body_system_id: props.redFlag.bodySystemId ?? '',
  health_source_id: props.redFlag.healthSourceId,
  regions: (props.redFlag.regions ?? []).join(', '),
  bn: { ...props.bn },
})

const systemOptions = computed<UiOption[]>(() => [
  { value: '', label: t('health-admin.red_flags.general') },
  ...props.options.bodySystems.map((system) => ({ value: system.id, label: system.label })),
])

const sourceOptions = computed<UiOption[]>(() =>
  props.options.sources.map((source) => ({ value: source.id, label: source.label })),
)

function submit(): void {
  form
    .transform((data) => ({
      ...data,
      body_system_id: data.body_system_id === '' ? null : data.body_system_id,
      regions: data.regions
        .split(',')
        .map((code) => code.trim())
        .filter((code) => code !== ''),
    }))
    .put(`/admin/health/red-flags/${props.redFlag.id}`, { preserveScroll: true })
}
</script>

<template>
  <AdminPage :title="t('health-admin.red_flags.edit_title')">
    <UiCard padding="lg" class="max-w-3xl">
      <div class="mb-5"><ReviewStatusBadge :status="redFlag.reviewStatus" /></div>
      <form class="space-y-5" novalidate @submit.prevent="submit">
        <UiInput
          id="flag-label"
          v-model="form.label"
          :label="t('health-admin.red_flags.label')"
          required
          :error="form.errors.label ?? null"
        />
        <UiTextarea
          id="flag-description"
          v-model="form.description"
          :label="t('health-admin.red_flags.description_field')"
          :rows="3"
          required
          :error="form.errors.description ?? null"
        />
        <UiTextarea
          id="flag-action"
          v-model="form.action_text"
          :label="t('health-admin.red_flags.action_text')"
          :rows="2"
          required
          :error="form.errors.action_text ?? null"
        />
        <div class="grid gap-5 sm:grid-cols-2">
          <UiSelect
            id="flag-system"
            v-model="form.body_system_id"
            :label="t('health-admin.red_flags.body_system')"
            :options="systemOptions"
            :error="form.errors.body_system_id ?? null"
          />
          <UiSelect
            id="flag-source"
            v-model="form.health_source_id"
            :label="t('health-admin.red_flags.source')"
            :options="sourceOptions"
            required
            :error="form.errors.health_source_id ?? null"
          />
        </div>
        <UiInput
          id="flag-regions"
          v-model="form.regions"
          :label="t('health-admin.edit.regions')"
          :hint="t('health-admin.edit.regions_hint')"
          :error="form.errors.regions ?? null"
        />

        <fieldset
          class="space-y-4 rounded-tile border border-[var(--color-hairline)] p-4"
          lang="bn"
        >
          <legend class="px-1 text-ui font-semibold">
            {{ t('health-admin.red_flags.bn_heading') }}
          </legend>
          <UiInput
            id="flag-label-bn"
            v-model="form.bn.label"
            :label="t('health-admin.red_flags.label')"
          />
          <UiTextarea
            id="flag-description-bn"
            v-model="form.bn.description"
            :label="t('health-admin.red_flags.description_field')"
            :rows="3"
          />
          <UiTextarea
            id="flag-action-bn"
            v-model="form.bn.action_text"
            :label="t('health-admin.red_flags.action_text')"
            :rows="2"
          />
        </fieldset>

        <p class="text-ui text-[var(--color-ink-muted)]">
          {{ t('health-admin.red_flags.save_hint') }}
        </p>
        <UiButton type="submit" icon="check" :loading="form.processing">
          {{ t('health-admin.red_flags.save') }}
        </UiButton>
      </form>
    </UiCard>
  </AdminPage>
</template>
