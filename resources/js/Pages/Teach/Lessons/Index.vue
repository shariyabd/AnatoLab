<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import AdminTable from '@/Components/Admin/AdminTable.vue'
import StatusBadge from '@/Components/Admin/StatusBadge.vue'
import { UiButton, UiEmptyState, UiPageHeader } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { TeacherLesson } from '@/types/classroom'

/**
 * A class's own lessons (handover 44), on the admin lesson table components.
 */
const props = defineProps<{
  classroom: { uuid: string; name: string }
  lessons: TeacherLesson[]
  canCreate: boolean
}>()

const { t, n } = useI18n()

const base = `/teach/classes/${props.classroom.uuid}`
</script>

<template>
  <Head :title="t('classroom.lessons.head_title')" />

  <Link
    :href="base"
    class="inline-flex items-center gap-1.5 text-label uppercase text-[var(--color-ink-soft)] hover:text-[var(--color-ink)]"
  >
    <Icon name="arrow-left" class="size-3.5" />
    {{ t('classroom.lessons.back') }}
  </Link>

  <UiPageHeader
    :title="t('classroom.lessons.title', { name: classroom.name })"
    :lead="t('classroom.lessons.lead')"
  >
    <template #actions>
      <UiButton v-if="canCreate" :href="`${base}/lessons/create`" icon="plus">
        {{ t('classroom.lessons.new') }}
      </UiButton>
    </template>
  </UiPageHeader>

  <AdminTable :label="t('classroom.lessons.head_title')" :is-empty="lessons.length === 0">
    <thead>
      <tr>
        <th scope="col">{{ t('classroom.lessons.col_title') }}</th>
        <th scope="col">{{ t('classroom.lessons.col_organ') }}</th>
        <th scope="col">{{ t('classroom.lessons.col_steps') }}</th>
        <th scope="col">{{ t('classroom.lessons.col_status') }}</th>
        <th scope="col">{{ t('classroom.lessons.col_author') }}</th>
        <th scope="col">
          <span class="sr-only">{{ t('classroom.lessons.edit') }}</span>
        </th>
      </tr>
    </thead>
    <tbody>
      <tr v-for="lesson in lessons" :key="lesson.id" data-testid="teacher-lesson">
        <td>
          <p class="font-medium text-[var(--color-ink)]">{{ lesson.title }}</p>
          <p class="font-mono text-[0.75rem] text-[var(--color-ink-muted)]">{{ lesson.slug }}</p>
        </td>
        <td>{{ lesson.organName }}</td>
        <td class="tabular-nums">{{ n(lesson.stepCount) }}</td>
        <td><StatusBadge :status="lesson.status" :label="lesson.statusLabel" /></td>
        <td>{{ lesson.authorName }}</td>
        <td>
          <div class="flex justify-end">
            <UiButton
              :href="`${base}/lessons/${lesson.slug}/edit`"
              variant="ghost"
              size="sm"
              icon="edit"
            >
              {{ t('classroom.lessons.edit') }}
            </UiButton>
          </div>
        </td>
      </tr>
    </tbody>
    <template #empty>
      <UiEmptyState compact icon="book-open" :title="t('classroom.lessons.empty_title')" />
    </template>
  </AdminTable>
</template>
