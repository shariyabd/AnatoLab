<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/i18n'
import type { NarratorPersona } from '@/composables/useLearningMode'

/**
 * A narrator persona drawn procedurally in SVG — handover 24.
 *
 * No external assets. The figure is decorative; the visible caption (or the
 * `role="img"` label when `labelled`) carries the persona's name. Explorer's
 * gentle bob animation lives in modes.css and stops for reduced motion.
 */
const props = withDefaults(
  defineProps<{
    persona: NarratorPersona
    size?: number
    /** Announce the persona's name; off when a visible label sits beside it. */
    labelled?: boolean
  }>(),
  { size: 48, labelled: true },
)

const { t } = useI18n()

interface Look {
  readonly face: string
  readonly ink: string
}

const LOOKS: Record<Exclude<NarratorPersona, 'none'>, Look> = {
  heart_buddy: { face: 'var(--color-accent)', ink: 'var(--color-on-accent)' },
  lab_guide: { face: 'var(--color-info-soft)', ink: 'var(--color-info-ink)' },
  professor: { face: 'var(--color-warning-soft)', ink: 'var(--color-warning-ink)' },
}

const look = computed<Look | null>(() => (props.persona === 'none' ? null : LOOKS[props.persona]))
const name = computed(() => t(`learning-mode.narrators.${props.persona}`))
</script>

<template>
  <svg
    v-if="look"
    class="narrator-avatar"
    :data-persona="persona"
    :width="size"
    :height="size"
    viewBox="0 0 48 48"
    :role="labelled ? 'img' : undefined"
    :aria-label="labelled ? t('learning-mode.avatar_label', { name }) : undefined"
    :aria-hidden="labelled ? undefined : 'true'"
  >
    <!-- Heart Buddy: a heart-shaped face. -->
    <path
      v-if="persona === 'heart_buddy'"
      d="M24 42 C6 30 4 18 12 12 C17 8 22 10 24 15 C26 10 31 8 36 12 C44 18 42 30 24 42 Z"
      :fill="look.face"
    />
    <!-- Lab Guide: a round face with goggles. -->
    <template v-else-if="persona === 'lab_guide'">
      <circle cx="24" cy="25" r="17" :fill="look.face" :stroke="look.ink" stroke-width="2" />
      <rect
        x="12"
        y="17"
        width="24"
        height="9"
        rx="4.5"
        fill="none"
        :stroke="look.ink"
        stroke-width="2"
      />
    </template>
    <!-- The Professor: a face under a mortarboard. -->
    <template v-else>
      <circle cx="24" cy="28" r="15" :fill="look.face" :stroke="look.ink" stroke-width="2" />
      <path d="M8 12 L24 6 L40 12 L24 18 Z" :fill="look.ink" />
      <line x1="38" y1="12" x2="38" y2="20" :stroke="look.ink" stroke-width="1.5" />
    </template>

    <circle cx="19" cy="24" r="2" :fill="look.ink" />
    <circle cx="29" cy="24" r="2" :fill="look.ink" />
    <path
      d="M19 31 Q24 35 29 31"
      :stroke="look.ink"
      stroke-width="2"
      fill="none"
      stroke-linecap="round"
    />
  </svg>
</template>
