<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import LivingTrace from './LivingTrace.vue'
import { bladderState, glucoseBand } from './livingText'
import type { LivingVitals } from '@/types/living'

/**
 * Live vital signs: heart rate over an ECG-style trace, breathing rate over a
 * breath wave, then blood pressure, SpO₂, glucose, temperature, the digestion
 * phase and the bladder.
 *
 * Numbers update with the ~4 Hz vitals snapshot and are printed with `n()`,
 * so Bangla readers see Bangla digits. The numeric region is not a live
 * region: four announcements a second would drown a screen reader; the event
 * feed carries the moments worth announcing.
 */
const props = withDefaults(
  defineProps<{
    vitals: LivingVitals | null
    playing: boolean
    speed?: number
    lowPower?: boolean
  }>(),
  { speed: 1, lowPower: false },
)

const { t, n } = useI18n()

const v = computed(() => props.vitals)
const whole = (value: number | undefined): string =>
  value === undefined ? '–' : n(Math.round(value))
const oneDecimal = (value: number | undefined): string =>
  value === undefined ? '–' : n(value, { minimumFractionDigits: 1, maximumFractionDigits: 1 })

const bladder = computed(() => bladderState(v.value?.bladderVolume ?? 0))
const bladderPercent = computed(() =>
  Math.min(100, Math.max(0, ((v.value?.bladderVolume ?? 0) / 500) * 100)),
)
const glucose = computed(() => glucoseBand(v.value?.glucose ?? 90))
const digestionPercent = computed(() => {
  const phase = v.value?.digestionPhase ?? 'none'
  const order = ['chewing', 'swallowing', 'stomach', 'smallIntestine', 'absorption']
  const index = order.indexOf(phase)
  if (index === -1) return 0
  return ((index + (v.value?.digestionProgress ?? 0)) / order.length) * 100
})
const depth = computed(() => Math.sqrt(Math.max(250, v.value?.tidalVolume ?? 500) / 500))
</script>

<template>
  <div class="flex flex-col gap-2" data-testid="living-vitals">
    <div class="flex items-center justify-between">
      <h2 class="living-eyebrow">{{ t('living.vitals.title') }}</h2>
      <span
        class="flex items-center gap-1.5 text-[0.6875rem] font-semibold tracking-wide text-[var(--lab-muted)]"
      >
        <span
          class="size-1.5 rounded-full"
          :class="playing ? 'living-live bg-[var(--lab-heart)]' : 'bg-[var(--lab-muted)]'"
          aria-hidden="true"
        />
        {{ playing ? t('living.vitals.live') : t('living.controls.paused_badge') }}
      </span>
    </div>

    <!-- Heart rate + trace -->
    <div class="living-vital living-vital--hero" data-testid="living-vital-heart">
      <div class="flex items-baseline justify-between gap-2">
        <span class="flex items-center gap-1.5 text-[0.8125rem] text-[var(--lab-ink-soft)]">
          <Icon name="heart-pulse" class="size-4 text-[var(--lab-heart)]" />
          {{ t('living.vitals.heart_rate') }}
        </span>
        <span class="text-[0.6875rem] text-[var(--lab-muted)] tabular-nums">
          {{ t('living.vitals.cardiac_output', { output: oneDecimal(v?.cardiacOutput) }) }}
        </span>
      </div>
      <div class="flex items-end gap-3">
        <p class="living-number text-[var(--lab-heart)]">
          <span data-testid="living-heart-rate">{{ whole(v?.heartRate) }}</span>
          <span class="living-unit">{{ t('living.vitals.bpm') }}</span>
        </p>
        <div class="h-10 min-w-0 flex-1">
          <LivingTrace
            kind="ecg"
            :rate="v?.heartRate ?? 70"
            :phase="v?.beatPhase ?? 0"
            :playing="playing"
            :speed="speed"
            :low-power="lowPower"
            color="#ff6b5e"
            :label="t('living.vitals.ecg_label')"
          />
        </div>
      </div>
    </div>

    <!-- Breathing + trace -->
    <div class="living-vital living-vital--hero" data-testid="living-vital-breath">
      <div class="flex items-baseline justify-between gap-2">
        <span class="flex items-center gap-1.5 text-[0.8125rem] text-[var(--lab-ink-soft)]">
          <Icon name="lungs" class="size-4 text-[var(--lab-breath)]" />
          {{ t('living.vitals.breathing') }}
        </span>
        <span class="text-[0.6875rem] text-[var(--lab-muted)]">
          {{ v?.breathing === 'exhale' ? t('living.vitals.exhale') : t('living.vitals.inhale') }}
        </span>
      </div>
      <div class="flex items-end gap-3">
        <p class="living-number text-[var(--lab-breath)]">
          <span data-testid="living-breath-rate">{{ whole(v?.respiratoryRate) }}</span>
          <span class="living-unit">{{ t('living.vitals.per_minute') }}</span>
        </p>
        <div class="h-10 min-w-0 flex-1">
          <LivingTrace
            kind="breath"
            :rate="v?.respiratoryRate ?? 14"
            :phase="v?.breathPhase ?? 0"
            :playing="playing"
            :speed="speed"
            :depth="depth"
            :low-power="lowPower"
            color="#7cc4ff"
            :label="t('living.vitals.breath_label')"
          />
        </div>
      </div>
    </div>

    <div class="grid grid-cols-2 gap-2">
      <div class="living-vital" data-testid="living-vital-bp">
        <span class="living-label">{{ t('living.vitals.blood_pressure') }}</span>
        <p class="living-number living-number--sm text-[var(--lab-pressure)]">
          {{ whole(v?.systolic) }}<span class="text-[var(--lab-muted)]">/</span
          >{{ whole(v?.diastolic) }}
          <span class="living-unit">{{ t('living.vitals.mmhg') }}</span>
        </p>
      </div>
      <div class="living-vital" data-testid="living-vital-spo2">
        <span class="living-label">{{ t('living.vitals.spo2') }}</span>
        <p class="living-number living-number--sm text-[var(--lab-oxygen)]">
          {{ whole(v?.spo2) }}<span class="living-unit">%</span>
        </p>
        <span v-if="(v?.spo2 ?? 98) < 95" class="living-note">{{
          t('living.vitals.spo2_low')
        }}</span>
      </div>
      <div class="living-vital" data-testid="living-vital-glucose">
        <span class="living-label">{{ t('living.vitals.glucose') }}</span>
        <p class="living-number living-number--sm text-[var(--lab-glucose)]">
          {{ whole(v?.glucose) }}<span class="living-unit">{{ t('living.vitals.mg_dl') }}</span>
        </p>
        <span v-if="glucose !== 'normal'" class="living-note">
          {{ t(`living.vitals.glucose_${glucose}`) }}
        </span>
      </div>
      <div class="living-vital" data-testid="living-vital-temperature">
        <span class="living-label">{{ t('living.vitals.temperature') }}</span>
        <p class="living-number living-number--sm text-[var(--lab-temp)]">
          {{ oneDecimal(v?.coreTemperature)
          }}<span class="living-unit">{{ t('living.vitals.celsius') }}</span>
        </p>
        <span v-if="(v?.coreTemperature ?? 37) >= 37.8" class="living-note">
          {{ t('living.vitals.temperature_warm') }}
        </span>
      </div>
    </div>

    <div class="grid grid-cols-2 gap-2">
      <div class="living-vital" data-testid="living-vital-digestion">
        <span class="living-label">{{ t('living.vitals.digestion') }}</span>
        <p class="mt-1 text-[0.8125rem] leading-tight font-medium text-[var(--lab-ink)]">
          {{ t(`living.digestion.${v?.digestionPhase ?? 'none'}`) }}
        </p>
        <div class="living-bar mt-1.5" aria-hidden="true">
          <span class="living-bar__fill bg-[#f0b45a]" :style="{ width: `${digestionPercent}%` }" />
        </div>
      </div>

      <div class="living-vital" data-testid="living-vital-bladder">
        <span class="living-label">{{ t('living.vitals.bladder') }}</span>
        <p class="mt-1 text-[0.8125rem] leading-tight font-medium tabular-nums">
          {{ whole(v?.bladderVolume) }} {{ t('living.vitals.ml') }}
          <span class="block text-[0.6875rem] font-normal text-[var(--lab-muted)]">
            {{
              bladder === 'strong'
                ? t('living.vitals.bladder_strong_urge')
                : bladder === 'first'
                  ? t('living.vitals.bladder_first_urge')
                  : t('living.vitals.bladder_ok')
            }}
          </span>
          <span
            class="block text-[0.6875rem] font-normal text-[var(--lab-muted)]"
            data-testid="living-urine-rate"
          >
            {{ t('living.vitals.urine_rate', { rate: oneDecimal(v?.urineOutput) }) }}
          </span>
        </p>
        <div class="living-bar relative mt-1.5" aria-hidden="true">
          <span
            class="living-bar__fill bg-[var(--lab-urine)]"
            :style="{ width: `${bladderPercent}%` }"
          />
          <span class="living-bar__mark" style="left: 30%" />
          <span class="living-bar__mark" style="left: 70%" />
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.living-vital {
  border: 1px solid var(--lab-line);
  border-radius: 0.9rem;
  background: rgb(255 236 222 / 0.035);
  padding: 0.5rem 0.7rem;
}
.living-vital--hero {
  padding-bottom: 0.45rem;
}
.living-label {
  display: block;
  font-size: 0.75rem;
  color: var(--lab-ink-soft);
}
.living-number {
  font-size: 1.85rem;
  line-height: 1;
  font-weight: 650;
  font-variant-numeric: tabular-nums;
  letter-spacing: -0.02em;
  white-space: nowrap;
}
.living-number--sm {
  margin-top: 0.2rem;
  font-size: 1.25rem;
}
.living-unit {
  margin-left: 0.2rem;
  font-size: 0.7rem;
  font-weight: 500;
  letter-spacing: 0;
  color: var(--lab-muted);
}
.living-note {
  display: block;
  margin-top: 0.15rem;
  font-size: 0.6875rem;
  color: var(--lab-muted);
}
.living-bar {
  height: 0.4rem;
  overflow: hidden;
  border-radius: 999px;
  background: rgb(255 236 222 / 0.1);
}
.living-bar__fill {
  display: block;
  height: 100%;
  border-radius: 999px;
  transition: width 400ms ease;
}
.living-bar__mark {
  position: absolute;
  top: 0;
  width: 1px;
  height: 100%;
  background: rgb(0 0 0 / 0.45);
}
.living-live {
  animation: living-live 1.2s ease-in-out infinite;
}
@keyframes living-live {
  50% {
    opacity: 0.35;
  }
}
@media (prefers-reduced-motion: reduce) {
  .living-live {
    animation: none;
  }
}
</style>
