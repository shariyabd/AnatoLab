<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import ClassCard from '@/Components/Classroom/ClassCard.vue'
import { UiButton, UiEmptyState, UiPageHeader } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { TeacherClassroom } from '@/types/classroom'

/**
 * The teacher's home (handover 44): one card per class.
 */
defineProps<{
  classes: TeacherClassroom[]
  canCreate: boolean
  canManageTeachers: boolean
}>()

const { t } = useI18n()
</script>

<template>
  <Head :title="t('classroom.teach.head_title')" />

  <UiPageHeader
    :eyebrow="t('classroom.teach.eyebrow')"
    :title="t('classroom.teach.title')"
    :lead="t('classroom.teach.lead')"
  >
    <template #actions>
      <UiButton v-if="canManageTeachers" href="/admin/teachers" variant="ghost" icon="users">
        {{ t('classroom.teach.manage_teachers') }}
      </UiButton>
      <UiButton v-if="canCreate" href="/teach/classes/create" icon="plus">
        {{ t('classroom.teach.new_class') }}
      </UiButton>
    </template>
  </UiPageHeader>

  <div v-if="classes.length > 0" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <ClassCard v-for="classroom in classes" :key="classroom.uuid" :classroom="classroom" />
  </div>
  <UiEmptyState
    v-else
    icon="users"
    :title="t('classroom.teach.empty_title')"
    :description="t('classroom.teach.empty_description')"
  />
</template>
