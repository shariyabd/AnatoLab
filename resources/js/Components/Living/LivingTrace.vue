<script setup lang="ts">
import { onBeforeUnmount, onMounted, useTemplateRef, watch } from 'vue'
import { breathAt, ecgAt } from './traces'

/**
 * A small monitor trace: an ECG-style heartbeat or a breathing wave, sweeping
 * right to left at the live rate.
 *
 * The vitals arrive four times a second, far too coarse to draw a QRS
 * complex, so the trace runs its own phase at `rate` beats (or breaths) a
 * minute and re-syncs to the model's phase on every snapshot. It animates
 * only while `playing` and the tab is visible; paused, it holds its last
 * picture. Drawing is one path on a small canvas, a fraction of a millisecond.
 *
 * The ECG shape is illustrative (P wave, QRS complex, T wave), not a lead-II
 * recording.
 */
const props = withDefaults(
  defineProps<{
    kind: 'ecg' | 'breath'
    /** Beats or breaths per minute. */
    rate: number
    /** The model's phase 0..1 at the last snapshot. */
    phase: number
    playing: boolean
    speed?: number
    color: string
    /** Breath only: depth relative to a resting breath. */
    depth?: number
    /** Draw at most ~24 fps. */
    lowPower?: boolean
    label: string
  }>(),
  { speed: 1, depth: 1, lowPower: false },
)

const canvas = useTemplateRef<HTMLCanvasElement>('canvas')

/** Pixels per real second the trace sweeps. */
const SWEEP = { ecg: 70, breath: 26 } as const

let samples = new Float32Array(0)
let head = 0
let phase = 0
let carry = 0
let frame: number | null = null
let last: number | null = null
let lastDraw = 0
let observer: ResizeObserver | null = null
let width = 0
let height = 0
let ratio = 1

function valueAt(p: number): number {
  return props.kind === 'ecg' ? ecgAt(p) : breathAt(p) * Math.min(1.8, Math.max(0.6, props.depth))
}

function resize(): void {
  const element = canvas.value
  if (element === null) return
  ratio = Math.min(2, globalThis.devicePixelRatio || 1)
  width = Math.max(1, Math.round(element.clientWidth))
  height = Math.max(1, Math.round(element.clientHeight))
  element.width = width * ratio
  element.height = height * ratio
  const next = new Float32Array(width)
  // Pre-fill with the waveform so a paused trace is never an empty line.
  let p = phase
  const step = props.rate / 60 / SWEEP[props.kind]
  for (let i = width - 1; i >= 0; i--) {
    next[i] = valueAt(((p % 1) + 1) % 1)
    p -= step
  }
  samples = next
  head = 0
  draw()
}

function advance(dt: number): void {
  if (samples.length === 0) return
  carry += SWEEP[props.kind] * dt
  const pixels = Math.floor(carry)
  carry -= pixels
  const step = ((props.rate / 60) * props.speed) / SWEEP[props.kind]
  for (let i = 0; i < pixels; i++) {
    phase = (phase + step) % 1
    samples[head] = valueAt(phase)
    head = (head + 1) % samples.length
  }
}

function draw(): void {
  const element = canvas.value
  const context = element?.getContext('2d') ?? null
  if (element === null || context === null || samples.length === 0) return
  context.setTransform(ratio, 0, 0, ratio, 0, 0)
  context.clearRect(0, 0, width, height)

  const baseline = props.kind === 'ecg' ? height * 0.66 : height * 0.86
  const scale = props.kind === 'ecg' ? height * 0.56 : height * 0.42
  const gradient = context.createLinearGradient(0, 0, width, 0)
  gradient.addColorStop(0, 'rgba(0,0,0,0)')
  gradient.addColorStop(0.35, props.color)
  gradient.addColorStop(1, props.color)

  context.lineWidth = 1.6
  context.lineJoin = 'round'
  context.strokeStyle = gradient
  context.beginPath()
  for (let x = 0; x < samples.length; x++) {
    const value = samples[(head + x) % samples.length]!
    const y = baseline - value * scale
    if (x === 0) context.moveTo(x, y)
    else context.lineTo(x, y)
  }
  context.stroke()

  // The write head: a bright dot, like a monitor's sweep.
  const newest = samples[(head + samples.length - 1) % samples.length]!
  context.fillStyle = props.color
  context.shadowColor = props.color
  context.shadowBlur = 8
  context.beginPath()
  context.arc(width - 2, baseline - newest * scale, 2.2, 0, Math.PI * 2)
  context.fill()
  context.shadowBlur = 0
}

function tick(time: number): void {
  frame = null
  if (!props.playing || document.hidden) {
    last = null
    return
  }
  const dt = last === null ? 0 : Math.min(0.1, (time - last) / 1000)
  last = time
  advance(dt)
  if (!props.lowPower || time - lastDraw > 40) {
    draw()
    lastDraw = time
  }
  schedule()
}

function schedule(): void {
  if (frame === null && typeof requestAnimationFrame === 'function') {
    frame = requestAnimationFrame(tick)
  }
}

function onVisibility(): void {
  if (!document.hidden && props.playing) schedule()
}

watch(
  () => props.playing,
  (playing) => {
    last = null
    if (playing) schedule()
  },
)

// Re-sync to the model on each snapshot; a large jump snaps, a small one is absorbed.
watch(
  () => props.phase,
  (next) => {
    const diff = Math.abs(next - phase)
    if (Math.min(diff, 1 - diff) > 0.12) phase = next
  },
)

watch(
  () => props.rate,
  () => {
    if (!props.playing) resize()
  },
)

onMounted(() => {
  phase = props.phase
  resize()
  if (typeof ResizeObserver !== 'undefined' && canvas.value !== null) {
    observer = new ResizeObserver(() => resize())
    observer.observe(canvas.value)
  }
  document.addEventListener('visibilitychange', onVisibility)
  if (props.playing) schedule()
})

onBeforeUnmount(() => {
  if (frame !== null && typeof cancelAnimationFrame === 'function') cancelAnimationFrame(frame)
  frame = null
  observer?.disconnect()
  document.removeEventListener('visibilitychange', onVisibility)
})
</script>

<template>
  <canvas ref="canvas" class="block h-full w-full" role="img" :aria-label="label" />
</template>
