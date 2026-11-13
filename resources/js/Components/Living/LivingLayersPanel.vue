<script setup lang="ts">
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { LivingBodySex, LivingLayer, LivingLayerKeyName } from '@/types/living'

/**
 * The left panel: the body's layers (skin → organs), X-ray, which body
 * (male / female reproductive set), low-power mode and two view actions.
 *
 * Each row is a `role="switch"` button with the layer's own colour, matching
 * how the viewer paints it, so the panel doubles as a legend.
 */
defineProps<{
  layers: readonly LivingLayer[]
  visibility: Readonly<Record<string, boolean>>
  failedLayers: readonly LivingLayerKeyName[]
  xray: boolean
  sex: LivingBodySex
  lowPower: boolean
}>()

const emit = defineEmits<{
  'set-layer': [key: LivingLayerKeyName, visible: boolean]
  'update:xray': [enabled: boolean]
  'update:sex': [sex: LivingBodySex]
  'update:lowPower': [enabled: boolean]
  'reset-view': []
  'empty-bladder': []
}>()

const { t, n } = useI18n()

/** The viewer's layer colours (resources/js/anatomy/living/layers.ts). */
const SWATCH: Readonly<Record<LivingLayerKeyName, string>> = {
  skin: '#ecd9cb',
  skeleton: '#e8dcc8',
  muscles: '#b2544b',
  arteries: '#d8322b',
  veins: '#3b5bd6',
  nerves: '#e3c14b',
  lymphatic: '#5fae6a',
  organs: '#d98a78',
}

function megabytes(bytes: number): string {
  return n(Math.max(0.1, Math.round(bytes / 100_000) / 10))
}
</script>

<template>
  <div class="flex flex-col gap-3" data-testid="living-layers-panel">
    <section>
      <h2 class="living-eyebrow mb-2">{{ t('living.controls.layers') }}</h2>
      <ul class="flex flex-col gap-0.5">
        <li v-for="layer in layers" :key="layer.key">
          <button
            type="button"
            role="switch"
            :aria-checked="visibility[layer.key] ? 'true' : 'false'"
            class="living-row group flex w-full cursor-pointer items-center gap-3 rounded-xl px-2.5 py-1.5 text-left"
            :data-testid="`living-layer-${layer.key}`"
            @click="emit('set-layer', layer.key, !visibility[layer.key])"
          >
            <span
              class="size-3 shrink-0 rounded-full ring-2 ring-[var(--lab-line)] transition-opacity"
              :class="visibility[layer.key] ? 'opacity-100' : 'opacity-30'"
              :style="{ background: SWATCH[layer.key] }"
              aria-hidden="true"
            />
            <span class="min-w-0 flex-1 text-[0.875rem] leading-tight font-medium">
              {{ t(`living.layers.${layer.key}`) }}
            </span>
            <span v-if="failedLayers.includes(layer.key)" class="text-[0.6875rem] text-[#ffb4a6]">
              {{ t('living.layers.failed') }}
            </span>
            <span v-else class="text-[0.6875rem] text-[var(--lab-muted)] tabular-nums">
              {{ t('living.layers.size', { size: megabytes(layer.bytes) }) }}
            </span>
            <span
              class="living-switch"
              :class="{ 'is-on': visibility[layer.key] }"
              aria-hidden="true"
            >
              <span class="living-switch__thumb" />
            </span>
          </button>
        </li>
      </ul>
    </section>

    <section class="flex flex-col gap-0.5 border-t border-[var(--lab-line)] pt-3">
      <h2 class="living-eyebrow mb-1.5">{{ t('living.controls.view') }}</h2>
      <button
        type="button"
        role="switch"
        :aria-checked="xray ? 'true' : 'false'"
        class="living-row flex w-full cursor-pointer items-center gap-3 rounded-xl px-2.5 py-1.5 text-left"
        :title="t('living.controls.xray_hint')"
        data-testid="living-xray"
        @click="emit('update:xray', !xray)"
      >
        <Icon name="eye" class="size-4 shrink-0 text-[var(--lab-muted)]" />
        <span class="flex-1 text-[0.875rem] font-medium">{{ t('living.controls.xray') }}</span>
        <span class="living-switch" :class="{ 'is-on': xray }" aria-hidden="true">
          <span class="living-switch__thumb" />
        </span>
      </button>

      <button
        type="button"
        role="switch"
        :aria-checked="lowPower ? 'true' : 'false'"
        class="living-row flex w-full cursor-pointer items-center gap-3 rounded-xl px-2.5 py-1.5 text-left"
        :title="t('living.controls.low_power_hint')"
        data-testid="living-low-power"
        @click="emit('update:lowPower', !lowPower)"
      >
        <Icon name="zap" class="size-4 shrink-0 text-[var(--lab-muted)]" />
        <span class="flex-1 text-[0.875rem] font-medium">{{ t('living.controls.low_power') }}</span>
        <span class="living-switch" :class="{ 'is-on': lowPower }" aria-hidden="true">
          <span class="living-switch__thumb" />
        </span>
      </button>

      <div class="mt-2 px-1">
        <p :id="'living-sex-label'" class="mb-1.5 text-[0.8125rem] text-[var(--lab-ink-soft)]">
          {{ t('living.controls.sex') }}
        </p>
        <div
          role="radiogroup"
          aria-labelledby="living-sex-label"
          class="grid grid-cols-2 gap-1 rounded-full bg-[rgb(0_0_0/0.25)] p-1"
        >
          <button
            v-for="option in ['male', 'female'] as const"
            :key="option"
            type="button"
            role="radio"
            :aria-checked="sex === option ? 'true' : 'false'"
            class="living-pill cursor-pointer rounded-full px-3 py-1.5 text-[0.8125rem] font-medium"
            :class="{ 'is-active': sex === option }"
            :data-testid="`living-sex-${option}`"
            @click="emit('update:sex', option)"
          >
            {{ t(`living.controls.sex_${option}`) }}
          </button>
        </div>
        <p class="mt-1.5 text-[0.75rem] leading-snug text-[var(--lab-muted)]">
          {{ t('living.controls.sex_hint') }}
        </p>
      </div>
    </section>

    <section class="flex flex-wrap gap-2 border-t border-[var(--lab-line)] pt-3">
      <button
        type="button"
        class="living-chip"
        data-testid="living-reset-view"
        @click="emit('reset-view')"
      >
        <Icon name="reset" class="size-4" />
        {{ t('living.controls.reset_view') }}
      </button>
      <button
        type="button"
        class="living-chip"
        data-testid="living-empty-bladder"
        @click="emit('empty-bladder')"
      >
        <Icon name="droplet" class="size-4" />
        {{ t('living.controls.empty_bladder') }}
      </button>
    </section>
  </div>
</template>

<style scoped>
.living-row {
  color: var(--lab-ink);
  transition: background 120ms ease;
}
.living-row:hover {
  background: rgb(255 236 222 / 0.06);
}

.living-switch {
  position: relative;
  display: inline-flex;
  width: 2.1rem;
  height: 1.2rem;
  flex: none;
  border-radius: 999px;
  background: rgb(255 236 222 / 0.16);
  transition: background 160ms ease;
}
.living-switch.is-on {
  background: var(--lab-accent-strong);
}
.living-switch__thumb {
  position: absolute;
  top: 0.15rem;
  left: 0.15rem;
  width: 0.9rem;
  height: 0.9rem;
  border-radius: 999px;
  background: #fff;
  transition: transform 160ms ease;
}
.living-switch.is-on .living-switch__thumb {
  transform: translateX(0.9rem);
}

.living-pill {
  color: var(--lab-ink-soft);
}
.living-pill.is-active {
  background: var(--lab-ink);
  color: #221b17;
}

.living-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  border: 1px solid var(--lab-line-strong);
  border-radius: 999px;
  padding: 0.4rem 0.75rem;
  font-size: 0.8125rem;
  color: var(--lab-ink-soft);
  cursor: pointer;
}
.living-chip:hover {
  color: var(--lab-ink);
  background: rgb(255 236 222 / 0.06);
}
</style>
