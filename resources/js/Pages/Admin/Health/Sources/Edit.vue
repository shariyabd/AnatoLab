<script setup lang="ts">
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import { UiButton, UiCard, UiInput, UiSelect, UiTextarea, type UiOption } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { EnumOption } from '@/types/admin'
import type { AdminHealthSource } from '@/Components/Admin/Health/types'

/**
 * Add or edit a health source — handover 36.
 */
const props = defineProps<{
  source: AdminHealthSource | null
  options: { sourceTypes: EnumOption[]; trustTiers: number[] }
}>()

const { t } = useI18n()

const form = useForm({
  slug: props.source?.slug ?? '',
  title: props.source?.title ?? '',
  publisher: props.source?.publisher ?? '',
  url: props.source?.url ?? '',
  source_type: props.source?.sourceType ?? null,
  trust_tier: props.source?.trustTier ?? null,
  accessed_at: props.source?.accessedAt ?? '',
  licence_note: props.source?.licenceNote ?? '',
})

const typeOptions = computed<UiOption[]>(() =>
  props.options.sourceTypes.map(({ value }) => ({
    value,
    label: t(`health-admin.source_type.${value}`),
  })),
)

const tierOptions = computed<UiOption<number>[]>(() =>
  props.options.trustTiers.map((tier) => ({
    value: tier,
    label: t(`health-admin.sources.tier_${tier}`),
  })),
)

function submit(): void {
  if (props.source === null) {
    form.post('/admin/health/sources')
    return
  }

  form.put(`/admin/health/sources/${props.source.id}`, { preserveScroll: true })
}
</script>

<template>
  <AdminPage
    :title="
      source === null ? t('health-admin.sources.new_title') : t('health-admin.sources.edit_title')
    "
  >
    <UiCard padding="lg" class="max-w-3xl">
      <form class="space-y-5" novalidate @submit.prevent="submit">
        <UiInput
          id="source-title"
          v-model="form.title"
          :label="t('health-admin.sources.source_title')"
          required
          :error="form.errors.title ?? null"
        />
        <div class="grid gap-5 sm:grid-cols-2">
          <UiInput
            id="source-publisher"
            v-model="form.publisher"
            :label="t('health-admin.sources.publisher')"
            required
            :error="form.errors.publisher ?? null"
          />
          <UiInput
            id="source-slug"
            v-model="form.slug"
            :label="t('health-admin.sources.slug')"
            required
            class="font-mono"
            :error="form.errors.slug ?? null"
          />
        </div>
        <UiInput
          id="source-url"
          v-model="form.url"
          type="url"
          :label="t('health-admin.sources.url')"
          required
          :error="form.errors.url ?? null"
        />
        <div class="grid gap-5 sm:grid-cols-3">
          <UiSelect
            id="source-type"
            v-model="form.source_type"
            :label="t('health-admin.sources.type')"
            :placeholder="t('health-admin.common.choose')"
            :options="typeOptions"
            required
            :error="form.errors.source_type ?? null"
          />
          <UiSelect
            id="source-tier"
            v-model="form.trust_tier"
            :label="t('health-admin.sources.trust_tier')"
            :placeholder="t('health-admin.common.choose')"
            :options="tierOptions"
            required
            :error="form.errors.trust_tier ?? null"
          />
          <UiInput
            id="source-accessed"
            v-model="form.accessed_at"
            type="date"
            :label="t('health-admin.sources.accessed_at')"
            required
            :error="form.errors.accessed_at ?? null"
          />
        </div>
        <UiTextarea
          id="source-licence"
          v-model="form.licence_note"
          :label="t('health-admin.sources.licence_note')"
          :rows="2"
          :error="form.errors.licence_note ?? null"
        />
        <UiButton type="submit" icon="check" :loading="form.processing">
          {{ t('health-admin.sources.save') }}
        </UiButton>
      </form>
    </UiCard>
  </AdminPage>
</template>
