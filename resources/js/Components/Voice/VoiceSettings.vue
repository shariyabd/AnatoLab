<script setup lang="ts">
import { computed, useId } from 'vue'
import { UiButton } from '@/Components/Ui'
import { controlClasses } from '@/Components/Ui/controlClasses'
import { useI18n } from '@/i18n'
import { hasKnownGender } from '@/voice/voiceCatalog'
import type { VoicePreferences } from '@/voice/preferences'
import {
  MAX_RATE,
  MIN_RATE,
  VOICE_GENDERS,
  VOICE_MODES,
  type VoiceGender,
  type VoiceMode,
  type VoiceOption,
} from '@/voice/types'

/**
 * Voice settings — handover 23.
 *
 * Voices of the page's language; the male/female filter appears only where
 * at least one voice's gender is known (the Web Speech API declares none,
 * so this is the curated name map's say). Display only: every change is
 * emitted as `update` and the host saves it.
 */
const props = withDefaults(
  defineProps<{
    /** Voices of the current language, unfiltered. */
    voices: readonly VoiceOption[]
    preferences: VoicePreferences
    recognitionSupported?: boolean
    synthesisSupported?: boolean
  }>(),
  { recognitionSupported: true, synthesisSupported: true },
)

const emit = defineEmits<{
  update: [changes: Partial<VoicePreferences>]
  close: []
}>()

const { t, n } = useI18n()
const id = useId()

const gender = computed<VoiceGender>(() => props.preferences.gender ?? 'any')
const showGender = computed(() => hasKnownGender(props.voices))
const listed = computed(() =>
  gender.value === 'any' || !showGender.value
    ? props.voices
    : props.voices.filter((voice) => voice.gender === gender.value),
)
const selected = computed(() =>
  listed.value.some((voice) => voice.id === props.preferences.voiceUri)
    ? (props.preferences.voiceUri ?? '')
    : '',
)

function onVoice(event: Event): void {
  const value = (event.target as HTMLSelectElement).value
  emit('update', { voiceUri: value === '' ? null : value })
}

function onGender(next: VoiceGender): void {
  const current = props.voices.find((voice) => voice.id === props.preferences.voiceUri)
  const keepsVoice = next === 'any' || current === undefined || current.gender === next
  emit('update', keepsVoice ? { gender: next } : { gender: next, voiceUri: null })
}

function onRate(event: Event): void {
  emit('update', { rate: Number((event.target as HTMLInputElement).value) })
}

function onMode(next: VoiceMode): void {
  emit('update', { mode: next })
}

function onAutoRead(event: Event): void {
  emit('update', { autoRead: (event.target as HTMLInputElement).checked })
}
</script>

<template>
  <div
    class="w-72 max-w-[calc(100vw-2rem)] space-y-3.5 rounded-card border border-[var(--color-hairline)] bg-[var(--color-paper)] p-4 text-ui shadow-card"
    role="dialog"
    :aria-label="t('voice.settings.title')"
    data-voice-settings-panel
    @keydown.escape.stop="emit('close')"
  >
    <div class="flex items-center justify-between gap-2">
      <h3 class="font-display text-[0.9375rem] font-semibold">{{ t('voice.settings.title') }}</h3>
      <UiButton
        variant="ghost"
        size="sm"
        icon="x"
        :aria-label="t('voice.settings.close')"
        @click="emit('close')"
      />
    </div>

    <fieldset v-if="recognitionSupported" class="space-y-1.5" data-setting="mode">
      <legend class="mb-1 text-[0.75rem] font-medium text-[var(--color-ink-muted)]">
        {{ t('voice.settings.mode') }}
      </legend>
      <label v-for="mode in VOICE_MODES" :key="mode" class="flex items-center gap-2">
        <input
          type="radio"
          :name="`voice-mode-${id}`"
          :value="mode"
          :checked="preferences.mode === mode"
          @change="onMode(mode)"
        />
        {{ t(`voice.settings.mode_${mode}`) }}
      </label>
    </fieldset>

    <template v-if="synthesisSupported">
      <fieldset v-if="showGender" class="space-y-1.5" data-setting="gender">
        <legend class="mb-1 text-[0.75rem] font-medium text-[var(--color-ink-muted)]">
          {{ t('voice.settings.gender') }}
        </legend>
        <div class="flex flex-wrap gap-3">
          <label v-for="option in VOICE_GENDERS" :key="option" class="flex items-center gap-1.5">
            <input
              type="radio"
              :name="`voice-gender-${id}`"
              :value="option"
              :checked="gender === option"
              @change="onGender(option)"
            />
            {{ t(`voice.settings.gender_${option}`) }}
          </label>
        </div>
      </fieldset>

      <div class="space-y-1.5" data-setting="voice">
        <label
          :for="`voice-select-${id}`"
          class="block text-[0.75rem] font-medium text-[var(--color-ink-muted)]"
        >
          {{ t('voice.settings.voice') }}
        </label>
        <select
          v-if="voices.length > 0"
          :id="`voice-select-${id}`"
          :value="selected"
          :class="[controlClasses(false), 'h-9 w-full px-2.5']"
          @change="onVoice"
        >
          <option value="">{{ t('voice.settings.voice_auto') }}</option>
          <option v-for="voice in listed" :key="voice.id" :value="voice.id">
            {{ voice.name }}
          </option>
        </select>
        <p v-else class="text-[0.75rem] text-[var(--color-ink-muted)]" data-no-voices>
          {{ t('voice.settings.no_voices') }}
        </p>
      </div>

      <div class="space-y-1.5" data-setting="rate">
        <label
          :for="`voice-rate-${id}`"
          class="flex justify-between text-[0.75rem] font-medium text-[var(--color-ink-muted)]"
        >
          <span>{{ t('voice.settings.rate') }}</span>
          <span>{{
            t('voice.settings.rate_value', {
              rate: n(preferences.rate, { minimumFractionDigits: 2 }),
            })
          }}</span>
        </label>
        <input
          :id="`voice-rate-${id}`"
          type="range"
          class="w-full"
          :min="MIN_RATE"
          :max="MAX_RATE"
          step="0.05"
          :value="preferences.rate"
          @change="onRate"
        />
      </div>

      <label class="flex items-center gap-2" data-setting="auto-read">
        <input type="checkbox" :checked="preferences.autoRead" @change="onAutoRead" />
        {{ t('voice.settings.auto_read') }}
      </label>
    </template>
  </div>
</template>
