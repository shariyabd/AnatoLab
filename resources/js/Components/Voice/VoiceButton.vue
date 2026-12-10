<script setup lang="ts">
import { computed, ref } from 'vue'
import { UiButton } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { VoiceMode } from '@/voice/types'

/**
 * The tutor's microphone button — handover 23.
 *
 * - `toggle`: a click starts listening, another stops it (`toggle`).
 * - `hold`: press and hold — pointer, touch, or the Space key — to talk;
 *   letting go sends (`press` / `release`). Clicks are ignored.
 * - `continuous`: a click starts or ends the hands-free conversation (`toggle`).
 *
 * It decides nothing about speech; the host owns listening. `data-mic` stays
 * on the element, as before handover 23.
 */
const props = withDefaults(
  defineProps<{
    mode?: VoiceMode
    /** Listening (toggle), or the conversation is on (continuous). */
    active?: boolean
    disabled?: boolean
  }>(),
  { mode: 'toggle', active: false, disabled: false },
)

const emit = defineEmits<{
  toggle: []
  press: []
  release: []
}>()

const { t } = useI18n()
const held = ref(false)

const pressed = computed(() => (props.mode === 'hold' ? held.value : props.active))

const label = computed(() => {
  if (props.mode === 'hold') return t('voice.button.hold')
  if (props.mode === 'continuous') {
    return props.active ? t('voice.button.continuous_stop') : t('voice.button.continuous_start')
  }

  return props.active ? t('voice.button.stop') : t('voice.button.start')
})

function press(): void {
  if (props.disabled || held.value) return
  held.value = true
  emit('press')
}

function release(): void {
  if (!held.value) return
  held.value = false
  emit('release')
}

function onClick(): void {
  if (props.mode === 'hold') return
  emit('toggle')
}

function onPointerDown(event: PointerEvent): void {
  if (props.mode !== 'hold' || event.button !== 0) return
  event.preventDefault()
  const target = event.currentTarget as
    (Element & { setPointerCapture?: (id: number) => void }) | null
  try {
    target?.setPointerCapture?.(event.pointerId)
  } catch {
    // Capture is a nicety: a release outside the button still arrives as pointercancel/leave.
  }
  press()
}

function onPointerEnd(): void {
  if (props.mode !== 'hold') return
  release()
}

function onKeyDown(event: KeyboardEvent): void {
  if (props.mode !== 'hold' || (event.key !== ' ' && event.code !== 'Space')) return
  event.preventDefault()
  if (event.repeat) return
  press()
}

function onKeyUp(event: KeyboardEvent): void {
  if (props.mode !== 'hold' || (event.key !== ' ' && event.code !== 'Space')) return
  event.preventDefault()
  release()
}
</script>

<template>
  <UiButton
    :variant="pressed ? 'primary' : 'secondary'"
    :icon="pressed ? 'mic-off' : 'mic'"
    :aria-pressed="pressed ? 'true' : 'false'"
    :aria-label="label"
    :title="mode === 'hold' ? t('voice.button.hold_title') : label"
    :disabled="disabled"
    :data-mode="mode"
    data-mic
    class="touch-none"
    @click="onClick"
    @pointerdown="onPointerDown"
    @pointerup="onPointerEnd"
    @pointercancel="onPointerEnd"
    @lostpointercapture="onPointerEnd"
    @keydown="onKeyDown"
    @keyup="onKeyUp"
    @blur="release"
  />
</template>
