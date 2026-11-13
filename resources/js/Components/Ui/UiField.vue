<script setup lang="ts">
/**
 * Label, hint and error around a form control — handover 18 (C7).
 *
 * Internal to UiInput, UiSelect and UiTextarea (not exported from the barrel),
 * so the three agree on spacing, the error colour and the ids that
 * `aria-describedby` points at.
 */
defineProps<{
  id: string
  label?: string | null
  hint?: string | null
  error?: string | null
  required?: boolean
}>()
</script>

<template>
  <div class="flex flex-col gap-1.5">
    <label v-if="label" :for="id" class="text-ui font-medium text-[var(--color-ink)]">
      {{ label }}
      <span v-if="required" class="text-[var(--color-danger-ink)]" aria-hidden="true">*</span>
    </label>

    <slot />

    <p v-if="error" :id="`${id}-error`" class="text-[0.8125rem] text-[var(--color-danger-ink)]">
      {{ error }}
    </p>
    <p v-else-if="hint" :id="`${id}-hint`" class="text-[0.8125rem] text-[var(--color-ink-muted)]">
      {{ hint }}
    </p>
  </div>
</template>
