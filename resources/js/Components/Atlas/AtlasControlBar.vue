<script setup lang="ts">
import { computed, useId } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiButton, UiTooltip } from '@/Components/Ui'
import { useI18n } from '@/i18n'

/**
 * The floating control bar at the foot of the stage: X-ray, skin opacity,
 * auto-rotate, reset view and fullscreen.
 *
 * Toggles carry `aria-pressed` and read as pressed through the `soft` variant.
 * Auto-rotate is hidden, not disabled, under reduced motion (the library
 * refuses it there), and fullscreen is hidden where the Fullscreen API is not
 * available (iOS Safari on a phone) — no dead buttons.
 */
const props = withDefaults(
  defineProps<{
    xray: boolean
    bodyOpacity: number
    autoRotate: boolean
    canAutoRotate?: boolean
    canFullscreen?: boolean
    fullscreen?: boolean
  }>(),
  { canAutoRotate: true, canFullscreen: false, fullscreen: false },
)

const emit = defineEmits<{
  'update:xray': [value: boolean]
  'update:bodyOpacity': [value: number]
  'update:autoRotate': [value: boolean]
  reset: []
  'toggle-fullscreen': []
}>()

const { t, n } = useI18n()

const sliderId = `atlas-opacity-${useId()}`
const opacityPercent = computed(() => Math.round(props.bodyOpacity * 100))
const opacityText = computed(() =>
  n(opacityPercent.value / 100, { style: 'percent', maximumFractionDigits: 0 }),
)

function onOpacity(event: Event): void {
  const value = Number((event.target as HTMLInputElement).value)
  emit('update:bodyOpacity', Number.isFinite(value) ? value / 100 : 1)
}
</script>

<template>
  <div
    class="absolute inset-x-0 bottom-3 z-20 flex justify-center px-3 sm:bottom-4"
    data-testid="atlas-controls"
  >
    <div
      role="toolbar"
      :aria-label="t('atlas.controls.toolbar_label')"
      class="flex max-w-full items-center gap-1 rounded-full border border-[var(--color-hairline)] bg-[color-mix(in_srgb,var(--color-surface)_90%,transparent)] p-1 shadow-[var(--shadow-lift)] backdrop-blur-md"
    >
      <UiButton
        size="sm"
        :variant="xray ? 'soft' : 'ghost'"
        icon="layers"
        :aria-pressed="xray ? 'true' : 'false'"
        data-testid="atlas-xray"
        @click="emit('update:xray', !xray)"
      >
        <span class="hidden sm:inline">{{ t('atlas.controls.xray_short') }}</span>
        <span class="sr-only sm:hidden">{{ t('atlas.controls.xray') }}</span>
      </UiButton>

      <div class="mx-1 flex items-center gap-2 px-1">
        <label :for="sliderId" class="flex items-center text-[var(--color-ink-soft)]">
          <Icon name="body" class="size-4" />
          <span class="sr-only">{{ t('atlas.controls.body_opacity') }}</span>
        </label>
        <input
          :id="sliderId"
          type="range"
          min="0"
          max="100"
          step="5"
          :value="opacityPercent"
          :aria-valuetext="opacityText"
          :title="t('atlas.controls.body_opacity_value', { percent: opacityText })"
          class="atlas-slider h-6 w-20 cursor-pointer sm:w-28"
          data-testid="atlas-opacity"
          @input="onOpacity"
        />
      </div>

      <span class="mx-0.5 h-5 w-px bg-[var(--color-hairline)]" aria-hidden="true" />

      <UiTooltip v-if="canAutoRotate" :text="t('atlas.controls.auto_rotate')">
        <UiButton
          size="sm"
          :variant="autoRotate ? 'soft' : 'ghost'"
          icon="rotate"
          :aria-label="t('atlas.controls.auto_rotate')"
          :aria-pressed="autoRotate ? 'true' : 'false'"
          data-testid="atlas-autorotate"
          @click="emit('update:autoRotate', !autoRotate)"
        />
      </UiTooltip>

      <UiTooltip :text="t('atlas.controls.reset_view')">
        <UiButton
          size="sm"
          variant="ghost"
          icon="reset"
          :aria-label="t('atlas.controls.reset_view')"
          data-testid="atlas-reset"
          @click="emit('reset')"
        />
      </UiTooltip>

      <UiTooltip
        v-if="canFullscreen"
        :text="fullscreen ? t('atlas.controls.exit_fullscreen') : t('atlas.controls.fullscreen')"
      >
        <UiButton
          size="sm"
          variant="ghost"
          :icon="fullscreen ? 'minimize' : 'maximize'"
          :aria-label="
            fullscreen ? t('atlas.controls.exit_fullscreen') : t('atlas.controls.fullscreen')
          "
          :aria-pressed="fullscreen ? 'true' : 'false'"
          data-testid="atlas-fullscreen"
          @click="emit('toggle-fullscreen')"
        />
      </UiTooltip>
    </div>
  </div>
</template>

<style scoped>
.atlas-slider {
  accent-color: var(--color-accent-strong);
}
</style>
