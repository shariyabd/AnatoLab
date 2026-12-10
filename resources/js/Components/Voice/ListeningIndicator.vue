<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'

export type IndicatorState = 'idle' | 'listening' | 'thinking' | 'speaking'

/**
 * What the voice tutor is doing — handover 23.
 *
 * Level bars follow the microphone while listening; they pulse while the
 * reply is read and sit still while the tutor thinks. Under
 * `prefers-reduced-motion` the bars are static. The state is announced
 * politely (role="status"). In a hands-free conversation it stays on screen between turns,
 * so a learner always knows the microphone is in use.
 */
const props = withDefaults(
  defineProps<{
    state?: IndicatorState
    /** Microphone loudness, 0..1 (RMS). */
    level?: number
    reducedMotion?: boolean
    /** A hands-free conversation is on: stay visible while idle. */
    conversation?: boolean
  }>(),
  { state: 'idle', level: 0, reducedMotion: false, conversation: false },
)

const { t } = useI18n()

const BARS = [0.55, 0.8, 1, 0.8, 0.55]

const visible = computed(() => props.state !== 'idle' || props.conversation)

const text = computed(() => {
  if (props.state === 'idle') return t('voice.state.conversation')

  return t(`voice.state.${props.state}`)
})

/** Speech RMS sits around 0.02–0.3; a square root spreads it across the bar. */
const loudness = computed(() => Math.min(1, Math.sqrt(Math.max(0, props.level)) * 1.6))

function barHeight(weight: number): string {
  if (props.reducedMotion || props.state !== 'listening') return `${Math.round(weight * 40)}%`

  return `${Math.round(20 + weight * loudness.value * 80)}%`
}

const animated = computed(() => !props.reducedMotion && props.state === 'speaking')
</script>

<template>
  <div
    v-if="visible"
    class="flex items-center gap-2.5 rounded-full bg-[var(--color-surface-sunk)] px-3 py-1.5 text-[0.75rem] text-[var(--color-ink-soft)]"
    :data-state="state"
    :data-reduced-motion="reducedMotion ? 'true' : 'false'"
    data-listening-indicator
  >
    <Icon
      :name="state === 'speaking' ? 'volume' : 'mic'"
      class="size-3.5 shrink-0"
      :class="state === 'listening' ? 'text-[var(--color-accent-ink)]' : ''"
    />
    <span class="flex h-4 items-end gap-0.5" aria-hidden="true" data-bars>
      <span
        v-for="(weight, index) in BARS"
        :key="index"
        class="w-1 rounded-full bg-[var(--color-accent)]"
        :class="animated ? 'animate-pulse' : ''"
        :style="{
          height: barHeight(weight),
          transition: reducedMotion ? 'none' : 'height 80ms linear',
          animationDelay: animated ? `${index * 120}ms` : undefined,
        }"
      />
    </span>
    <span role="status" data-indicator-text>{{ text }}</span>
  </div>
</template>
