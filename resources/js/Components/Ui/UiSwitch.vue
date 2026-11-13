<script setup lang="ts">
import { computed, useId } from 'vue'

/**
 * An on/off switch — handover 18 (C7).
 *
 * A <button role="switch"> rather than a styled checkbox: the state is read as
 * "on"/"off", Space and Enter both toggle, and the whole row (label included)
 * is the hit target. The "on" track is accent-strong, so the thumb edge stays
 * above 3:1 against it (SC 1.4.11).
 */
const props = withDefaults(
  defineProps<{
    label?: string | null
    description?: string | null
    disabled?: boolean
    size?: 'sm' | 'md'
  }>(),
  { label: null, description: null, disabled: false, size: 'md' },
)

const model = defineModel<boolean>({ default: false })

const id = `ui-switch-${useId()}`

const track = computed(() => (props.size === 'sm' ? 'h-5 w-9' : 'h-6 w-11'))
const thumb = computed(() => (props.size === 'sm' ? 'size-4' : 'size-5'))
const travel = computed(() => (props.size === 'sm' ? 'translate-x-4' : 'translate-x-5'))

function toggle(): void {
  if (!props.disabled) model.value = !model.value
}
</script>

<template>
  <div class="flex items-start gap-3" :class="disabled ? 'opacity-55' : ''">
    <button
      :id="id"
      type="button"
      role="switch"
      :aria-checked="model ? 'true' : 'false'"
      :aria-labelledby="label ? `${id}-label` : undefined"
      :aria-describedby="description ? `${id}-description` : undefined"
      :disabled="disabled"
      class="relative mt-0.5 inline-flex shrink-0 cursor-pointer items-center rounded-full p-0.5 transition-colors duration-[var(--duration-base)] ease-[var(--ease-atelier)] disabled:cursor-not-allowed"
      :class="[
        track,
        model
          ? 'bg-[var(--color-accent-strong)]'
          : 'bg-[var(--color-hairline-strong)] hover:bg-[var(--color-ink-muted)]',
      ]"
      @click="toggle"
    >
      <span
        class="rounded-full bg-[var(--color-surface)] shadow-[0_1px_3px_rgb(42_35_32/0.25)] transition-transform duration-[var(--duration-base)] ease-[var(--ease-atelier)]"
        :class="[thumb, model ? travel : 'translate-x-0']"
        aria-hidden="true"
      />
    </button>

    <div v-if="label || description || $slots.default" class="min-w-0">
      <label
        v-if="label"
        :id="`${id}-label`"
        :for="id"
        class="block cursor-pointer text-ui font-medium text-[var(--color-ink)]"
      >
        {{ label }}
      </label>
      <p
        v-if="description"
        :id="`${id}-description`"
        class="text-[0.8125rem] text-[var(--color-ink-muted)]"
      >
        {{ description }}
      </p>
      <slot />
    </div>
  </div>
</template>
