<script setup lang="ts">
import Icon from '@/Components/Atelier/Icon.vue'
import { useSound } from '@/composables/useSound'
import { useI18n } from '@/i18n'

/**
 * The global sound switch in the header — handover 18 (C7).
 *
 * A toggle button: its name is constant ("Sound effects") and its state is
 * aria-pressed, which is how assistive tech expects an on/off button to read.
 * The icon mirrors the state for everyone else.
 */
const { muted, toggleMute } = useSound()
const { t } = useI18n()
</script>

<template>
  <button
    type="button"
    class="inline-flex size-10 cursor-pointer items-center justify-center rounded-full text-[var(--color-ink-soft)] transition-[background-color,color,transform] duration-[var(--duration-quick)] hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)] active:scale-95 motion-reduce:transform-none"
    :aria-label="t('shell.sound.label')"
    :aria-pressed="muted ? 'false' : 'true'"
    :title="muted ? t('shell.sound.turn_on') : t('shell.sound.turn_off')"
    @click="toggleMute"
  >
    <Icon :name="muted ? 'volume-off' : 'volume'" class="size-[1.125rem]" />
  </button>
</template>
