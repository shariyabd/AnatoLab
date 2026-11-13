<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import AdminPage from '@/Components/Admin/AdminPage.vue'
import { UiBadge, UiCard, UiEmptyState } from '@/Components/Ui'
import { useI18n } from '@/i18n'

/**
 * The admin landing page.
 *
 * `can` arrives already decided by the policies (AdminDashboardController).
 * This file never compares a role — invariant 8: templates display, they do
 * not query, and that includes querying who someone is.
 */
interface AdminSection {
  key: string
  label: string
  description: string
  href: string
  can: boolean
  badge: number | null
}

const props = defineProps<{ sections: AdminSection[] }>()

const { t } = useI18n()

/**
 * Section names and blurbs come from the catalog by `key`; the server's
 * English `label` / `description` stand in for a section the catalog does not
 * know yet, so a new section never renders as a raw key.
 */
function sectionText(section: AdminSection, part: 'label' | 'description'): string {
  const key = `admin.dashboard.sections.${section.key}.${part}`
  const text = t(key)

  return text === key ? section[part] : text
}

const visible = computed(() => props.sections.filter((section) => section.can))

const ICONS: Record<string, string> = {
  organs: 'cube',
  structures: 'crosshair',
  lessons: 'book-open',
  questions: 'help',
  missions: 'route',
  knowledge: 'layers',
  analytics: 'bar-chart',
}
</script>

<template>
  <AdminPage
    :title="t('admin.dashboard.title')"
    :description="t('admin.dashboard.description')"
    :back="false"
  >
    <ul v-if="visible.length > 0" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      <li v-for="section in visible" :key="section.key">
        <UiCard :href="section.href" class="group h-full">
          <div class="flex items-start justify-between gap-3">
            <span
              class="flex size-11 items-center justify-center rounded-tile bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]"
              aria-hidden="true"
            >
              <Icon :name="ICONS[section.key] ?? 'grid'" class="size-5" />
            </span>
            <UiBadge v-if="section.badge !== null" tone="warning" icon="clock" size="sm">
              {{ t('admin.dashboard.awaiting_review', { count: section.badge }) }}
            </UiBadge>
          </div>
          <h2 class="mt-4 font-display text-[1.25rem] font-semibold">
            {{ sectionText(section, 'label') }}
          </h2>
          <p class="mt-1 text-ui text-[var(--color-ink-soft)]">
            {{ sectionText(section, 'description') }}
          </p>
          <p
            class="mt-4 inline-flex items-center gap-1 text-ui font-medium text-[var(--color-accent-ink)]"
          >
            {{ t('admin.dashboard.open') }}
            <Icon
              name="arrow-right"
              class="size-4 transition-transform duration-[var(--duration-quick)] group-hover:translate-x-0.5 motion-reduce:transform-none"
            />
          </p>
        </UiCard>
      </li>
    </ul>

    <UiCard v-else>
      <UiEmptyState
        icon="lock"
        :title="t('admin.dashboard.empty_title')"
        :description="t('admin.dashboard.empty_description')"
      />
    </UiCard>
  </AdminPage>
</template>
