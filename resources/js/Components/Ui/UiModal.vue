<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, useId, watch } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { lockScroll, trapFocus } from '@/lib/focusTrap'
import { playCue } from '@/lib/sound'
import { useI18n } from '@/i18n'

/**
 * The dialog — handover 18 (C7).
 *
 * `v-model:open`. Teleported to <body> so no ancestor's overflow or stacking
 * context can clip it. role="dialog" + aria-modal, labelled by its title.
 * While open: focus is trapped inside (Tab cycles), Escape closes, the page
 * behind does not scroll, and on close focus returns to whatever opened it.
 *
 * Slots: default (body), `footer` (right-aligned action row), `header`
 * (replaces the title block entirely — keep an element with the `titleId`
 * the slot receives, so the dialog stays labelled).
 */
const props = withDefaults(
  defineProps<{
    title: string
    description?: string | null
    size?: 'sm' | 'md' | 'lg' | 'xl'
    /** Close when the backdrop is clicked. Off for anything with unsaved input. */
    dismissible?: boolean
    /** Hide the × button (a forced choice). Escape still closes when dismissible. */
    hideClose?: boolean
    /** Accessible name of the × button; defaults to `common.close_dialog`. */
    closeLabel?: string | null
  }>(),
  { description: null, size: 'md', dismissible: true, hideClose: false, closeLabel: null },
)

/**
 * Handover 19: the × button's name follows the locale. UiModal is mounted by
 * many specs whose Inertia mock may not provide `usePage`, so a missing page
 * (or a catalog without the key) falls back to English instead of throwing.
 */
function closeLabelLookup(): () => string {
  try {
    const { t } = useI18n()

    return () => {
      const text = t('common.close_dialog')

      return text === 'common.close_dialog' ? 'Close dialog' : text
    }
  } catch {
    return () => 'Close dialog'
  }
}

const defaultCloseLabel = closeLabelLookup()

const open = defineModel<boolean>('open', { default: false })

const emit = defineEmits<{ close: [] }>()

const titleId = `ui-modal-${useId()}`
const panel = ref<HTMLElement | null>(null)

let releaseFocus: (() => void) | null = null
let releaseScroll: (() => void) | null = null

const WIDTHS = { sm: 'max-w-sm', md: 'max-w-lg', lg: 'max-w-2xl', xl: 'max-w-4xl' } as const

function close(): void {
  if (!open.value) return

  open.value = false
  emit('close')
}

function onBackdrop(): void {
  if (props.dismissible) close()
}

function release(): void {
  releaseFocus?.()
  releaseScroll?.()
  releaseFocus = null
  releaseScroll = null
}

watch(
  open,
  async (isOpen) => {
    if (!isOpen) {
      release()

      return
    }

    await nextTick()

    if (panel.value === null) return

    playCue('open')
    releaseScroll = lockScroll()
    releaseFocus = trapFocus(panel.value, {
      onEscape: () => {
        if (props.dismissible) close()
      },
    })
  },
  { immediate: true },
)

onBeforeUnmount(release)
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition-opacity duration-[var(--duration-base)] ease-[var(--ease-atelier)]"
      leave-active-class="transition-opacity duration-[var(--duration-quick)] ease-in"
      enter-from-class="opacity-0"
      leave-to-class="opacity-0"
    >
      <div
        v-if="open"
        class="fixed inset-0 z-[70] flex justify-center overflow-y-auto p-3 [align-items:safe_flex-end] sm:p-6 sm:[align-items:safe_center]"
      >
        <div
          class="fixed inset-0 bg-[rgb(42_35_32/0.38)] backdrop-blur-[2px]"
          aria-hidden="true"
          @click="onBackdrop"
        />

        <div
          ref="panel"
          role="dialog"
          aria-modal="true"
          :aria-labelledby="titleId"
          :aria-describedby="description ? `${titleId}-description` : undefined"
          class="relative w-full rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)] shadow-[var(--shadow-overlay)] outline-none [animation:atelier-pop-in_var(--duration-slow)_var(--ease-atelier)_both]"
          :class="WIDTHS[size]"
        >
          <slot name="header" :title-id="titleId" :close="close">
            <div class="flex items-start gap-4 px-6 pt-6">
              <div class="min-w-0 flex-1">
                <h2 :id="titleId" class="font-display text-[1.375rem] leading-tight font-semibold">
                  {{ title }}
                </h2>
                <p
                  v-if="description"
                  :id="`${titleId}-description`"
                  class="mt-1.5 text-ui text-[var(--color-ink-soft)]"
                >
                  {{ description }}
                </p>
              </div>
              <button
                v-if="!hideClose"
                type="button"
                class="-mt-1 -mr-2 inline-flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-full text-[var(--color-ink-soft)] transition-colors hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)]"
                :aria-label="closeLabel ?? defaultCloseLabel()"
                @click="close"
              >
                <Icon name="x" class="size-5" />
              </button>
            </div>
          </slot>

          <div class="px-6 py-5">
            <slot :close="close" />
          </div>

          <div
            v-if="$slots.footer"
            class="flex flex-col-reverse items-stretch gap-2 rounded-b-card border-t border-[var(--color-hairline)] bg-[var(--color-paper)] px-6 py-4 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end"
          >
            <slot name="footer" :close="close" />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
