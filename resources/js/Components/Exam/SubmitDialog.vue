<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiButton, UiModal } from '@/Components/Ui'
import { useI18n } from '@/i18n'

/**
 * "Are you sure?" — with the numbers that make the question answerable.
 *
 * Unanswered and flagged counts are listed so a student does not submit with
 * five blanks they forgot about. Not dismissible by the backdrop: a stray
 * click should neither submit nor lose the dialog's information.
 */
const props = defineProps<{
  total: number
  answered: number
  flagged: number
  submitting: boolean
  practice: boolean
  error?: string | null
}>()

const open = defineModel<boolean>('open', { required: true })
const emit = defineEmits<{ confirm: [] }>()

const { t, n } = useI18n()

const unanswered = computed(() => props.total - props.answered)
</script>

<template>
  <UiModal
    v-model:open="open"
    :title="practice ? t('exams.submit.practice_title') : t('exams.submit.exam_title')"
    :description="practice ? t('exams.submit.practice_body') : t('exams.submit.exam_body')"
    size="sm"
    :dismissible="false"
  >
    <ul class="grid gap-2.5" role="list">
      <li
        class="flex items-center justify-between rounded-tile bg-[var(--color-surface-sunk)] px-4 py-3"
      >
        <span class="inline-flex items-center gap-2 text-ui"
          ><Icon name="check-circle" class="size-4 text-[var(--color-success-ink)]" />{{
            t('exams.submit.answered')
          }}</span
        >
        <strong class="tabular-nums">{{
          t('exams.submit.answered_value', { answered, total })
        }}</strong>
      </li>
      <li
        class="flex items-center justify-between rounded-tile px-4 py-3"
        :class="
          unanswered > 0
            ? 'bg-[var(--color-danger-soft)] text-[var(--color-danger-ink)]'
            : 'bg-[var(--color-surface-sunk)]'
        "
      >
        <span class="inline-flex items-center gap-2 text-ui"
          ><Icon name="alert" class="size-4" />{{ t('exams.submit.unanswered') }}</span
        >
        <strong class="tabular-nums">{{ n(unanswered) }}</strong>
      </li>
      <li
        class="flex items-center justify-between rounded-tile px-4 py-3"
        :class="
          flagged > 0
            ? 'bg-[var(--color-warning-soft)] text-[var(--color-warning-ink)]'
            : 'bg-[var(--color-surface-sunk)]'
        "
      >
        <span class="inline-flex items-center gap-2 text-ui"
          ><Icon name="flag" class="size-4" />{{ t('exams.submit.flagged') }}</span
        >
        <strong class="tabular-nums">{{ n(flagged) }}</strong>
      </li>
    </ul>
    <p
      v-if="error"
      role="alert"
      class="mt-4 rounded-tile bg-[var(--color-danger-soft)] px-4 py-3 text-ui text-[var(--color-danger-ink)]"
    >
      {{ error }}
    </p>
    <p v-if="unanswered > 0" class="mt-4 text-[0.8125rem] text-[var(--color-ink-soft)]">
      {{ t('exams.submit.zero_note') }}
    </p>

    <template #footer="{ close }">
      <UiButton variant="secondary" :disabled="submitting" @click="close">{{
        t('exams.submit.keep_working')
      }}</UiButton>
      <UiButton icon="send" :loading="submitting" sound="whoosh" @click="emit('confirm')">
        {{ practice ? t('exams.submit.finish') : t('exams.submit.submit') }}
      </UiButton>
    </template>
  </UiModal>
</template>
