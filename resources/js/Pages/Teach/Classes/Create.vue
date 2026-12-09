<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import { UiButton, UiCard, UiInput, UiPageHeader, UiSwitch, UiTextarea } from '@/Components/Ui'
import { useI18n } from '@/i18n'

/**
 * Create a class (handover 44). The join code is generated on the server.
 */
const { t } = useI18n()

const form = useForm({ name: '', description: '', join_enabled: true })

function submit(): void {
  form.post('/teach/classes')
}
</script>

<template>
  <Head :title="t('classroom.form.create_title')" />

  <UiPageHeader :title="t('classroom.form.create_title')" :lead="t('classroom.form.create_lead')" />

  <UiCard padding="lg" class="max-w-2xl">
    <form class="space-y-5" novalidate @submit.prevent="submit">
      <UiInput
        id="class-name"
        v-model="form.name"
        :label="t('classroom.form.name')"
        required
        :error="form.errors.name ?? null"
      />
      <UiTextarea
        id="class-description"
        v-model="form.description"
        :label="t('classroom.form.description')"
        :rows="3"
        :error="form.errors.description ?? null"
      />
      <UiSwitch
        v-model="form.join_enabled"
        :label="t('classroom.form.join_enabled')"
        :description="t('classroom.form.join_enabled_hint')"
      />
      <div class="flex gap-3 border-t border-[var(--color-hairline)] pt-5">
        <UiButton type="submit" icon="check" :loading="form.processing">
          {{ t('classroom.form.create') }}
        </UiButton>
        <UiButton href="/teach" variant="ghost">{{ t('classroom.form.cancel') }}</UiButton>
      </div>
    </form>
  </UiCard>
</template>
