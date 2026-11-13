<script setup lang="ts">
import { useI18n } from '@/i18n'

/**
 * The focused shell for taking an exam and for a printed certificate.
 *
 * No navigation bar, no search, no avatar: an exam in progress should not be
 * one click from wandering off, and a certificate should print as a document
 * rather than as a web page. Pages opt in with `defineOptions({ layout })`;
 * app.ts only applies AppLayout when a page sets nothing.
 */
const { t } = useI18n()
</script>

<template>
  <div class="flex min-h-screen flex-col bg-[var(--color-paper)] text-[var(--color-ink)]">
    <a href="#main-content" class="skip-link print:hidden">{{ t('exams.skip_to_content') }}</a>
    <main id="main-content" tabindex="-1" class="flex w-full flex-1 flex-col outline-none">
      <slot />
    </main>
  </div>
</template>
