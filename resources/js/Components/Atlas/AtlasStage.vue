<script setup lang="ts">
import { useTemplateRef } from 'vue'
import { useI18n } from '@/i18n'

/**
 * The atlas canvas stage: a warm radial backdrop, the host the library draws
 * into, and an overlay slot for the loading veil, notices and control bar.
 *
 * The host is absolutely positioned inside a relatively positioned stage, which
 * is what `BodyAtlasViewer` requires (it sizes its canvas to the host). The
 * floor disc is drawn in the scene by the library; the backdrop here is only
 * the paper light behind it.
 */
withDefaults(
  defineProps<{
    busy?: boolean
    fullscreen?: boolean
  }>(),
  { busy: false, fullscreen: false },
)

const { t } = useI18n()

const root = useTemplateRef<HTMLElement>('root')
const host = useTemplateRef<HTMLElement>('host')

defineExpose({ root, host })
</script>

<template>
  <section
    ref="root"
    class="atlas-stage relative isolate overflow-hidden bg-[var(--color-paper)]"
    :class="
      fullscreen
        ? 'h-full w-full'
        : 'h-[64svh] min-h-[22rem] rounded-card shadow-card md:h-[68svh] lg:h-[min(80svh,52rem)] lg:min-h-[36rem]'
    "
    :aria-label="t('atlas.stage.label')"
    :aria-busy="busy ? 'true' : 'false'"
    data-testid="atlas-stage"
  >
    <div class="atlas-stage__backdrop absolute inset-0 -z-10" aria-hidden="true" />
    <div ref="host" class="absolute inset-0" data-testid="atlas-host" />
    <slot />
  </section>
</template>

<style scoped>
.atlas-stage__backdrop {
  background:
    radial-gradient(
      ellipse 60% 55% at 50% 42%,
      var(--color-surface) 0%,
      color-mix(in srgb, var(--color-surface) 55%, var(--color-paper)) 42%,
      transparent 78%
    ),
    radial-gradient(
      ellipse 42% 9% at 50% 93%,
      color-mix(in srgb, var(--color-surface-sunk) 85%, var(--color-hairline-strong)) 0%,
      transparent 100%
    ),
    linear-gradient(180deg, var(--color-paper) 0%, var(--color-surface-sunk) 100%);
}
</style>
