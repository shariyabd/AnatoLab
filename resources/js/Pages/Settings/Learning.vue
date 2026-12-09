<script setup lang="ts">
import { ref, useId } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import ModePicker from '@/Components/Learning/ModePicker.vue'
import NarratorAvatar from '@/Components/Learning/NarratorAvatar.vue'
import { UiButton, UiCard, UiPageHeader } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { LearningMode, NarratorPersona } from '@/composables/useLearningMode'
import { playCue } from '@/lib/sound'

/**
 * Learning-mode settings — handover 24.
 *
 * Saving is an Inertia PUT that redirects back, so the shared `learningMode`
 * prop reloads and the layout's `data-learning-mode` switches in place —
 * no full page reload.
 */
const props = defineProps<{
  current: { mode: LearningMode; narrator: NarratorPersona; explicit: boolean }
  modes: LearningMode[]
  narrators: NarratorPersona[]
}>()

const { t } = useI18n()
const narratorName = `narrator-${useId()}`

const form = useForm({
  learning_mode: props.current.mode,
  narrator: props.current.narrator,
})

const saved = ref(false)

function submit(): void {
  saved.value = false
  form.put('/settings/learning', {
    preserveScroll: true,
    onSuccess: () => {
      saved.value = true
      playCue('complete')
    },
  })
}
</script>

<template>
  <Head :title="t('learning-mode.meta_title')" />

  <UiPageHeader :title="t('learning-mode.title')" :lead="t('learning-mode.lead')" />

  <form class="mt-6 space-y-6" novalidate @submit.prevent="submit">
    <UiCard>
      <ModePicker v-model="form.learning_mode" :legend="t('learning-mode.mode_legend')" />
      <p v-if="!current.explicit" class="mt-3 text-ui text-[var(--color-ink-soft)]">
        {{ t('learning-mode.following_level') }}
      </p>
      <p v-if="form.errors.learning_mode" class="mt-2 text-ui text-[var(--color-danger-ink)]">
        {{ form.errors.learning_mode }}
      </p>
    </UiCard>

    <UiCard>
      <fieldset :aria-describedby="`${narratorName}-hint`">
        <legend class="text-label uppercase text-[var(--color-ink-soft)]">
          {{ t('learning-mode.narrator_legend') }}
        </legend>
        <p :id="`${narratorName}-hint`" class="mt-1 text-ui text-[var(--color-ink-soft)]">
          {{ t('learning-mode.narrator_hint') }}
        </p>

        <div class="mt-3 grid gap-2 sm:grid-cols-4">
          <label
            v-for="persona in narrators"
            :key="persona"
            class="flex cursor-pointer items-center gap-3 rounded-tile border-2 bg-[var(--color-surface)] p-3 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[var(--color-accent-strong)]"
            :class="
              form.narrator === persona
                ? 'border-[var(--color-accent-strong)]'
                : 'border-[var(--color-hairline-strong)] hover:border-[var(--color-ink-muted)]'
            "
          >
            <input
              v-model="form.narrator"
              type="radio"
              class="sr-only"
              :name="narratorName"
              :value="persona"
            />
            <NarratorAvatar :persona="persona" :size="36" :labelled="false" />
            <span class="text-ui font-medium text-[var(--color-ink)]">
              {{ t(`learning-mode.narrators.${persona}`) }}
            </span>
          </label>
        </div>
      </fieldset>
      <p v-if="form.errors.narrator" class="mt-2 text-ui text-[var(--color-danger-ink)]">
        {{ form.errors.narrator }}
      </p>
    </UiCard>

    <div class="flex items-center gap-4">
      <UiButton type="submit" :loading="form.processing">
        {{ form.processing ? t('learning-mode.saving') : t('learning-mode.save') }}
      </UiButton>
      <p role="status" class="text-ui text-[var(--color-success-ink)]">
        <template v-if="saved">{{ t('learning-mode.saved') }}</template>
      </p>
    </div>
  </form>
</template>
