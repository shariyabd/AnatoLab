<script setup lang="ts">
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import AdminPagination from '@/Components/Admin/AdminPagination.vue'
import AdminTable from '@/Components/Admin/AdminTable.vue'
import StatusBadge from '@/Components/Admin/StatusBadge.vue'
import { UiBadge, UiButton, UiEmptyState } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AdminLesson, Paginated } from '@/types/admin'

/**
 * The lesson list, drafts included.
 *
 * A lesson on a draft organ is flagged: it can be published and still be
 * invisible, because the library requires both to be published. Saying so here
 * saves an admin wondering why the lesson they just published is missing.
 */
defineProps<{ lessons: Paginated<AdminLesson> }>()

const { t, n } = useI18n()

const pending = ref<string | null>(null)

function toggleStatus(lesson: AdminLesson): void {
  pending.value = lesson.id
  router.patch(
    `/admin/lessons/${lesson.slug}/status`,
    { status: lesson.status === 'published' ? 'draft' : 'published' },
    { preserveScroll: true, onFinish: () => (pending.value = null) },
  )
}
</script>

<template>
  <AdminPage :title="t('admin.lessons.title')" :description="t('admin.lessons.description')">
    <template #actions>
      <UiButton href="/admin/lessons/create" icon="plus">{{ t('admin.lessons.new') }}</UiButton>
    </template>

    <AdminTable :label="t('admin.lessons.title')" :is-empty="lessons.data.length === 0">
      <thead>
        <tr>
          <th scope="col">{{ t('admin.common.title') }}</th>
          <th scope="col">{{ t('admin.common.organ') }}</th>
          <th scope="col">{{ t('admin.common.steps') }}</th>
          <th scope="col">{{ t('admin.common.status') }}</th>
          <th scope="col">
            <span class="sr-only">{{ t('admin.common.actions') }}</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="lesson in lessons.data" :key="lesson.id">
          <td>
            <p class="font-medium text-[var(--color-ink)]">
              {{ lesson.localizedTitle ?? lesson.title }}
            </p>
            <p class="font-mono text-[0.75rem] text-[var(--color-ink-muted)]">{{ lesson.slug }}</p>
          </td>
          <td>
            <div class="flex flex-wrap items-center gap-2">
              {{ lesson.organ?.name ?? t('admin.dash') }}
              <UiBadge
                v-if="lesson.organ?.status === 'draft'"
                tone="warning"
                size="sm"
                icon="alert"
              >
                {{ t('admin.lessons.organ_draft') }}
              </UiBadge>
            </div>
          </td>
          <td class="tabular-nums">{{ n(lesson.stepCount) }}</td>
          <td><StatusBadge :status="lesson.status" :label="lesson.statusLabel" /></td>
          <td>
            <div class="flex justify-end gap-1">
              <UiButton
                :href="`/admin/lessons/${lesson.slug}/edit`"
                variant="ghost"
                size="sm"
                icon="edit"
              >
                {{ t('admin.common.edit') }}
              </UiButton>
              <UiButton
                variant="soft"
                size="sm"
                :loading="pending === lesson.id"
                @click="toggleStatus(lesson)"
              >
                {{
                  lesson.status === 'published'
                    ? t('admin.common.unpublish')
                    : t('admin.common.publish')
                }}
              </UiButton>
            </div>
          </td>
        </tr>
      </tbody>
      <template #empty>
        <UiEmptyState compact icon="book-open" :title="t('admin.lessons.empty_title')" />
      </template>
    </AdminTable>

    <AdminPagination :page="lessons" />
  </AdminPage>
</template>
