<script setup lang="ts">
import { computed, useId } from 'vue'
import { useI18n } from '@/i18n/useI18n'
import UiField from './UiField.vue'
import { controlClasses, describedBy } from './controlClasses'

/**
 * A multi-line text field — handover 18 (C7).
 *
 * `maxlength` also drives a live character count under the field, announced
 * politely so a screen-reader user hears it without being interrupted.
 */
defineOptions({ inheritAttrs: false })

const props = withDefaults(
  defineProps<{
    label?: string | null
    hint?: string | null
    error?: string | null
    placeholder?: string
    rows?: number
    maxlength?: number | null
    id?: string | null
    required?: boolean
    disabled?: boolean
  }>(),
  {
    label: null,
    hint: null,
    error: null,
    placeholder: undefined,
    rows: 4,
    maxlength: null,
    id: null,
    required: false,
    disabled: false,
  },
)

const model = defineModel<string>({ default: '' })

// The count in the reader's digits — Bangla under `bn` (handover 19, C3).
const { n } = useI18n()

const autoId = useId()
const textareaId = computed(() => props.id ?? `ui-textarea-${autoId}`)
</script>

<template>
  <UiField :id="textareaId" :label="label" :hint="hint" :error="error" :required="required">
    <textarea
      :id="textareaId"
      v-model="model"
      v-bind="$attrs"
      :rows="rows"
      :placeholder="placeholder"
      :maxlength="maxlength ?? undefined"
      :required="required"
      :disabled="disabled"
      :aria-invalid="error ? 'true' : undefined"
      :aria-describedby="describedBy(textareaId, error, hint)"
      :class="[controlClasses(Boolean(error)), 'resize-y px-3.5 py-2.5 leading-relaxed']"
    />
    <p
      v-if="maxlength !== null"
      class="self-end text-[0.75rem] text-[var(--color-ink-muted)] tabular-nums"
      aria-live="polite"
    >
      {{ n(model.length) }} / {{ n(maxlength) }}
    </p>
  </UiField>
</template>
