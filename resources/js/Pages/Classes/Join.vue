<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { UiButton, UiCard, UiEmptyState, UiInput, UiModal, UiPageHeader } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { StudentClassroom } from '@/types/classroom'

/**
 * Join a class by code, and the student's classes with their lessons
 * (handover 44).
 *
 * A wrong code comes back as one generic validation message from the server;
 * this page never learns, and so never shows, which class a code belonged to.
 */
defineProps<{ classes: StudentClassroom[] }>()

const { t } = useI18n()

const form = useForm({ code: '' })
const leaving = ref<StudentClassroom | null>(null)

const leaveOpen = computed({
  get: () => leaving.value !== null,
  set: (open: boolean) => {
    if (!open) leaving.value = null
  },
})

function join(): void {
  form.post('/classes/join', { preserveScroll: true, onSuccess: () => form.reset('code') })
}

function leave(): void {
  if (leaving.value === null) return

  router.delete(`/classes/${leaving.value.id}/membership`, {
    preserveScroll: true,
    onFinish: () => (leaving.value = null),
  })
}
</script>

<template>
  <Head :title="t('classroom.join.head_title')" />

  <UiPageHeader
    :eyebrow="t('classroom.join.eyebrow')"
    :title="t('classroom.join.title')"
    :lead="t('classroom.join.lead')"
  />

  <UiCard padding="lg" class="max-w-xl">
    <form class="flex flex-col gap-4 sm:flex-row sm:items-end" novalidate @submit.prevent="join">
      <UiInput
        id="class-code"
        v-model="form.code"
        class="flex-1 font-mono uppercase"
        :label="t('classroom.join.code')"
        :placeholder="t('classroom.join.code_placeholder')"
        autocomplete="off"
        required
        :error="form.errors.code ?? null"
      />
      <UiButton
        type="submit"
        icon="arrow-right"
        :loading="form.processing"
        data-testid="join-submit"
      >
        {{ t('classroom.join.submit') }}
      </UiButton>
    </form>
  </UiCard>

  <section class="mt-10" aria-labelledby="your-classes">
    <h2 id="your-classes" class="mb-4 font-display text-[1.5rem] font-semibold">
      {{ t('classroom.join.your_classes') }}
    </h2>

    <div v-if="classes.length > 0" class="grid gap-4 md:grid-cols-2">
      <UiCard
        v-for="classroom in classes"
        :key="classroom.id"
        padding="md"
        data-testid="student-class"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <h3 class="font-display text-[1.25rem] font-semibold">{{ classroom.name }}</h3>
            <p class="text-[0.8125rem] text-[var(--color-ink-muted)]">
              {{ t('classroom.join.teacher', { name: classroom.teacherName }) }}
            </p>
          </div>
          <UiButton variant="ghost" size="sm" data-testid="leave" @click="leaving = classroom">
            {{ t('classroom.join.leave') }}
          </UiButton>
        </div>

        <h4 class="mt-4 text-label uppercase text-[var(--color-ink-soft)]">
          {{ t('classroom.join.lessons') }}
        </h4>
        <ul v-if="(classroom.lessons ?? []).length > 0" class="mt-2 space-y-1">
          <li v-for="lesson in classroom.lessons" :key="lesson.slug">
            <Link
              :href="`/lessons/${lesson.slug}`"
              class="text-[var(--color-accent-ink)] underline-offset-2 hover:underline"
            >
              {{ lesson.title }}
            </Link>
            <span class="text-[0.8125rem] text-[var(--color-ink-muted)]">
              · {{ t('classroom.join.minutes', { count: lesson.estimatedMinutes }) }}
            </span>
          </li>
        </ul>
        <p v-else class="mt-2 text-[0.8125rem] text-[var(--color-ink-muted)]">
          {{ t('classroom.join.no_lessons') }}
        </p>
      </UiCard>
    </div>
    <UiEmptyState v-else compact icon="users" :title="t('classroom.join.no_classes')" />
  </section>

  <UiModal
    v-model:open="leaveOpen"
    :title="t('classroom.join.leave_title', { name: leaving?.name ?? '' })"
    :description="t('classroom.join.leave_description')"
    size="sm"
  >
    <template #footer="{ close }">
      <UiButton variant="ghost" @click="close">{{ t('classroom.join.keep') }}</UiButton>
      <UiButton variant="danger" data-testid="confirm-leave" @click="leave">
        {{ t('classroom.join.confirm_leave') }}
      </UiButton>
    </template>
  </UiModal>
</template>
