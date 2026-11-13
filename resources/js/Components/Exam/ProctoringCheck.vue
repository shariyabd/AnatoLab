<script setup lang="ts">
import { computed, ref } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiBadge, UiButton, UiModal, UiSwitch } from '@/Components/Ui'
import CameraPreview from '@/Components/Exam/CameraPreview.vue'
import type { Proctoring } from '@/composables/useProctoring'
import { useI18n } from '@/i18n'

/**
 * The pre-exam check for a proctored sitting: say exactly what is watched,
 * get consent, go fullscreen, and offer an optional camera preview.
 *
 * The privacy note is the point of this dialog, not a footnote to it. The
 * camera is preview-only: it is never recorded, never uploaded, and the
 * presence check (where the browser supports it) runs on this device.
 */
const props = defineProps<{
  proctoring: Proctoring
  title: string
  starting?: boolean
}>()

const open = defineModel<boolean>('open', { required: true })
const emit = defineEmits<{ begin: []; leave: [] }>()

const { t } = useI18n()
const consent = ref(false)

const camera = computed(() => props.proctoring.cameraState.value)
const fullscreen = computed(() => props.proctoring.isFullscreen.value)

const MONITORED = [
  { icon: 'eye-off', key: 'tab' },
  { icon: 'maximize', key: 'fullscreen' },
  { icon: 'copy', key: 'clipboard' },
] as const

async function begin(): Promise<void> {
  if (!consent.value) return
  if (props.proctoring.fullscreenSupported && !fullscreen.value) {
    await props.proctoring.enterFullscreen()
  }
  emit('begin')
}
</script>

<template>
  <UiModal
    v-model:open="open"
    :title="t('exams.proctoring.check_title', { title })"
    :description="t('exams.proctoring.check_body')"
    size="lg"
    :dismissible="false"
    hide-close
  >
    <div class="grid gap-6 md:grid-cols-[minmax(0,1fr)_14rem]">
      <div class="space-y-5">
        <div>
          <p class="atelier-eyebrow mb-2">{{ t('exams.proctoring.monitored') }}</p>
          <ul class="space-y-2" role="list">
            <li v-for="item in MONITORED" :key="item.key" class="flex items-center gap-2.5 text-ui">
              <span
                class="flex size-7 items-center justify-center rounded-full bg-[var(--color-surface-sunk)] text-[var(--color-ink-soft)]"
                aria-hidden="true"
              >
                <Icon :name="item.icon" class="size-3.5" />
              </span>
              {{ t(`exams.proctoring.monitor_${item.key}`) }}
            </li>
          </ul>
          <p class="mt-2 text-[0.8125rem] text-[var(--color-ink-soft)]">
            {{ t('exams.proctoring.logged_note') }}
          </p>
        </div>

        <div
          class="rounded-tile border border-[var(--color-info-ink)]/25 bg-[var(--color-info-soft)] px-4 py-3 text-[0.8125rem] leading-relaxed text-[var(--color-info-ink)]"
        >
          <p class="flex items-center gap-2 font-semibold">
            <Icon name="shield-check" class="size-4" />
            {{ t('exams.proctoring.privacy_title') }}
          </p>
          <p class="mt-1">
            {{ t('exams.proctoring.privacy_body') }}
          </p>
        </div>

        <UiSwitch v-model="consent" :label="t('exams.proctoring.consent')" />
      </div>

      <div class="space-y-3">
        <p class="atelier-eyebrow">{{ t('exams.proctoring.camera_optional') }}</p>
        <div
          class="relative aspect-[4/3] overflow-hidden rounded-tile bg-[var(--color-surface-sunk)]"
        >
          <CameraPreview v-if="camera === 'active'" :stream="proctoring.stream.value" />
          <div
            v-else
            class="flex h-full flex-col items-center justify-center gap-2 p-3 text-center text-[0.75rem] text-[var(--color-ink-soft)]"
          >
            <Icon :name="camera === 'denied' ? 'camera-off' : 'camera'" class="size-6" />
            <span v-if="camera === 'denied'">{{ t('exams.proctoring.camera_denied') }}</span>
            <span v-else-if="camera === 'unavailable'">{{
              t('exams.proctoring.camera_unavailable')
            }}</span>
            <span v-else-if="camera === 'requesting'">{{
              t('exams.proctoring.camera_requesting')
            }}</span>
            <span v-else>{{ t('exams.proctoring.camera_off') }}</span>
          </div>
        </div>
        <UiButton
          v-if="camera !== 'active' && proctoring.cameraSupported"
          variant="secondary"
          size="sm"
          block
          icon="camera"
          :loading="camera === 'requesting'"
          @click="proctoring.requestCamera()"
        >
          {{ t('exams.proctoring.preview_on') }}
        </UiButton>
        <UiButton
          v-else-if="camera === 'active'"
          variant="ghost"
          size="sm"
          block
          icon="camera-off"
          @click="proctoring.releaseCamera()"
        >
          {{ t('exams.proctoring.preview_off') }}
        </UiButton>

        <div class="flex items-center justify-between gap-2 pt-1">
          <span class="text-[0.8125rem] text-[var(--color-ink-soft)]">{{
            t('exams.proctoring.fullscreen')
          }}</span>
          <UiBadge v-if="!proctoring.fullscreenSupported" tone="neutral" size="sm">{{
            t('exams.proctoring.not_supported')
          }}</UiBadge>
          <UiBadge v-else-if="fullscreen" tone="success" size="sm" icon="check">{{
            t('exams.proctoring.on')
          }}</UiBadge>
          <UiButton
            v-else
            variant="soft"
            size="sm"
            icon="maximize"
            @click="proctoring.enterFullscreen()"
          >
            {{ t('exams.proctoring.enter') }}
          </UiButton>
        </div>
      </div>
    </div>

    <template #footer>
      <UiButton variant="ghost" @click="emit('leave')">{{
        t('exams.proctoring.not_now')
      }}</UiButton>
      <UiButton
        icon-right="arrow-right"
        :disabled="!consent"
        :loading="starting"
        sound="open"
        @click="begin"
      >
        {{ t('exams.proctoring.begin') }}
      </UiButton>
    </template>
  </UiModal>
</template>
