<script setup lang="ts">
import { UiButton } from '@/Components/Ui'
import { useI18n } from '@/i18n'

/**
 * Offered when the student comes back to a tour in progress (handover 31):
 * Resume at the saved stop, or Start over.
 */
defineProps<{ stopTitle: string }>()

const emit = defineEmits<{ resume: []; 'start-over': [] }>()

const { t } = useI18n()
</script>

<template>
  <section
    class="rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)] p-4"
    data-tour-resume
  >
    <h2 class="font-display text-[1.125rem] font-semibold">{{ t('tours.show.resume_title') }}</h2>
    <p class="mt-1 text-[0.875rem] text-[var(--color-ink-soft)]">
      {{ t('tours.show.resume_body', { title: stopTitle }) }}
    </p>
    <div class="mt-3 flex flex-wrap gap-2">
      <UiButton icon="play" data-tour-resume-button @click="emit('resume')">
        {{ t('tours.show.resume') }}
      </UiButton>
      <UiButton variant="secondary" data-tour-start-over @click="emit('start-over')">
        {{ t('tours.show.start_over') }}
      </UiButton>
    </div>
  </section>
</template>
