<script setup lang="ts">
import { computed, useId } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import UiField from './UiField.vue'
import { controlClasses, describedBy } from './controlClasses'

/**
 * A text input with its label — handover 18 (C7).
 *
 * `v-model`. Every other attribute (`name`, `autocomplete`, `min`, …) falls
 * through to the <input>, not the wrapper. Slot `trailing` sits inside the
 * right edge (a unit, a clear button).
 */
defineOptions({ inheritAttrs: false })

const props = withDefaults(
  defineProps<{
    label?: string | null
    hint?: string | null
    error?: string | null
    type?: string
    placeholder?: string
    /** Leading Atelier icon name. */
    icon?: string | null
    id?: string | null
    required?: boolean
    disabled?: boolean
    size?: 'md' | 'lg'
  }>(),
  {
    label: null,
    hint: null,
    error: null,
    type: 'text',
    placeholder: undefined,
    icon: null,
    id: null,
    required: false,
    disabled: false,
    size: 'md',
  },
)

const model = defineModel<string | number | null>({ default: '' })

const autoId = useId()
const inputId = computed(() => props.id ?? `ui-input-${autoId}`)
</script>

<template>
  <UiField :id="inputId" :label="label" :hint="hint" :error="error" :required="required">
    <div class="relative">
      <Icon
        v-if="icon"
        :name="icon"
        class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-[var(--color-ink-muted)]"
      />
      <input
        :id="inputId"
        v-model="model"
        v-bind="$attrs"
        :type="type"
        :placeholder="placeholder"
        :required="required"
        :disabled="disabled"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="describedBy(inputId, error, hint)"
        :class="[
          controlClasses(Boolean(error)),
          size === 'lg' ? 'h-12 px-4' : 'h-10 px-3.5',
          icon ? 'pl-10' : '',
          $slots.trailing ? 'pr-11' : '',
        ]"
      />
      <div
        v-if="$slots.trailing"
        class="absolute inset-y-0 right-1.5 flex items-center text-[var(--color-ink-muted)]"
      >
        <slot name="trailing" />
      </div>
    </div>
  </UiField>
</template>
