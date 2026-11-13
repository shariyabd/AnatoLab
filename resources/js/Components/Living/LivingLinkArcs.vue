<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue'
import { useI18n } from '@/i18n'
import type { ActiveLink } from './livingText'

/**
 * Communication arcs: when a hormone or nerve event fires, a labelled arc
 * joins the two organs for a moment ("Insulin", pancreas → liver).
 *
 * The 3D pulse travels inside the scene; this overlay names it. Positions come
 * from the viewer's `projectOrgan`, re-read every animation frame while any
 * arc is alive (so the arc follows the body as it turns), and not at all
 * otherwise. Decorative for assistive tech: the feed already says it in words.
 */
const props = defineProps<{
  links: readonly ActiveLink[]
  project: (slug: string) => { x: number; y: number; onScreen: boolean } | null
  reducedMotion?: boolean
}>()

const { t } = useI18n()

interface Drawn {
  readonly id: number
  readonly path: string
  readonly ax: number
  readonly ay: number
  readonly bx: number
  readonly by: number
  readonly lx: number
  readonly ly: number
  readonly color: string
  readonly label: string
  readonly dashed: boolean
}

const drawn = ref<Drawn[]>([])
let frame: number | null = null

function measure(): void {
  const next: Drawn[] = []
  for (const link of props.links) {
    const a = props.project(link.from)
    const b = props.project(link.to)
    if (a === null || b === null) continue
    const mx = (a.x + b.x) / 2
    const my = (a.y + b.y) / 2
    const dx = b.x - a.x
    const dy = b.y - a.y
    const length = Math.max(1, Math.hypot(dx, dy))
    // Bow the arc to one side by about a third of its length (at least 40 px),
    // so it reads as a message passing rather than a line through the organs.
    const bow = Math.max(40, length * 0.35)
    const cx = mx + (-dy / length) * bow
    const cy = my + (dx / length) * bow
    next.push({
      id: link.id,
      path: `M ${a.x.toFixed(1)} ${a.y.toFixed(1)} Q ${cx.toFixed(1)} ${cy.toFixed(1)} ${b.x.toFixed(1)} ${b.y.toFixed(1)}`,
      ax: a.x,
      ay: a.y,
      bx: b.x,
      by: b.y,
      // The quadratic's midpoint.
      lx: 0.25 * a.x + 0.5 * cx + 0.25 * b.x,
      ly: 0.25 * a.y + 0.5 * cy + 0.25 * b.y,
      color: link.color,
      label: t(link.labelKey),
      dashed: link.channel === 'nerve',
    })
  }
  drawn.value = next
}

function loop(): void {
  frame = null
  measure()
  if (props.links.length > 0) frame = requestAnimationFrame(loop)
}

watch(
  () => props.links,
  (links) => {
    if (links.length === 0) {
      drawn.value = []
      return
    }
    if (frame === null) frame = requestAnimationFrame(loop)
  },
  { immediate: true },
)

onBeforeUnmount(() => {
  if (frame !== null) cancelAnimationFrame(frame)
  frame = null
})
</script>

<template>
  <div
    class="pointer-events-none absolute inset-0 z-[5]"
    aria-hidden="true"
    data-testid="living-links"
  >
    <svg class="absolute inset-0 h-full w-full overflow-visible">
      <g
        v-for="arc in drawn"
        :key="arc.id"
        class="living-arc"
        :class="{ 'is-still': reducedMotion }"
      >
        <path
          :d="arc.path"
          fill="none"
          :stroke="arc.color"
          stroke-width="6"
          stroke-opacity="0.18"
          stroke-linecap="round"
        />
        <path
          :d="arc.path"
          fill="none"
          :stroke="arc.color"
          stroke-width="2"
          stroke-linecap="round"
          :stroke-dasharray="arc.dashed ? '3 7' : '10 8'"
          class="living-arc__flow"
        />
        <circle :cx="arc.ax" :cy="arc.ay" r="4" :fill="arc.color" />
        <circle :cx="arc.bx" :cy="arc.by" r="5" fill="none" :stroke="arc.color" stroke-width="2" />
      </g>
    </svg>
    <span
      v-for="arc in drawn"
      :key="`label-${arc.id}`"
      class="living-arc-label absolute rounded-full px-2 py-0.5 text-[0.75rem] font-semibold whitespace-nowrap"
      :style="{
        left: `${arc.lx}px`,
        top: `${arc.ly}px`,
        color: '#1b1512',
        background: arc.color,
      }"
      data-testid="living-link-label"
    >
      {{ arc.label }}
    </span>
  </div>
</template>

<style scoped>
.living-arc {
  animation: living-arc-life 2.8s ease forwards;
}
.living-arc__flow {
  animation: living-arc-flow 0.9s linear infinite;
}
.living-arc.is-still,
.living-arc.is-still .living-arc__flow {
  animation: none;
}
.living-arc-label {
  transform: translate(-50%, -50%);
  box-shadow: 0 6px 16px -6px rgb(0 0 0 / 0.7);
  animation: living-arc-life 2.8s ease forwards;
}
@keyframes living-arc-flow {
  to {
    stroke-dashoffset: -18;
  }
}
@keyframes living-arc-life {
  0% {
    opacity: 0;
  }
  12% {
    opacity: 1;
  }
  78% {
    opacity: 1;
  }
  100% {
    opacity: 0;
  }
}
@media (prefers-reduced-motion: reduce) {
  .living-arc,
  .living-arc__flow,
  .living-arc-label {
    animation: none;
  }
}
</style>
