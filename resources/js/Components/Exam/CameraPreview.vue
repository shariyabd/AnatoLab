<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue'
import { useI18n } from '@/i18n'

/**
 * A mirrored, muted, local-only preview of the student's camera.
 *
 * The stream is attached with `srcObject` and nothing else touches it: no
 * canvas capture, no recorder, no upload. The parent may ask for the element
 * (for the on-device FaceDetector) through the `ready` event.
 */
const props = defineProps<{ stream: MediaStream | null }>()
const emit = defineEmits<{ ready: [video: HTMLVideoElement] }>()

const { t } = useI18n()
const video = ref<HTMLVideoElement | null>(null)

watch(
  [video, () => props.stream],
  ([element, stream]) => {
    if (element === null) return
    if (element.srcObject !== stream) element.srcObject = stream
    if (stream !== null) {
      void element.play?.()?.catch(() => undefined)
      emit('ready', element)
    }
  },
  { immediate: true },
)

onBeforeUnmount(() => {
  if (video.value !== null) video.value.srcObject = null
})
</script>

<template>
  <video
    ref="video"
    class="h-full w-full -scale-x-100 object-cover"
    autoplay
    muted
    playsinline
    :aria-label="t('exams.proctoring.camera_preview_label')"
  />
</template>
