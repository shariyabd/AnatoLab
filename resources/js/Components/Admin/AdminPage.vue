<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { useI18n } from '@/i18n'

/**
 * The chrome every admin screen shares: breadcrumb back to /admin, title,
 * description, and a slot for the actions that belong to this screen.
 *
 * Layout, not behaviour — no page logic lives here. It no longer wraps
 * `AppLayout` itself: app.ts gives every page the shell by default, so
 * wrapping it again here rendered two headers (fixed in handover 18).
 *
 * `back` is false only on the admin landing page, which has nowhere to go
 * back to.
 */
withDefaults(defineProps<{ title: string; description?: string; back?: boolean }>(), {
  description: undefined,
  back: true,
})

const { t } = useI18n()
</script>

<template>
  <Head :title="t('admin.page_title', { title })" />

  <header
    class="atelier-rise-in mb-8 flex flex-col gap-5 sm:mb-10 lg:flex-row lg:items-end lg:justify-between"
  >
    <div class="min-w-0 max-w-3xl">
      <Link
        v-if="back"
        href="/admin"
        class="inline-flex items-center gap-1.5 text-label uppercase text-[var(--color-ink-soft)] hover:text-[var(--color-ink)]"
      >
        <Icon name="arrow-left" class="size-3.5" />
        {{ t('admin.breadcrumb') }}
      </Link>
      <SectionLabel v-else>{{ t('admin.breadcrumb') }}</SectionLabel>

      <h1
        class="mt-2 font-display text-[1.875rem] leading-[1.1] font-semibold tracking-[-0.015em] break-words sm:text-[2.375rem]"
      >
        {{ title }}
      </h1>
      <p v-if="description" class="mt-2 font-body text-subtitle text-[var(--color-ink-soft)]">
        {{ description }}
      </p>
    </div>

    <div v-if="$slots.actions" class="flex shrink-0 flex-wrap items-center gap-2">
      <slot name="actions" />
    </div>
  </header>

  <slot />
</template>
