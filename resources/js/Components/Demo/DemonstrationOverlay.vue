<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { usePrefersReducedMotion } from '@/composables/usePrefersReducedMotion'
import type { NarrationSetting } from '@/composables/useDemonstration'
import { useI18n } from '@/i18n'
import type { DemonstrationState, DemonstrationStep } from '@/anatomy/commands/demonstration'

/**
 * The controls and caption for a "Show me" demonstration (handover 30).
 * Handovers 31 and 32 mount it unchanged.
 *
 * Display only: it shows the step it is given and emits what the student
 * pressed; the host's `useDemonstration` does the playing.
 *
 * - The caption is always visible and `aria-live="polite"`, with or without
 *   a voice.
 * - Space plays or pauses, ←/→ step, Esc exits — only while focus is inside
 *   the overlay, and never while it is in a text field.
 * - Focus moves to Play/Pause on mount and back to the opener on unmount.
 * - Under reduced motion there are no transitions.
 * - A `predict` step (handover 28's seam) shows the `predict` slot; without
 *   28 its default is the step's text as a reflective question and Continue.
 */
const props = defineProps<{
  title: string
  step: DemonstrationStep | null
  index: number
  total: number
  state: DemonstrationState
  narration: NarrationSetting
}>()

const emit = defineEmits<{
  play: []
  pause: []
  next: []
  previous: []
  exit: []
  continue: []
  'toggle-narration': []
}>()

const { t } = useI18n()
const reducedMotion = usePrefersReducedMotion()

const root = ref<HTMLElement | null>(null)
const playButton = ref<HTMLButtonElement | null>(null)
let opener: HTMLElement | null = null

const playing = computed(() => props.state === 'playing')
const waitingKind = computed<'pause' | 'predict' | null>(() => {
  if (props.state !== 'waiting' || props.step === null) return null
  return props.step.kind === 'predict' || props.step.kind === 'pause' ? props.step.kind : null
})
const stepLabel = computed(() =>
  t('show-me.overlay.step_of', { n: Math.min(props.index + 1, props.total), total: props.total }),
)
const motion = computed(() =>
  reducedMotion.value ? '' : 'transition-colors duration-[var(--duration-quick)]',
)

function togglePlay(): void {
  if (props.state === 'waiting') emit('continue')
  else if (playing.value) emit('pause')
  else emit('play')
}

function inTextField(target: EventTarget | null): boolean {
  if (!(target instanceof HTMLElement)) return false
  const tag = target.tagName
  return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || target.isContentEditable
}

function onKeydown(event: KeyboardEvent): void {
  if (event.altKey || event.ctrlKey || event.metaKey || inTextField(event.target)) return

  switch (event.key) {
    case ' ':
    case 'Spacebar':
      event.preventDefault()
      togglePlay()
      break
    case 'ArrowLeft':
      event.preventDefault()
      emit('previous')
      break
    case 'ArrowRight':
      event.preventDefault()
      emit('next')
      break
    case 'Escape':
      event.preventDefault()
      emit('exit')
      break
  }
}

onMounted(() => {
  opener = document.activeElement instanceof HTMLElement ? document.activeElement : null
  void nextTick(() => playButton.value?.focus())
})

onBeforeUnmount(() => {
  if (opener !== null && opener.isConnected && root.value?.contains(document.activeElement)) {
    opener.focus()
  } else if (opener !== null && opener.isConnected && document.activeElement === document.body) {
    opener.focus()
  }
})

const buttonClass = computed(() => [
  'inline-flex min-h-11 min-w-11 cursor-pointer items-center justify-center gap-1.5 rounded-full px-3 text-[0.8125rem] font-medium text-[var(--color-ink)] hover:bg-[var(--color-surface-sunk)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)] disabled:cursor-not-allowed disabled:opacity-50',
  motion.value,
])
</script>

<template>
  <section
    ref="root"
    role="region"
    :aria-label="t('show-me.overlay.label', { title })"
    class="absolute inset-x-2 bottom-2 z-30 mx-auto max-w-xl rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)]/95 p-3 shadow-card sm:inset-x-4 sm:bottom-4"
    :class="motion"
    data-demonstration-overlay
    @keydown="onKeydown"
  >
    <div class="flex items-center justify-between gap-2">
      <p class="min-w-0 truncate text-[0.8125rem] font-semibold text-[var(--color-ink)]">
        {{ title }}
      </p>
      <p class="shrink-0 text-[0.75rem] text-[var(--color-ink-muted)]" data-step-of>
        {{ stepLabel }}
      </p>
    </div>

    <div class="mt-2 min-h-[3rem]" aria-live="polite" data-caption>
      <template v-if="waitingKind === 'predict' && step">
        <slot name="predict" :step="step" :continue="() => emit('continue')">
          <p class="font-body text-[0.9375rem] leading-relaxed text-[var(--color-ink)] italic">
            {{ step.text }}
          </p>
          <button
            type="button"
            :class="[buttonClass, 'mt-2 bg-[var(--color-accent-soft)]']"
            data-continue
            @click="emit('continue')"
          >
            {{ t('show-me.overlay.continue') }}
          </button>
        </slot>
      </template>
      <template v-else>
        <p class="font-body text-[0.9375rem] leading-relaxed text-[var(--color-ink)]">
          {{ step?.text ?? '' }}
        </p>
        <button
          v-if="waitingKind === 'pause'"
          type="button"
          :class="[buttonClass, 'mt-2 bg-[var(--color-accent-soft)]']"
          data-continue
          @click="emit('continue')"
        >
          {{ t('show-me.overlay.continue') }}
        </button>
      </template>
    </div>

    <div class="mt-2 flex flex-wrap items-center gap-1" data-controls>
      <button
        type="button"
        :class="buttonClass"
        :aria-label="t('show-me.overlay.previous')"
        :title="t('show-me.overlay.previous')"
        data-previous
        @click="emit('previous')"
      >
        <Icon name="chevron-left" class="size-4" />
      </button>
      <button
        ref="playButton"
        type="button"
        :class="buttonClass"
        :aria-label="playing ? t('show-me.overlay.pause') : t('show-me.overlay.play')"
        :title="playing ? t('show-me.overlay.pause') : t('show-me.overlay.play')"
        data-play-pause
        @click="togglePlay"
      >
        <Icon :name="playing ? 'pause' : 'play'" class="size-4" />
      </button>
      <button
        type="button"
        :class="buttonClass"
        :aria-label="t('show-me.overlay.next')"
        :title="t('show-me.overlay.next')"
        :disabled="index >= total - 1"
        data-next
        @click="emit('next')"
      >
        <Icon name="chevron-right" class="size-4" />
      </button>

      <button
        type="button"
        :class="buttonClass"
        :aria-pressed="narration === 'on' ? 'true' : 'false'"
        :disabled="narration === 'unavailable'"
        :title="
          narration === 'unavailable'
            ? t('show-me.overlay.narration_unavailable')
            : narration === 'on'
              ? t('show-me.overlay.narration_on')
              : t('show-me.overlay.narration_off')
        "
        data-narration
        @click="emit('toggle-narration')"
      >
        <Icon :name="narration === 'on' ? 'volume' : 'volume-off'" class="size-4" />
        <span class="max-sm:sr-only">
          {{
            narration === 'unavailable'
              ? t('show-me.overlay.narration_unavailable')
              : narration === 'on'
                ? t('show-me.overlay.narration_on')
                : t('show-me.overlay.narration_off')
          }}
        </span>
      </button>

      <slot name="controls-extra" />

      <button
        type="button"
        :class="[buttonClass, 'ml-auto']"
        :aria-label="t('show-me.overlay.exit')"
        :title="t('show-me.overlay.exit')"
        data-exit
        @click="emit('exit')"
      >
        <Icon name="x-circle" class="size-4" />
      </button>
    </div>
  </section>
</template>
