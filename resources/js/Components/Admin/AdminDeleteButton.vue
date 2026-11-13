<script setup lang="ts">
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { UiButton, UiModal } from '@/Components/Ui'
import { useI18n } from '@/i18n'

/**
 * "Delete" for an admin edit screen, behind a confirmation dialog.
 *
 * The destroy routes for lessons, missions and questions existed with no way
 * to reach them from the UI. Deleting is irreversible, so it always asks
 * first; the server redirects back to the listing with a flash message.
 */
const props = defineProps<{
  /** The resource URL the DELETE goes to, e.g. `/admin/lessons/heart-tour`. */
  href: string
  /**
   * What is being deleted. Picks the dialog's title, consequence sentence and
   * confirm label from `admin.delete.<kind>.*` — whole sentences per kind,
   * because Bangla does not compose "Delete this {noun}?" the way English does.
   */
  kind: 'lesson' | 'question' | 'mission'
}>()

const { t } = useI18n()

const open = ref(false)
const deleting = ref(false)

function destroy(): void {
  deleting.value = true
  router.delete(props.href, {
    onFinish: () => {
      deleting.value = false
      open.value = false
    },
  })
}
</script>

<template>
  <UiButton variant="ghost" icon="trash" class="admin-delete" @click="open = true">
    {{ t('admin.delete.button') }}
  </UiButton>

  <UiModal
    v-model:open="open"
    :title="t(`admin.delete.${kind}.title`)"
    :description="t(`admin.delete.${kind}.description`)"
    size="sm"
  >
    <template #footer="{ close }">
      <UiButton variant="ghost" :disabled="deleting" @click="close">
        {{ t('admin.delete.keep') }}
      </UiButton>
      <UiButton variant="danger" icon="trash" :loading="deleting" @click="destroy">
        {{ t(`admin.delete.${kind}.confirm`) }}
      </UiButton>
    </template>
  </UiModal>
</template>

<style scoped>
.admin-delete {
  color: var(--color-danger-ink);
}
</style>
