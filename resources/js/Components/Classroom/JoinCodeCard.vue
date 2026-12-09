<script setup lang="ts">
import { ref } from 'vue'
import { UiButton, UiCard } from '@/Components/Ui'
import { useI18n } from '@/i18n'

/**
 * The class join code with copy and rotate (handover 44).
 */
withDefaults(defineProps<{ code: string; canRotate?: boolean; rotating?: boolean }>(), {
  canRotate: false,
  rotating: false,
})

const emit = defineEmits<{ rotate: [] }>()

const { t } = useI18n()
const copied = ref(false)

async function copy(code: string): Promise<void> {
  try {
    await navigator.clipboard.writeText(code)
    copied.value = true
    window.setTimeout(() => (copied.value = false), 2000)
  } catch {
    copied.value = false
  }
}
</script>

<template>
  <UiCard padding="md">
    <p class="text-label uppercase text-[var(--color-ink-soft)]">
      {{ t('classroom.show.join_code') }}
    </p>
    <p
      class="mt-2 font-mono text-[2rem] font-semibold tracking-[0.2em] text-[var(--color-ink)]"
      data-testid="join-code"
    >
      {{ code }}
    </p>
    <p class="mt-1 text-[0.8125rem] text-[var(--color-ink-muted)]">
      {{ t('classroom.show.join_code_hint') }}
    </p>
    <div class="mt-4 flex flex-wrap gap-2">
      <UiButton
        variant="secondary"
        size="sm"
        icon="copy"
        data-testid="copy-code"
        @click="copy(code)"
      >
        {{ copied ? t('classroom.show.copied') : t('classroom.show.copy') }}
      </UiButton>
      <UiButton
        v-if="canRotate"
        variant="ghost"
        size="sm"
        icon="refresh"
        :loading="rotating"
        data-testid="rotate-code"
        @click="emit('rotate')"
      >
        {{ t('classroom.show.rotate') }}
      </UiButton>
    </div>
  </UiCard>
</template>
