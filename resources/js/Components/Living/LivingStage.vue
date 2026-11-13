<script setup lang="ts">
import { useTemplateRef } from 'vue'

/**
 * The Living Body stage: a warm-dark "lab" backdrop, the host the viewer
 * draws into, and a slot for every overlay (controls, panels, arcs, drawer).
 *
 * The host is absolutely positioned inside the relatively positioned stage,
 * which is what `LivingBodyViewer` needs (it sizes its canvas to the host and
 * positions its hover chip inside it). The lab tokens (`--lab-*`) are defined
 * here, unscoped, so every Living component shares one dark palette derived
 * from the Atelier accent.
 */
withDefaults(defineProps<{ busy?: boolean; label: string }>(), { busy: false })

const root = useTemplateRef<HTMLElement>('root')
const host = useTemplateRef<HTMLElement>('host')

defineExpose({ root, host })
</script>

<template>
  <section
    ref="root"
    class="living-lab living-stage relative isolate overflow-hidden"
    :aria-label="label"
    :aria-busy="busy ? 'true' : 'false'"
    data-testid="living-stage"
  >
    <div class="living-stage__backdrop absolute inset-0 -z-10" aria-hidden="true" />
    <div ref="host" class="absolute inset-0" data-testid="living-host" />
    <div class="living-stage__vignette pointer-events-none absolute inset-0" aria-hidden="true" />
    <slot />
  </section>
</template>

<style>
.living-lab {
  --lab-bg: #1b1512;
  --lab-bg-deep: #0f0b09;
  --lab-panel: rgb(33 26 22 / 0.74);
  --lab-panel-solid: #221b17;
  --lab-panel-raised: rgb(52 41 35 / 0.9);
  --lab-line: rgb(255 236 222 / 0.1);
  --lab-line-strong: rgb(255 236 222 / 0.2);
  --lab-ink: #f7efe8;
  --lab-ink-soft: #d9c9bd;
  --lab-muted: #a8978b;
  --lab-accent: #f08a6f;
  --lab-accent-strong: #e3705a;
  --lab-focus: #ffd0bf;
  --lab-heart: #ff6b5e;
  --lab-breath: #7cc4ff;
  --lab-pressure: #ffb366;
  --lab-oxygen: #5fd0c0;
  --lab-glucose: #f2c14e;
  --lab-temp: #ff9a5a;
  --lab-urine: #e6d26a;
  color: var(--lab-ink);
}

.living-lab :focus-visible {
  outline: 2px solid var(--lab-focus);
  outline-offset: 2px;
}

/* Glass panels float over the canvas; the blur keeps text legible on any organ. */
.living-glass {
  background: var(--lab-panel);
  border: 1px solid var(--lab-line);
  box-shadow:
    0 1px 0 rgb(255 255 255 / 0.04) inset,
    0 18px 40px -18px rgb(0 0 0 / 0.7);
  backdrop-filter: blur(14px) saturate(1.15);
  -webkit-backdrop-filter: blur(14px) saturate(1.15);
}

.living-eyebrow {
  font-size: 0.6875rem;
  font-weight: 600;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--lab-muted);
}

.living-lab :lang(bn) .living-eyebrow,
.living-lab:lang(bn) .living-eyebrow {
  letter-spacing: 0;
  text-transform: none;
  font-size: 0.75rem;
}

.living-scroll {
  scrollbar-width: thin;
  scrollbar-color: var(--lab-line-strong) transparent;
}
</style>

<style scoped>
.living-stage__backdrop {
  background:
    radial-gradient(
      ellipse 46% 58% at 50% 38%,
      #3a2c25 0%,
      rgb(42 32 27 / 0.6) 45%,
      transparent 75%
    ),
    radial-gradient(ellipse 36% 7% at 50% 94%, rgb(240 138 111 / 0.12) 0%, transparent 100%),
    linear-gradient(180deg, var(--lab-bg) 0%, var(--lab-bg-deep) 100%);
}

.living-stage__vignette {
  background: radial-gradient(ellipse 80% 80% at 50% 45%, transparent 55%, rgb(0 0 0 / 0.35) 100%);
}
</style>
