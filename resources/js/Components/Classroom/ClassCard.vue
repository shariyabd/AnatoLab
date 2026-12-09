<script setup lang="ts">
import { UiBadge, UiCard } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { TeacherClassroom } from '@/types/classroom'

/**
 * One class on the teacher's home page (handover 44).
 */
defineProps<{ classroom: TeacherClassroom }>()

const { t } = useI18n()
</script>

<template>
  <UiCard
    :href="`/teach/classes/${classroom.uuid}`"
    interactive
    padding="md"
    data-testid="class-card"
  >
    <div class="flex items-start justify-between gap-3">
      <h2 class="font-display text-[1.25rem] font-semibold text-[var(--color-ink)]">
        {{ classroom.name }}
      </h2>
      <UiBadge v-if="classroom.archived" size="sm" tone="neutral">
        {{ t('classroom.teach.archived') }}
      </UiBadge>
      <UiBadge v-else-if="!classroom.joinEnabled" size="sm" tone="warning">
        {{ t('classroom.teach.join_closed') }}
      </UiBadge>
    </div>
    <p v-if="classroom.description" class="mt-2 line-clamp-2 text-[var(--color-ink-soft)]">
      {{ classroom.description }}
    </p>
    <p class="mt-3 text-[0.8125rem] text-[var(--color-ink-muted)]">
      {{ t('classroom.teach.members', { count: classroom.memberCount }) }} ·
      {{ t('classroom.teach.lessons', { count: classroom.lessonCount }) }}
    </p>
    <p class="mt-1 text-[0.8125rem] text-[var(--color-ink-muted)]">
      {{ t('classroom.teach.taught_by', { name: classroom.teacherName }) }}
    </p>
  </UiCard>
</template>
