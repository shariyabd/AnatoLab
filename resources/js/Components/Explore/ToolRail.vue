<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { UiButton, UiSegmented, type UiOption } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { SectionAxis, ViewerLayer } from '@/types/explore'

/**
 * The viewer tool rail — handover 05, rebuilt by handover 15 Phase 3, and
 * brought to the reference rail by handover 18 (W2-EXPLORE).
 *
 * A floating pill column over the canvas (a horizontal strip along the bottom
 * on phones). Every caption says what the control actually does: the audited
 * upstream shipped an "Isolate" that faded the plinth and a "Layers" that meant
 * wireframe (docs/project-context.md §2.5), and neither name is reproduced.
 *
 * **Every button maps to one viewer command.** Rotate is the viewer's
 * auto-rotate, Labels its labels mode, Section its cross-section with a live
 * axis and depth, Fullscreen the Fullscreen API on the stage. Pan and orbit by
 * hand are still gestures, taught in the tip note.
 *
 * **Wireframe and Section are one piece of state wearing two buttons.** The
 * viewer holds a single `layer`, and `setLayer('section')` *is* the cut, so
 * turning one on turns the other off — the truth about the viewer rather than
 * two switches that could ask for a state it cannot be in.
 *
 * **Hidden, not disabled.** A control the viewer cannot honour is removed:
 * Focus until something is selected, Rotate under reduced motion (the viewer
 * refuses it), Labels on an organ with no structures, Fullscreen where the API
 * is missing, and the whole rail when there is no usable viewer under it.
 *
 * `capability:degraded` follows the §5.3 qualification: a tool is removed when
 * its capability is reported degraded *and* its caption does not already state
 * the reduction. All three capability tools here do, so they stay and the
 * viewer's explanation is shown as a dismissible note beside the canvas.
 */
const props = withDefaults(
  defineProps<{
    /** The viewer is unusable — WebGL missing, or the model never arrived. */
    disabled: boolean
    layer: ViewerLayer
    isolated: boolean
    /** Focus needs something to focus on. */
    hasSelection: boolean
    /** capability → the viewer's own explanation of what it did instead. */
    degraded: Readonly<Record<string, string>>
    autoRotate?: boolean
    /** The viewer refuses auto-rotate under reduced motion, so Rotate is hidden. */
    reducedMotion?: boolean
    labels?: boolean
    /** Labels and Focus need markers; an organ with none gets neither. */
    hasStructures?: boolean
    /** The cut's current plane, as the viewer reports it. */
    section?: { readonly axis: SectionAxis; readonly offset: number }
    canFullscreen?: boolean
    fullscreen?: boolean
  }>(),
  {
    autoRotate: false,
    reducedMotion: false,
    labels: false,
    hasStructures: true,
    section: () => ({ axis: 'x', offset: 0 }),
    canFullscreen: false,
    fullscreen: false,
  },
)

const emit = defineEmits<{
  (event: 'update:layer', value: ViewerLayer): void
  (event: 'zoom', direction: 1 | -1): void
  (event: 'reset'): void
  (event: 'toggle-isolate'): void
  (event: 'toggle-auto-rotate'): void
  (event: 'update:labels', value: boolean): void
  (event: 'section', value: { axis?: SectionAxis; offset?: number }): void
  (event: 'toggle-fullscreen'): void
  (event: 'dismiss-note', capability: string): void
}>()

const { t, n, locale } = useI18n()

interface Tool {
  readonly key: string
  readonly icon: string
  readonly caption: string
  readonly hint: string
  /** The viewer capability this control drives, where it has one. */
  readonly capability?: 'isolate' | 'layers' | 'crossSection'
  /**
   * Whether `caption` already tells the truth about the reduced behaviour. A
   * control that does is kept when the viewer reports it degraded; one that
   * does not is removed rather than shown with an excuse attached.
   */
  readonly captionStatesReduction?: boolean
  readonly pressed?: boolean
  /** The viewer has nothing to apply this to right now. Removed, not disabled. */
  readonly unavailable?: boolean
  readonly expanded?: boolean
  readonly run: () => void
}

const sectionOpen = ref(false)
const sectionButton = ref<HTMLButtonElement | null>(null)
const railRoot = useTemplateRef<HTMLElement>('railRoot')

function runSection(): void {
  if (props.layer !== 'section') {
    emit('update:layer', 'section')
    sectionOpen.value = true
    return
  }

  sectionOpen.value = !sectionOpen.value
}

function removeCut(): void {
  emit('update:layer', 'solid')
  closeSection()
}

function closeSection(): void {
  if (!sectionOpen.value) return
  sectionOpen.value = false
  void nextTick(() => sectionButton.value?.focus())
}

// The cut can be turned off from elsewhere (Wireframe, an organ switch that
// resets the layer); the popover describes a cut, so it goes with it.
watch(
  () => props.layer,
  (layer) => {
    if (layer !== 'section') sectionOpen.value = false
  },
)

const tools = computed<Tool[]>(() => [
  {
    key: 'rotate',
    icon: 'rotate',
    caption: t('explore.tools.rotate'),
    hint: props.autoRotate ? t('explore.tools.rotate_hint_on') : t('explore.tools.rotate_hint_off'),
    pressed: props.autoRotate,
    unavailable: props.reducedMotion,
    run: () => emit('toggle-auto-rotate'),
  },
  {
    key: 'zoom-in',
    icon: 'zoom-in',
    caption: t('explore.tools.zoom_in'),
    hint: t('explore.tools.zoom_in_hint'),
    run: () => emit('zoom', 1),
  },
  {
    key: 'zoom-out',
    icon: 'zoom-out',
    caption: t('explore.tools.zoom_out'),
    hint: t('explore.tools.zoom_out_hint'),
    run: () => emit('zoom', -1),
  },
  {
    key: 'labels',
    icon: 'tag',
    caption: t('explore.tools.labels'),
    hint: props.labels ? t('explore.tools.labels_hint_on') : t('explore.tools.labels_hint_off'),
    pressed: props.labels,
    unavailable: !props.hasStructures,
    run: () => emit('update:labels', !props.labels),
  },
  {
    key: 'section',
    icon: 'slice',
    caption: t('explore.tools.section'),
    hint: t('explore.tools.section_hint'),
    capability: 'crossSection',
    captionStatesReduction: true,
    pressed: props.layer === 'section',
    expanded: sectionOpen.value,
    run: runSection,
  },
  {
    key: 'wireframe',
    icon: 'grid',
    caption: t('explore.tools.wireframe'),
    hint:
      props.degraded['layers'] === undefined
        ? t('explore.tools.wireframe_hint')
        : t('explore.tools.wireframe_hint_degraded'),
    capability: 'layers',
    captionStatesReduction: true,
    pressed: props.layer === 'wireframe',
    run: () => emit('update:layer', props.layer === 'wireframe' ? 'solid' : 'wireframe'),
  },
  {
    key: 'focus',
    icon: 'focus',
    caption: t('explore.tools.focus'),
    // Two hints for two realities. On a per-structure organ the viewer really
    // does hide the other structures and stops reporting `isolate` degraded
    // (handover 17), so the reduced wording would then be a lie.
    hint:
      props.degraded['isolate'] === undefined
        ? t('explore.tools.focus_hint')
        : t('explore.tools.focus_hint_degraded'),
    capability: 'isolate',
    captionStatesReduction: true,
    pressed: props.isolated,
    unavailable: !props.hasSelection,
    run: () => emit('toggle-isolate'),
  },
  {
    key: 'reset',
    icon: 'reset',
    caption: t('explore.tools.reset'),
    hint: t('explore.tools.reset_hint'),
    run: () => emit('reset'),
  },
  {
    key: 'fullscreen',
    icon: props.fullscreen ? 'minimize' : 'maximize',
    caption: props.fullscreen ? t('explore.tools.exit') : t('explore.tools.expand'),
    hint: props.fullscreen ? t('explore.tools.exit_hint') : t('explore.tools.expand_hint'),
    pressed: props.fullscreen,
    unavailable: !props.canFullscreen,
    run: () => emit('toggle-fullscreen'),
  },
])

const visible = computed(() =>
  tools.value.filter((tool) => {
    if (tool.unavailable === true) return false
    if (tool.capability === undefined) return true
    if (props.degraded[tool.capability] === undefined) return true

    return tool.captionStatesReduction === true
  }),
)

/**
 * The viewer explains itself in English (the library never localises). In
 * English its own sentence is kept — it is the most exact; in any other
 * language the capability's catalog note is shown instead.
 */
const NOTE_KEYS: Record<string, string> = {
  isolate: 'isolate',
  layers: 'layers',
  animation: 'animation',
  crossSection: 'cross_section',
  condition: 'condition',
}

const notes = computed(() =>
  Object.entries(props.degraded).map(([capability, text]) => {
    const key = NOTE_KEYS[capability]
    return {
      capability,
      text: locale.value === 'en' || key === undefined ? text : t(`explore.tools.notes.${key}`),
    }
  }),
)

const AXES: UiOption<SectionAxis>[] = [
  { value: 'x', label: 'X' },
  { value: 'y', label: 'Y' },
  { value: 'z', label: 'Z' },
]

const axisHint = computed(() => t(`explore.tools.axis_hint_${props.section.axis}`))

const depthPercent = computed(() => n(Math.round(((props.section.offset + 1) / 2) * 100)))

const axis = computed<SectionAxis>({
  get: () => props.section.axis,
  set: (value) => emit('section', { axis: value }),
})

function onDepth(event: Event): void {
  const value = Number((event.target as HTMLInputElement).value)
  if (Number.isFinite(value)) emit('section', { offset: value })
}

/** Arrow keys walk the toolbar, as the `toolbar` role promises. */
function onToolbarKeydown(event: KeyboardEvent): void {
  const keys = ['ArrowDown', 'ArrowRight', 'ArrowUp', 'ArrowLeft', 'Home', 'End']
  if (!keys.includes(event.key)) return

  const buttons = [
    ...(event.currentTarget as HTMLElement).querySelectorAll<HTMLButtonElement>('button'),
  ]
  const index = buttons.indexOf(document.activeElement as HTMLButtonElement)
  let next = index

  if (event.key === 'Home') next = 0
  else if (event.key === 'End') next = buttons.length - 1
  else if (event.key === 'ArrowDown' || event.key === 'ArrowRight') next = index + 1
  else next = index - 1

  const target = buttons[(next + buttons.length) % buttons.length]
  if (target === undefined) return

  event.preventDefault()
  target.focus()
}

/** A click anywhere outside the rail and its popover closes the popover. */
function onDocumentPointer(event: PointerEvent): void {
  if (railRoot.value !== null && !railRoot.value.contains(event.target as Node)) {
    sectionOpen.value = false
  }
}

watch(sectionOpen, (open) => {
  if (typeof document === 'undefined') return
  if (open) document.addEventListener('pointerdown', onDocumentPointer)
  else document.removeEventListener('pointerdown', onDocumentPointer)
})

onBeforeUnmount(() => document.removeEventListener('pointerdown', onDocumentPointer))

/**
 * The phone strip scrolls sideways when the tools outnumber the width. A fade
 * on the trailing edge says "there is more" until the student reaches the end;
 * without it, Reset and Expand simply look absent.
 */
const strip = useTemplateRef<HTMLElement>('strip')
const stripClipped = ref(false)

function measureStrip(): void {
  const element = strip.value
  if (element === null) return
  stripClipped.value = element.scrollLeft + element.clientWidth < element.scrollWidth - 4
}

let stripObserver: ResizeObserver | null = null

onMounted(() => {
  measureStrip()
  if (typeof ResizeObserver !== 'undefined' && strip.value !== null) {
    stripObserver = new ResizeObserver(measureStrip)
    stripObserver.observe(strip.value)
  }
})

onBeforeUnmount(() => stripObserver?.disconnect())

watch(
  () => visible.value.length,
  () => void nextTick(measureStrip),
)

function setToolRef(key: string, element: unknown): void {
  if (key === 'section') sectionButton.value = element as HTMLButtonElement | null
}
</script>

<template>
  <!--
    Above the structure callout (z-20): on a phone-sized stage the callout can
    be as wide as the stage, and the controls must never end up under it.
  -->
  <div
    v-if="!disabled"
    class="pointer-events-none absolute z-30 flex max-md:inset-x-2 max-md:bottom-2 md:inset-y-0 md:left-3 md:items-center"
  >
    <div ref="railRoot" class="pointer-events-auto relative max-md:min-w-0 max-md:flex-1">
      <div
        ref="strip"
        class="flex gap-0.5 rounded-full bg-[var(--color-surface)] p-1.5 shadow-rail max-md:overflow-x-auto max-md:[scrollbar-width:none] md:w-[4.25rem] md:flex-col"
        :class="stripClipped ? 'rail-strip--more' : ''"
        role="toolbar"
        :aria-label="t('explore.tools.label')"
        @keydown="onToolbarKeydown"
        @scroll.passive="measureStrip"
      >
        <button
          v-for="tool in visible"
          :key="tool.key"
          :ref="(element) => setToolRef(tool.key, element)"
          type="button"
          class="flex shrink-0 cursor-pointer flex-col items-center gap-1 rounded-full px-1 py-1.5 transition-colors duration-[var(--duration-quick)] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[var(--color-accent-strong)] max-md:min-w-[3.5rem]"
          :class="
            tool.pressed === true
              ? 'bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]'
              : 'text-[var(--color-ink-soft)] hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)]'
          "
          :aria-pressed="tool.pressed === undefined ? undefined : tool.pressed"
          :aria-expanded="tool.expanded === undefined ? undefined : tool.expanded"
          :aria-controls="tool.key === 'section' ? 'viewer-section-controls' : undefined"
          :title="tool.hint"
          @click="tool.run()"
        >
          <Icon :name="tool.icon" class="size-5" />
          <span
            class="text-[0.625rem] leading-[1.15] font-medium [&:lang(bn)]:text-[0.6875rem] [&:lang(bn)]:leading-[1.3] md:max-w-[3.75rem] md:text-center"
            >{{ tool.caption }}</span
          >
        </button>
      </div>

      <!--
        The cut's controls, live: every change goes straight to the viewer.
        Outside the toolbar element so the phone strip's horizontal scroll
        cannot clip it.
      -->
      <div
        v-if="sectionOpen && layer === 'section'"
        id="viewer-section-controls"
        role="group"
        aria-labelledby="viewer-section-heading"
        class="atelier-rise-in absolute z-20 w-64 rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-overlay)] max-md:bottom-full max-md:left-0 max-md:mb-2 md:left-full md:top-1/2 md:ml-3 md:-translate-y-1/2"
        @keydown.esc.stop="closeSection"
      >
        <div class="flex items-center justify-between gap-2">
          <SectionLabel id="viewer-section-heading" tag="h3">
            {{ t('explore.tools.section_heading') }}
          </SectionLabel>
          <UiButton
            variant="ghost"
            size="sm"
            icon="close"
            :aria-label="t('explore.tools.section_close')"
            @click="closeSection"
          />
        </div>

        <div class="mt-3">
          <UiSegmented
            v-model="axis"
            :options="AXES"
            :label="t('explore.tools.axis_label')"
            size="sm"
            block
          />
          <p class="mt-1.5 text-xs text-[var(--color-ink-muted)]">{{ axisHint }}</p>
        </div>

        <label class="mt-4 block">
          <span class="flex items-center justify-between text-ui text-[var(--color-ink-soft)]">
            {{ t('explore.tools.depth') }}
            <span class="tabular-nums text-xs text-[var(--color-ink-muted)]">
              {{ depthPercent }}%
            </span>
          </span>
          <input
            type="range"
            min="-1"
            max="1"
            step="0.02"
            :value="section.offset"
            class="mt-2 w-full cursor-pointer accent-[var(--color-accent-strong)]"
            :aria-label="t('explore.tools.depth_label')"
            @input="onDepth"
          />
        </label>

        <UiButton variant="secondary" size="sm" block class="mt-4" @click="removeCut">
          {{ t('explore.tools.remove_cut') }}
        </UiButton>
      </div>
    </div>
  </div>

  <!--
    The viewer's own account of what it did instead of what the caption
    promises. Polite rather than assertive: it appears as a consequence of the
    student's click, so it must not interrupt them mid-sentence. Each note can
    be dismissed; it also goes on its own when the mode it describes is off.
  -->
  <ul
    v-if="!disabled && notes.length > 0"
    class="pointer-events-none absolute inset-x-2 bottom-[7rem] z-[27] list-none space-y-1 md:bottom-16 md:left-24 md:right-4 md:max-w-md"
    aria-live="polite"
  >
    <li
      v-for="note in notes"
      :key="note.capability"
      class="pointer-events-auto flex items-start gap-2 rounded-tile bg-[var(--color-surface)] py-2 pl-3 pr-1.5 text-xs leading-snug text-[var(--color-ink-soft)] shadow-card"
    >
      <Icon name="info" class="mt-px size-3.5 shrink-0 text-[var(--color-info-ink)]" />
      <span class="min-w-0 flex-1">{{ note.text }}</span>
      <button
        type="button"
        class="-my-0.5 shrink-0 cursor-pointer rounded-full p-1 text-[var(--color-ink-muted)] transition-colors hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)]"
        :aria-label="t('explore.tools.dismiss_note')"
        @click="emit('dismiss-note', note.capability)"
      >
        <Icon name="close" class="size-3" />
      </button>
    </li>
  </ul>
</template>

<style scoped>
.rail-strip--more {
  mask-image: linear-gradient(to right, #000 calc(100% - 2.5rem), transparent);
}
</style>
