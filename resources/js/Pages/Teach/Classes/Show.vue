<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import JoinCodeCard from '@/Components/Classroom/JoinCodeCard.vue'
import RosterTable from '@/Components/Classroom/RosterTable.vue'
import {
  UiButton,
  UiCard,
  UiInput,
  UiModal,
  UiPageHeader,
  UiSwitch,
  UiTextarea,
} from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { RosterEntry, TeacherClassroom } from '@/types/classroom'

/**
 * One class (handover 44): join code (copy, rotate), roster, details,
 * archive. Handovers 45, 46 and 49 add their own sections to this page.
 *
 * The `can` flags come from ClassroomPolicy; the page only displays them.
 */
const props = defineProps<{
  classroom: TeacherClassroom
  roster: RosterEntry[]
  can: { update: boolean; archive: boolean; manageMembers: boolean }
}>()

const { t, n } = useI18n()

const base = computed(() => `/teach/classes/${props.classroom.uuid}`)

const form = useForm({
  name: props.classroom.name,
  description: props.classroom.description ?? '',
  join_enabled: props.classroom.joinEnabled,
})

const rotating = ref(false)
const archiveOpen = ref(false)
const removing = ref<RosterEntry | null>(null)

const removeOpen = computed({
  get: () => removing.value !== null,
  set: (open: boolean) => {
    if (!open) removing.value = null
  },
})

function save(): void {
  form.put(base.value, { preserveScroll: true })
}

function rotate(): void {
  rotating.value = true
  router.post(
    `${base.value}/join-code`,
    {},
    {
      preserveScroll: true,
      onFinish: () => (rotating.value = false),
    },
  )
}

function archive(): void {
  router.delete(base.value, { onFinish: () => (archiveOpen.value = false) })
}

function remove(): void {
  if (removing.value === null) return

  router.delete(`${base.value}/members/${removing.value.userId}`, {
    preserveScroll: true,
    onFinish: () => (removing.value = null),
  })
}
</script>

<template>
  <Head :title="classroom.name" />

  <Link
    href="/teach"
    class="inline-flex items-center gap-1.5 text-label uppercase text-[var(--color-ink-soft)] hover:text-[var(--color-ink)]"
  >
    <Icon name="arrow-left" class="size-3.5" />
    {{ t('classroom.show.back') }}
  </Link>

  <UiPageHeader :title="classroom.name" :lead="classroom.description">
    <template #actions>
      <UiButton :href="`${base}/lessons`" variant="secondary" icon="book">
        {{ t('classroom.show.lessons_link') }} ({{ n(classroom.lessonCount) }})
      </UiButton>
    </template>
  </UiPageHeader>

  <p
    v-if="classroom.archived"
    class="mb-6 rounded-tile bg-[var(--color-surface-sunk)] p-4 text-[var(--color-ink-soft)]"
    data-testid="archived-notice"
  >
    {{ t('classroom.show.archived_notice') }}
  </p>

  <div class="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
    <UiCard padding="md">
      <h2 class="mb-3 font-display text-[1.25rem] font-semibold">
        {{ t('classroom.show.roster') }}
        <span class="font-normal text-[var(--color-ink-muted)]">({{ n(roster.length) }})</span>
      </h2>
      <RosterTable :roster="roster" :can-remove="can.manageMembers" @remove="removing = $event" />
    </UiCard>

    <div class="space-y-6">
      <JoinCodeCard
        v-if="!classroom.archived"
        :code="classroom.joinCode"
        :can-rotate="can.update"
        :rotating="rotating"
        @rotate="rotate"
      />

      <UiCard v-if="can.update && !classroom.archived" padding="md">
        <h2 class="mb-3 font-display text-[1.125rem] font-semibold">
          {{ t('classroom.show.details') }}
        </h2>
        <form class="space-y-4" novalidate @submit.prevent="save">
          <UiInput
            id="class-name"
            v-model="form.name"
            :label="t('classroom.form.name')"
            required
            :error="form.errors.name ?? null"
          />
          <UiTextarea
            id="class-description"
            v-model="form.description"
            :label="t('classroom.form.description')"
            :rows="2"
            :error="form.errors.description ?? null"
          />
          <UiSwitch
            v-model="form.join_enabled"
            :label="t('classroom.form.join_enabled')"
            :description="t('classroom.form.join_enabled_hint')"
          />
          <div class="flex flex-wrap gap-2">
            <UiButton type="submit" size="sm" icon="check" :loading="form.processing">
              {{ t('classroom.form.save') }}
            </UiButton>
            <UiButton
              v-if="can.archive"
              variant="ghost"
              size="sm"
              icon="lock"
              data-testid="archive"
              @click="archiveOpen = true"
            >
              {{ t('classroom.show.archive') }}
            </UiButton>
          </div>
        </form>
      </UiCard>
    </div>
  </div>

  <UiModal
    v-model:open="archiveOpen"
    :title="t('classroom.show.archive_title')"
    :description="t('classroom.show.archive_description')"
    size="sm"
  >
    <template #footer="{ close }">
      <UiButton variant="ghost" @click="close">{{ t('classroom.show.keep') }}</UiButton>
      <UiButton variant="danger" @click="archive">{{
        t('classroom.show.confirm_archive')
      }}</UiButton>
    </template>
  </UiModal>

  <UiModal
    v-model:open="removeOpen"
    :title="t('classroom.show.remove_title', { name: removing?.displayName ?? '' })"
    :description="t('classroom.show.remove_description')"
    size="sm"
  >
    <template #footer="{ close }">
      <UiButton variant="ghost" @click="close">{{ t('classroom.show.keep') }}</UiButton>
      <UiButton variant="danger" data-testid="confirm-remove" @click="remove">
        {{ t('classroom.show.confirm_remove') }}
      </UiButton>
    </template>
  </UiModal>
</template>
