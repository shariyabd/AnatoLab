<script setup lang="ts">
import { computed, useId } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import UiField from './UiField.vue'
import { controlClasses, describedBy } from './controlClasses'
import type { UiOption } from './types'

/**
 * A native select, restyled — handover 18 (C7).
 *
 * Native on purpose: it brings the platform's own picker on phones and a
 * complete keyboard model for free. `placeholder` renders a disabled first
 * option that shows while the value is null or empty.
 */
defineOptions({ inheritAttrs: false })

const props = withDefaults(
  defineProps<{
    options: ReadonlyArray<UiOption<string | number>>
    label?: string | null
    hint?: string | null
    error?: string | null
    placeholder?: string | null
    id?: string | null
    required?: boolean
    disabled?: boolean
  }>(),
  {
    label: null,
    hint: null,
    error: null,
    placeholder: null,
    id: null,
    required: false,
    disabled: false,
  },
)

const model = defineModel<string | number | null>({ default: null })

const autoId = useId()
const selectId = computed(() => props.id ?? `ui-select-${autoId}`)
</script>

<template>
  <UiField :id="selectId" :label="label" :hint="hint" :error="error" :required="required">
    <div class="relative">
      <select
        :id="selectId"
        v-model="model"
        v-bind="$attrs"
        :required="required"
        :disabled="disabled"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="describedBy(selectId, error, hint)"
        :class="[
          controlClasses(Boolean(error)),
          'h-10 cursor-pointer appearance-none pr-10 pl-3.5',
        ]"
      >
        <option v-if="placeholder !== null" :value="null" disabled>{{ placeholder }}</option>
        <option
          v-for="option in options"
          :key="option.value"
          :value="option.value"
          :disabled="option.disabled"
        >
          {{ option.label }}
        </option>
      </select>
      <Icon
        name="chevron-down"
        class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-[var(--color-ink-muted)]"
      />
    </div>
  </UiField>
</template>
