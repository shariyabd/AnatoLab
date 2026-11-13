<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import { lockScroll, trapFocus } from '@/lib/focusTrap'
import type { NavItem } from '@/types/inertia'

/**
 * The navigation drawer below `lg` — handover 18 (C7).
 *
 * Renders the same `navigation` prop as the desktop pill bar, so a feature
 * that adds a nav entry in config/navigation.php appears here too with no
 * edit. A modal dialog while open: focus trapped, Escape closes, page scroll
 * locked, focus returned to the hamburger. It closes itself on any Inertia
 * navigation, whether started from a link here or elsewhere.
 */
const props = defineProps<{
  main: readonly NavItem[]
  admin: readonly NavItem[]
  isActive: (href: string) => boolean
  /** Count badges by nav key (e.g. due flashcards on Review). */
  badges?: Readonly<Record<string, number>>
}>()

const open = defineModel<boolean>('open', { default: false })

const { t, n } = useI18n()

const panel = ref<HTMLElement | null>(null)
let releaseFocus: (() => void) | null = null
let releaseScroll: (() => void) | null = null

function close(): void {
  open.value = false
}

function release(): void {
  releaseFocus?.()
  releaseScroll?.()
  releaseFocus = null
  releaseScroll = null
}

watch(open, async (isOpen) => {
  if (!isOpen) {
    release()

    return
  }

  await nextTick()

  if (panel.value === null) return

  releaseScroll = lockScroll()
  releaseFocus = trapFocus(panel.value, { onEscape: close })
})

const stopListening = router.on('start', close)

onBeforeUnmount(() => {
  stopListening()
  release()
})

// Two labelled groups, so the admin entries read as their own section.
const sections = [
  { key: 'main', labelKey: 'shell.sections.learn', items: () => props.main },
  { key: 'admin', labelKey: 'shell.sections.admin', items: () => props.admin },
] as const
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition-opacity duration-[var(--duration-base)]"
      leave-active-class="transition-opacity duration-[var(--duration-quick)]"
      enter-from-class="opacity-0"
      leave-to-class="opacity-0"
    >
      <div v-if="open" class="fixed inset-0 z-[75] lg:hidden">
        <div
          class="absolute inset-0 bg-[rgb(42_35_32/0.34)] backdrop-blur-[2px]"
          aria-hidden="true"
          @click="close"
        />

        <nav
          id="mobile-navigation"
          ref="panel"
          role="dialog"
          aria-modal="true"
          :aria-label="t('shell.navigation')"
          class="absolute inset-y-0 left-0 flex w-[min(20rem,86vw)] flex-col bg-[var(--color-paper)] shadow-[var(--shadow-overlay)] outline-none [animation:atelier-drawer-in_var(--duration-slow)_var(--ease-atelier)_both]"
        >
          <div class="flex items-center justify-between px-5 pt-5 pb-3">
            <Link href="/" class="font-display text-[1.375rem] font-semibold">AnatoLab</Link>
            <button
              type="button"
              class="inline-flex size-10 cursor-pointer items-center justify-center rounded-full text-[var(--color-ink-soft)] hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)]"
              :aria-label="t('shell.close_navigation')"
              @click="close"
            >
              <Icon name="x" class="size-5" />
            </button>
          </div>

          <div class="flex-1 overflow-y-auto px-3 pb-6">
            <template v-for="section in sections" :key="section.key">
              <template v-if="section.items().length > 0">
                <p class="px-3 pt-4 pb-2 text-label uppercase text-[var(--color-ink-muted)]">
                  {{ t(section.labelKey) }}
                </p>
                <ul class="flex flex-col gap-0.5">
                  <li v-for="item in section.items()" :key="item.key">
                    <Link
                      :href="item.href"
                      :aria-current="isActive(item.href) ? 'page' : undefined"
                      class="flex items-center gap-3 rounded-tile px-3 py-2.5 text-[0.9375rem] font-medium transition-colors"
                      :class="
                        isActive(item.href)
                          ? 'bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]'
                          : 'text-[var(--color-ink-soft)] hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)]'
                      "
                      @click="close"
                    >
                      <Icon v-if="item.icon" :name="item.icon" class="size-5 shrink-0" />
                      <span class="flex-1">{{ item.label }}</span>
                      <span
                        v-if="badges?.[item.key]"
                        class="inline-flex min-w-5 items-center justify-center rounded-full bg-[var(--color-accent-strong)] px-1.5 text-[0.6875rem] leading-5 font-semibold text-[var(--color-on-accent)]"
                      >
                        {{
                          (badges?.[item.key] ?? 0) > 99 ? `${n(99)}+` : n(badges?.[item.key] ?? 0)
                        }}
                        <span class="sr-only">{{ t('shell.due') }}</span>
                      </span>
                    </Link>
                  </li>
                </ul>
              </template>
            </template>

            <slot />
          </div>
        </nav>
      </div>
    </Transition>
  </Teleport>
</template>
