<script setup lang="ts">
import { computed } from 'vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { UiBadge, UiSegmented, type UiOption } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import {
  ATLAS_LAYER_ORDER,
  type AtlasLayer,
  type AtlasLayerKey,
  type AtlasLayerStatus,
  type AtlasSex,
} from '@/types/atlas'

/**
 * The body's layers — skin to organs — each with a switch, plus which
 * reproductive set the body shows.
 *
 * A layer that has never been shown has not been downloaded yet (the library
 * loads it on first show); its size is written beside it so the student knows
 * what a tap costs on a phone. While it downloads the row says so; a layer that
 * failed says that instead and cannot be switched on again.
 */
const props = defineProps<{
  layers: readonly AtlasLayer[]
  visible: Readonly<Record<AtlasLayerKey, boolean>>
  status: Readonly<Record<AtlasLayerKey, AtlasLayerStatus>>
  sex: AtlasSex
  /** Whether any organ belongs to one sex only (otherwise the toggle is noise). */
  showSex?: boolean
}>()

const emit = defineEmits<{
  'set-visible': [key: AtlasLayerKey, visible: boolean]
  'update:sex': [sex: AtlasSex]
}>()

const { t, n } = useI18n()

const LAYER_SWATCH: Readonly<Record<AtlasLayerKey, string>> = {
  skin: '#d9a88c',
  skeleton: '#d8ccb6',
  muscles: '#b0524a',
  arteries: '#c7372f',
  veins: '#3d5bb5',
  nerves: '#e2bf4d',
  lymphatic: '#6aae72',
  organs: '#b5654a',
}

const rows = computed(() =>
  ATLAS_LAYER_ORDER.flatMap((key) => {
    const layer = props.layers.find((candidate) => candidate.key === key)
    return layer === undefined ? [] : [layer]
  }),
)

const sexOptions = computed<UiOption<AtlasSex>[]>(() => [
  { value: 'male', label: t('atlas.sex.male') },
  { value: 'female', label: t('atlas.sex.female') },
])

const sexModel = computed<AtlasSex>({
  get: () => props.sex,
  set: (value) => emit('update:sex', value),
})

function sizeLabel(bytes: number): string {
  const mb = bytes / (1024 * 1024)
  return t('atlas.layers.size', {
    size: n(mb, { maximumFractionDigits: 1, minimumFractionDigits: 1 }),
  })
}

function layerName(key: AtlasLayerKey): string {
  return t(`atlas.layers.names.${key}`)
}
</script>

<template>
  <section aria-labelledby="atlas-layers-heading" data-testid="atlas-layers">
    <SectionLabel id="atlas-layers-heading" tag="h2">{{ t('atlas.layers.heading') }}</SectionLabel>

    <ul class="mt-3 space-y-1">
      <li
        v-for="layer in rows"
        :key="layer.key"
        class="flex items-center gap-3 rounded-tile px-2 py-1.5 transition-colors duration-[var(--duration-quick)] hover:bg-[var(--color-surface-sunk)]"
        :data-testid="`atlas-layer-${layer.key}`"
      >
        <span
          class="size-2.5 shrink-0 rounded-full ring-2 ring-[var(--color-surface)]"
          :style="{ backgroundColor: LAYER_SWATCH[layer.key] }"
          aria-hidden="true"
        />
        <span class="min-w-0 flex-1">
          <span class="block truncate text-ui font-medium text-[var(--color-ink)]">
            {{ layerName(layer.key) }}
          </span>
          <span
            v-if="status[layer.key] === 'loading'"
            class="block text-[0.75rem] text-[var(--color-ink-muted)]"
            role="status"
          >
            {{ t('atlas.layers.loading') }}
          </span>
          <span
            v-else-if="status[layer.key] === 'idle' && !visible[layer.key]"
            class="block text-[0.75rem] tabular-nums text-[var(--color-ink-muted)]"
          >
            {{ sizeLabel(layer.bytes) }}
          </span>
        </span>
        <UiBadge v-if="status[layer.key] === 'failed'" tone="warning" size="sm" icon="alert">
          {{ t('atlas.layers.failed') }}
        </UiBadge>
        <button
          v-else
          type="button"
          role="switch"
          :aria-checked="visible[layer.key] ? 'true' : 'false'"
          :aria-label="
            visible[layer.key]
              ? t('atlas.layers.hide', { layer: layerName(layer.key) })
              : t('atlas.layers.show', { layer: layerName(layer.key) })
          "
          class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer items-center rounded-full p-0.5 transition-colors duration-[var(--duration-base)] ease-[var(--ease-atelier)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)]"
          :class="
            visible[layer.key]
              ? 'bg-[var(--color-accent-strong)]'
              : 'bg-[var(--color-hairline-strong)] hover:bg-[var(--color-ink-muted)]'
          "
          data-testid="atlas-layer-toggle"
          @click="emit('set-visible', layer.key, !visible[layer.key])"
        >
          <span
            class="size-4 rounded-full bg-[var(--color-surface)] shadow-[0_1px_3px_rgb(42_35_32/0.25)] transition-transform duration-[var(--duration-base)] ease-[var(--ease-atelier)]"
            :class="visible[layer.key] ? 'translate-x-4' : 'translate-x-0'"
            aria-hidden="true"
          />
        </button>
      </li>
    </ul>
    <p class="mt-2 px-2 text-[0.75rem] leading-snug text-[var(--color-ink-muted)]">
      {{ t('atlas.layers.lazy_note') }}
    </p>

    <div v-if="showSex" class="mt-5 px-2" data-testid="atlas-sex">
      <p class="mb-2 text-ui font-medium text-[var(--color-ink)]">{{ t('atlas.sex.label') }}</p>
      <UiSegmented
        v-model="sexModel"
        :options="sexOptions"
        :label="t('atlas.sex.label')"
        size="sm"
        block
      />
      <p class="mt-2 text-[0.75rem] leading-snug text-[var(--color-ink-muted)]">
        {{ t('atlas.sex.note') }}
      </p>
    </div>
  </section>
</template>
