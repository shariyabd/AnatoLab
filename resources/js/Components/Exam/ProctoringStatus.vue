<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import CameraPreview from '@/Components/Exam/CameraPreview.vue'
import { INTEGRITY_LABELS, type Proctoring } from '@/composables/useProctoring'
import { useI18n } from '@/i18n'
import type { IntegrityEventType } from '@/types/exams'

/**
 * The "Proctoring active" pill, the optional camera tile, and the
 * non-blocking integrity toast.
 *
 * The toast is a status, not an alert and not a dialog: it tells the student
 * what was logged and gets out of the way after a few seconds. The camera
 * tile reports presence only when the browser has an on-device FaceDetector;
 * otherwise it says "Camera active" and claims nothing more.
 */
const props = defineProps<{ proctoring: Proctoring }>()

const { t, n } = useI18n()

const events = computed(() => props.proctoring.eventCount.value)
const camera = computed(() => props.proctoring.cameraState.value)
const presence = computed(() => props.proctoring.presence.value)
const showCamera = ref(true)

const presenceText = computed(() => {
  if (camera.value !== 'active') return null
  if (!props.proctoring.faceDetectionSupported) return t('exams.proctoring.camera_active')
  if (presence.value === 'present') return t('exams.proctoring.in_view')
  if (presence.value === 'absent') return t('exams.proctoring.no_face')

  return t('exams.proctoring.checking')
})

const toast = ref<string | null>(null)
let toastTimer: ReturnType<typeof setTimeout> | null = null

function showToast(type: IntegrityEventType): void {
  toast.value = t('exams.proctoring.logged', { event: t(INTEGRITY_LABELS[type]) })
  if (toastTimer !== null) clearTimeout(toastTimer)
  toastTimer = setTimeout(() => {
    toast.value = null
  }, 4500)
}

watch(events, (count, previous) => {
  const last = props.proctoring.lastEvent.value
  if (count > previous && last !== null) showToast(last)
})

function onVideo(video: HTMLVideoElement): void {
  props.proctoring.watchPresence(video)
}

onBeforeUnmount(() => {
  if (toastTimer !== null) clearTimeout(toastTimer)
})
</script>

<template>
  <div class="inline-flex items-center gap-2">
    <span
      class="inline-flex h-8 items-center gap-1.5 rounded-full bg-[var(--color-info-soft)] px-3 text-[0.75rem] font-semibold text-[var(--color-info-ink)]"
      :aria-label="t('exams.proctoring.active_label', { count: events })"
    >
      <span class="relative flex size-2" aria-hidden="true">
        <span
          class="absolute inline-flex size-full rounded-full bg-[var(--color-info-ink)] opacity-60 motion-safe:animate-ping"
        />
        <span class="relative inline-flex size-2 rounded-full bg-[var(--color-info-ink)]" />
      </span>
      <span class="hidden sm:inline">{{ t('exams.proctoring.active') }}</span>
      <span
        v-if="events > 0"
        class="rounded-full bg-[var(--color-warning-soft)] px-1.5 tabular-nums text-[var(--color-warning-ink)]"
      >
        {{ n(events) }}
      </span>
    </span>

    <button
      v-if="camera === 'active'"
      type="button"
      class="inline-flex size-8 cursor-pointer items-center justify-center rounded-full text-[var(--color-ink-soft)] hover:bg-[var(--color-surface-sunk)]"
      :aria-label="
        showCamera ? t('exams.proctoring.hide_camera') : t('exams.proctoring.show_camera')
      "
      :aria-pressed="showCamera ? 'true' : 'false'"
      @click="showCamera = !showCamera"
    >
      <Icon :name="showCamera ? 'camera' : 'camera-off'" class="size-4" />
    </button>
  </div>

  <Teleport to="body">
    <div
      v-if="camera === 'active'"
      v-show="showCamera"
      class="fixed bottom-3 left-3 z-50 w-24 overflow-hidden sm:bottom-4 sm:left-4 rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface)] shadow-[var(--shadow-lift)] sm:w-40"
    >
      <div class="aspect-[4/3] bg-[var(--color-surface-sunk)]">
        <CameraPreview :stream="proctoring.stream.value" @ready="onVideo" />
      </div>
      <p
        class="flex items-center gap-1.5 px-2 py-1.5 text-[0.6875rem] font-medium text-[var(--color-ink-soft)]"
      >
        <span
          class="size-1.5 rounded-full"
          :class="
            presence === 'absent' ? 'bg-[var(--color-danger-ink)]' : 'bg-[var(--color-success-ink)]'
          "
          aria-hidden="true"
        />
        {{ presenceText }}
      </p>
    </div>
    <!-- Phones: room below the page so the last answers can scroll clear of the tile. -->
    <div
      v-if="camera === 'active' && showCamera"
      class="h-36 sm:hidden"
      aria-hidden="true"
      data-camera-spacer
    />

    <div
      class="pointer-events-none fixed inset-x-0 top-3 z-[60] flex justify-center px-4 sm:top-20"
      role="status"
      aria-live="polite"
    >
      <Transition
        enter-active-class="transition duration-[var(--duration-base)] ease-[var(--ease-atelier)]"
        leave-active-class="transition duration-[var(--duration-quick)]"
        enter-from-class="opacity-0 -translate-y-2"
        leave-to-class="opacity-0"
      >
        <p
          v-if="toast"
          class="pointer-events-auto flex max-w-md items-center gap-2.5 rounded-full border border-[var(--color-warning-ink)]/25 bg-[var(--color-warning-soft)] px-4 py-2.5 text-ui font-medium text-[var(--color-warning-ink)] shadow-[var(--shadow-lift)]"
        >
          <Icon name="alert" class="size-4 shrink-0" />
          <span>{{ toast }}</span>
        </p>
      </Transition>
    </div>
  </Teleport>
</template>
