<script setup lang="ts">
import { computed, ref } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import { SCENARIO_ORDER, SPEED_STEPS } from './livingText'
import type { LivingScenarioName } from '@/types/living'

/**
 * The top bar: what the body is doing (a radio group of eight scenarios),
 * play/pause and playback speed.
 *
 * Radio-group keyboard model: one tab stop, arrows move and select. On a
 * phone the scenarios scroll sideways rather than wrap, so the bar stays one
 * row over the canvas.
 */
const props = defineProps<{
  scenario: LivingScenarioName
  playing: boolean
  speed: number
  compact?: boolean
}>()

const emit = defineEmits<{
  'update:scenario': [scenario: LivingScenarioName]
  toggle: []
  'update:speed': [speed: number]
}>()

const { t, n } = useI18n()
const buttons = ref<HTMLButtonElement[]>([])

const speedIndex = computed(() => {
  const exact = SPEED_STEPS.indexOf(props.speed)
  if (exact !== -1) return exact
  // Nearest step for a speed set elsewhere.
  let best = 0
  SPEED_STEPS.forEach((step, index) => {
    if (Math.abs(step - props.speed) < Math.abs(SPEED_STEPS[best]! - props.speed)) best = index
  })
  return best
})

function select(index: number): void {
  const scenario = SCENARIO_ORDER[index]
  if (scenario === undefined) return
  emit('update:scenario', scenario)
  buttons.value[index]?.focus()
}

function onKeydown(event: KeyboardEvent, index: number): void {
  const last = SCENARIO_ORDER.length - 1
  let next: number | null = null
  if (event.key === 'ArrowRight' || event.key === 'ArrowDown') next = index === last ? 0 : index + 1
  else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp')
    next = index === 0 ? last : index - 1
  else if (event.key === 'Home') next = 0
  else if (event.key === 'End') next = last
  if (next === null) return
  event.preventDefault()
  select(next)
}

function stepSpeed(delta: number): void {
  const next = SPEED_STEPS[Math.min(SPEED_STEPS.length - 1, Math.max(0, speedIndex.value + delta))]
  if (next !== undefined) emit('update:speed', next)
}
</script>

<template>
  <div
    class="living-glass flex min-w-0 items-center gap-1.5 rounded-full p-1.5"
    data-testid="living-scenario-bar"
  >
    <button
      type="button"
      class="living-play flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-full"
      :aria-label="playing ? t('living.controls.pause') : t('living.controls.play')"
      :aria-pressed="playing ? 'true' : 'false'"
      data-testid="living-play"
      @click="emit('toggle')"
    >
      <Icon :name="playing ? 'pause' : 'play'" class="size-[1.1rem]" :weight="2" />
    </button>

    <div
      role="radiogroup"
      :aria-label="t('living.scenario.label')"
      class="living-scroll flex min-w-0 flex-1 items-center gap-0.5 overflow-x-auto p-[3px]"
      :class="{ 'living-scenarios--compact': compact }"
    >
      <button
        v-for="(key, index) in SCENARIO_ORDER"
        :key="key"
        ref="buttons"
        type="button"
        role="radio"
        :aria-checked="scenario === key ? 'true' : 'false'"
        :tabindex="scenario === key ? 0 : -1"
        class="living-scenario shrink-0 cursor-pointer rounded-full px-3 py-2 text-[0.8125rem] font-medium whitespace-nowrap"
        :class="{ 'is-active': scenario === key }"
        :data-testid="`living-scenario-${key}`"
        @click="select(index)"
        @keydown="onKeydown($event, index)"
      >
        {{ t(`living.scenario.${key}`) }}
      </button>
    </div>

    <div
      v-if="!compact"
      class="flex shrink-0 items-center gap-0.5 border-l border-[var(--lab-line)] pl-1.5"
      role="group"
      :aria-label="t('living.controls.speed')"
    >
      <button
        type="button"
        class="living-icon-button"
        :aria-label="t('living.controls.speed_slower')"
        :disabled="speedIndex === 0"
        data-testid="living-speed-down"
        @click="stepSpeed(-1)"
      >
        <Icon name="minus" class="size-4" />
      </button>
      <output
        class="w-11 text-center text-[0.8125rem] font-semibold tabular-nums"
        aria-live="polite"
        data-testid="living-speed"
      >
        {{ t('living.controls.speed_value', { speed: n(speed) }) }}
      </output>
      <button
        type="button"
        class="living-icon-button"
        :aria-label="t('living.controls.speed_faster')"
        :disabled="speedIndex === SPEED_STEPS.length - 1"
        data-testid="living-speed-up"
        @click="stepSpeed(1)"
      >
        <Icon name="plus" class="size-4" />
      </button>
    </div>
  </div>
</template>

<style scoped>
.living-play {
  background: var(--lab-accent-strong);
  color: #fff;
  box-shadow: 0 6px 16px -6px rgb(227 112 90 / 0.8);
  transition:
    transform 120ms ease,
    background 120ms ease;
}
.living-play:hover {
  background: var(--lab-accent);
}
.living-play:active {
  transform: scale(0.95);
}

.living-scenario {
  color: var(--lab-ink-soft);
  transition:
    background 140ms ease,
    color 140ms ease;
}
.living-scenario:hover {
  background: rgb(255 236 222 / 0.08);
  color: var(--lab-ink);
}
.living-scenario.is-active {
  background: var(--lab-ink);
  color: #221b17;
  box-shadow: 0 4px 14px -6px rgb(0 0 0 / 0.6);
}

/* On a phone the row scrolls: fade its trailing edge so a cut-off scenario
   reads as "more this way", and pad the end so the last one scrolls clear. */
.living-scenarios--compact {
  padding-right: 1.5rem;
  mask-image: linear-gradient(to right, #000 calc(100% - 1.75rem), transparent);
}

.living-icon-button {
  display: flex;
  width: 2rem;
  height: 2rem;
  align-items: center;
  justify-content: center;
  border-radius: 999px;
  color: var(--lab-ink-soft);
  cursor: pointer;
}
.living-icon-button:hover:not(:disabled) {
  background: rgb(255 236 222 / 0.08);
  color: var(--lab-ink);
}
.living-icon-button:disabled {
  opacity: 0.35;
  cursor: default;
}
</style>
