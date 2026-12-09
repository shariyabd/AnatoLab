<script setup lang="ts">
import { UiBadge, UiButton, UiEmptyState } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { RosterEntry } from '@/types/classroom'

/**
 * A class roster (handover 44). Shows exactly what RosterEntryResource
 * carries — a display name, role and dates; there is no email to show.
 */
withDefaults(defineProps<{ roster: readonly RosterEntry[]; canRemove?: boolean }>(), {
  canRemove: false,
})

const emit = defineEmits<{ remove: [entry: RosterEntry] }>()

const { t, d } = useI18n()
</script>

<template>
  <div v-if="roster.length > 0" class="overflow-x-auto">
    <table class="w-full text-left text-ui" data-testid="roster">
      <thead class="text-label uppercase text-[var(--color-ink-soft)]">
        <tr>
          <th scope="col" class="py-2 pr-4">{{ t('classroom.show.roster_name') }}</th>
          <th scope="col" class="py-2 pr-4">{{ t('classroom.show.roster_role') }}</th>
          <th scope="col" class="py-2 pr-4">{{ t('classroom.show.roster_joined') }}</th>
          <th scope="col" class="py-2 pr-4">{{ t('classroom.show.roster_last_active') }}</th>
          <th v-if="canRemove" scope="col" class="py-2">
            <span class="sr-only">{{ t('classroom.show.remove') }}</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="entry in roster"
          :key="entry.userId"
          class="border-t border-[var(--color-hairline)]"
          data-testid="roster-row"
        >
          <td class="py-2 pr-4 font-medium text-[var(--color-ink)]">{{ entry.displayName }}</td>
          <td class="py-2 pr-4">
            <UiBadge size="sm" :tone="entry.role === 'co_teacher' ? 'accent' : 'neutral'">
              {{ t(`classroom.role.${entry.role}`) }}
            </UiBadge>
          </td>
          <td class="py-2 pr-4 tabular-nums">{{ d(entry.joinedAt) }}</td>
          <td class="py-2 pr-4 tabular-nums">
            {{ entry.lastActiveAt === null ? t('classroom.show.never') : d(entry.lastActiveAt) }}
          </td>
          <td v-if="canRemove" class="py-2 text-right">
            <UiButton
              variant="ghost"
              size="sm"
              icon="trash"
              :aria-label="t('classroom.show.remove_label', { name: entry.displayName })"
              @click="emit('remove', entry)"
            >
              {{ t('classroom.show.remove') }}
            </UiButton>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
  <UiEmptyState v-else compact icon="users" :title="t('classroom.show.roster_empty')" />
</template>
