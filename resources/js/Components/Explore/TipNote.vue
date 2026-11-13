<script setup lang="ts">
import { onMounted, ref } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'

/**
 * The canvas tip note — handover 15 Phase 3.
 *
 * A sticky note in the corner of the stage, carrying the two interactions that
 * have no button: orbit and pan are `OrbitControls` gestures, and the viewer
 * exposes no command for either, so this is where they are taught rather than
 * on a rail button wired to nothing (see ToolRail).
 *
 * Dismissal persists per browser. `localStorage` can throw outright in private
 * mode or with site data blocked, so every access is guarded and a failure
 * simply means the note comes back next time — which is the harmless direction
 * to fail in.
 */
const STORAGE_KEY = 'anatolab.explore.tip-dismissed'

const { t } = useI18n()

const dismissed = ref(true)

/*
 | Starts dismissed and is revealed on mount, not the other way round: reading
 | storage during setup would render the note for one frame on a server-rendered
 | pass and then tear it away, which reads as a flicker rather than a dismissal.
 */
onMounted(() => {
  try {
    dismissed.value = localStorage.getItem(STORAGE_KEY) === '1'
  } catch {
    dismissed.value = false
  }
})

function dismiss(): void {
  dismissed.value = true

  try {
    localStorage.setItem(STORAGE_KEY, '1')
  } catch {
    // Nothing to do: the note is gone for this page view and will return.
  }
}
</script>

<template>
  <!--
    Two sizes. From sm up it is the sticky note of the reference; on a phone the
    stage is small enough that the note would sit on the model, so it shrinks to
    one line along the top edge, with the same content minus pan (a two-finger
    gesture a phone user already knows).
  -->
  <div
    v-if="!dismissed"
    class="absolute z-10 flex items-start gap-2 border border-[var(--color-note-edge)] bg-[var(--color-note)] shadow-card max-sm:left-2 max-sm:right-2 max-sm:top-2 max-sm:items-center max-sm:rounded-full max-sm:py-1 max-sm:pl-3 max-sm:pr-1 sm:right-3 sm:top-3 sm:max-w-[15rem] sm:rotate-[0.6deg] sm:rounded-tile sm:px-3 sm:py-2.5"
  >
    <div class="min-w-0 flex-1">
      <p
        class="flex items-center gap-1.5 text-label uppercase text-[var(--color-warning-ink)] max-sm:hidden"
      >
        <Icon name="lightbulb" class="size-3.5" />
        {{ t('explore.tip.title') }}
      </p>
      <ul
        class="mt-1 space-y-0.5 font-body text-[0.8125rem] leading-snug text-[var(--color-ink)] max-sm:hidden"
      >
        <li>{{ t('explore.tip.drag') }}</li>
        <li>{{ t('explore.tip.pan') }}</li>
        <li>{{ t('explore.tip.click') }}</li>
      </ul>
      <p class="flex items-center gap-1.5 text-xs leading-snug text-[var(--color-ink)] sm:hidden">
        <Icon name="lightbulb" class="size-3.5 shrink-0 text-[var(--color-warning-ink)]" />
        <span class="min-w-0">{{ t('explore.tip.short') }}</span>
      </p>
    </div>

    <button
      type="button"
      class="-mr-1 -mt-0.5 shrink-0 cursor-pointer rounded-full p-1 text-[var(--color-ink-soft)] transition-colors hover:bg-[var(--color-note-edge)] hover:text-[var(--color-ink)] focus-visible:outline-2 focus-visible:outline-[var(--color-accent-strong)] max-sm:m-0 max-sm:p-1.5"
      :aria-label="t('explore.tip.dismiss')"
      @click="dismiss"
    >
      <Icon name="close" class="size-3.5" />
    </button>
  </div>
</template>
