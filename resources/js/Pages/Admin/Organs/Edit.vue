<script setup lang="ts">
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import TranslationTabs from '@/Components/Admin/TranslationTabs.vue'
import { seedTranslations } from '@/Components/Admin/translations'
import { UiButton, UiCard, UiInput, UiSelect, UiTextarea, type UiOption } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AdminOrgan, ContentTranslation, OrganOption } from '@/types/admin'

/**
 * Create and edit an organ. One component for both, because the fields are
 * identical and two would drift.
 *
 * `status` is absent by design — publishing has its own route and its own
 * policy ability.
 *
 * The Bangla tab (handover 19, C4) edits the organ's translated text fields;
 * English stays the base columns this form has always written.
 */
const props = defineProps<{
  organ: AdminOrgan | null
  options: {
    bodySystems: OrganOption[]
    modelFormats: string[]
    statuses: string[]
  }
  translations?: ContentTranslation[]
}>()

const { t } = useI18n()

const form = useForm({
  body_system_id: props.organ?.bodySystemId ?? '',
  slug: props.organ?.slug ?? '',
  name: props.organ?.name ?? '',
  scientific_name: props.organ?.scientificName ?? '',
  description: props.organ?.description ?? '',
  model_path: props.organ?.modelPath ?? '',
  model_format: props.organ?.modelFormat ?? props.options.modelFormats[0] ?? 'glb',
  thumbnail_path: props.organ?.thumbnailPath ?? '',
  accent_color: props.organ?.accentColor ?? '#e11d48',
  translations: seedTranslations(props.translations),
})

/** What the Bangla tab shows as "English" — live, as typed here. */
const sources = computed(() => ({ name: form.name, description: form.description }))

const systemOptions = computed<UiOption[]>(() =>
  props.options.bodySystems.map((system) => ({ value: system.id, label: system.name })),
)

const formatOptions = computed<UiOption[]>(() =>
  props.options.modelFormats.map((format) => ({ value: format, label: format })),
)

function submit(): void {
  if (props.organ === null) {
    form.post('/admin/organs')
    return
  }

  form.put(`/admin/organs/${props.organ.slug}`, { preserveScroll: true })
}
</script>

<template>
  <AdminPage
    :title="
      organ === null
        ? t('admin.organs.new_title')
        : t('admin.organs.edit_title', { name: organ.localizedName ?? organ.name })
    "
  >
    <template v-if="organ !== null" #actions>
      <UiButton :href="`/admin/organs/${organ.slug}/author`" variant="secondary" icon="crosshair">
        {{ t('admin.organs.author_hotspots') }}
      </UiButton>
    </template>

    <UiCard padding="lg" class="max-w-3xl">
      <form class="space-y-5" novalidate @submit.prevent="submit">
        <TranslationTabs
          :translations="translations ?? []"
          :values="form.translations"
          :errors="form.errors"
          :sources="sources"
          id-prefix="organ"
        >
          <UiSelect
            id="organ-body-system"
            v-model="form.body_system_id"
            :label="t('admin.organs.body_system')"
            :placeholder="t('admin.common.choose')"
            :options="systemOptions"
            required
            :error="form.errors.body_system_id ?? null"
          />

          <div class="grid gap-5 sm:grid-cols-2">
            <UiInput
              id="organ-name"
              v-model="form.name"
              :label="t('admin.common.name')"
              required
              :error="form.errors.name ?? null"
            />
            <UiInput
              id="organ-slug"
              v-model="form.slug"
              :label="t('admin.common.slug')"
              required
              class="font-mono"
              :error="form.errors.slug ?? null"
            />
          </div>

          <UiInput
            id="organ-scientific-name"
            v-model="form.scientific_name"
            :label="t('admin.organs.scientific_name')"
            :error="form.errors.scientific_name ?? null"
          />

          <UiTextarea
            id="organ-description"
            v-model="form.description"
            :label="t('admin.common.description')"
            :rows="3"
            :error="form.errors.description ?? null"
          />

          <div class="grid gap-5 sm:grid-cols-2">
            <UiInput
              id="organ-model-path"
              v-model="form.model_path"
              :label="t('admin.organs.model_path')"
              required
              class="font-mono"
              :error="form.errors.model_path ?? null"
            />
            <UiSelect
              id="organ-model-format"
              v-model="form.model_format"
              :label="t('admin.organs.model_format')"
              :options="formatOptions"
              :error="form.errors.model_format ?? null"
            />
          </div>

          <div class="grid gap-5 sm:grid-cols-2">
            <UiInput
              id="organ-thumbnail-path"
              v-model="form.thumbnail_path"
              :label="t('admin.organs.thumbnail_path')"
              class="font-mono"
              :error="form.errors.thumbnail_path ?? null"
            />
            <UiInput
              id="organ-accent-color"
              v-model="form.accent_color"
              :label="t('admin.organs.accent_colour')"
              required
              class="font-mono"
              :error="form.errors.accent_color ?? null"
            >
              <template #trailing>
                <span
                  class="mr-1.5 size-6 rounded-full border border-[var(--color-hairline)]"
                  :style="{ backgroundColor: form.accent_color }"
                  aria-hidden="true"
                />
              </template>
            </UiInput>
          </div>
        </TranslationTabs>

        <div class="flex flex-wrap items-center gap-3 border-t border-[var(--color-hairline)] pt-5">
          <UiButton type="submit" icon="check" :loading="form.processing">
            {{ organ === null ? t('admin.common.create_draft') : t('admin.common.save') }}
          </UiButton>
          <UiButton href="/admin/organs" variant="ghost">{{ t('admin.common.cancel') }}</UiButton>
        </div>
      </form>
    </UiCard>
  </AdminPage>
</template>
