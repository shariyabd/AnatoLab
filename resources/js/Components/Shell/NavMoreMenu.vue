<script setup lang="ts">
import { computed, onBeforeUnmount, ref, useId, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { NavItem } from '@/types/inertia'
import type { MoreItem } from './nav'

/**
 * The "More" disclosure in the desktop header — handover 18 W2-INTEGRATE.
 *
 * The main destinations do not all fit one pill bar, so the layout shows as
 * many as the measured room allows and puts the rest here (nav.ts). It is the
 * disclosure-navigation pattern (a button with `aria-expanded` over a list of
 * plain links), not an ARIA menu: every entry is a real link a screen reader
 * lists as such. `items` is exactly what the bar does not show.
 */
const props = defineProps<{
  items: readonly MoreItem[]
  admin: readonly NavItem[]
  isActive: (href: string) => boolean
}>()

const { t, n } = useI18n()

const open = ref(false)
const root = ref<HTMLElement | null>(null)
const button = ref<HTMLButtonElement | null>(null)
const panelId = `nav-more-${useId()}`

// Tinted when the current page is one of the entries behind it.
const active = computed(
  () =>
    props.items.some((item) => props.isActive(item.href)) ||
    props.admin.some((item) => props.isActive(item.href)),
)

const buttonClasses = computed(() =>
  active.value
    ? 'bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]'
    : 'text-[var(--color-ink-soft)] hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)]',
)

function onDocumentPointer(event: PointerEvent): void {
  const target = event.target as Node | null

  if (target !== null && !root.value?.contains(target)) open.value = false
}

function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape' && open.value) {
    event.preventDefault()
    open.value = false
    button.value?.focus()
  }
}

function onFocusOut(event: FocusEvent): void {
  const next = event.relatedTarget as Node | null

  if (next !== null && !root.value?.contains(next)) open.value = false
}

watch(open, (isOpen) => {
  if (isOpen) {
    document.addEventListener('pointerdown', onDocumentPointer, true)
  } else {
    document.removeEventListener('pointerdown', onDocumentPointer, true)
  }
})

const stopListening = router.on('start', () => {
  open.value = false
})

onBeforeUnmount(() => {
  stopListening()
  document.removeEventListener('pointerdown', onDocumentPointer, true)
})

const linkBase =
  'flex items-center gap-3 rounded-tile px-3 py-2 text-ui font-medium transition-colors'

function linkClasses(href: string): string {
  return props.isActive(href)
    ? `${linkBase} bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]`
    : `${linkBase} text-[var(--color-ink-soft)] hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)] focus-visible:bg-[var(--color-surface-sunk)]`
}
</script>

<template>
  <div ref="root" class="relative" @keydown="onKeydown" @focusout="onFocusOut">
    <button
      ref="button"
      type="button"
      class="flex cursor-pointer items-center gap-1.5 rounded-full px-3.5 py-2 text-ui font-medium whitespace-nowrap transition-colors"
      :class="buttonClasses"
      :aria-expanded="open ? 'true' : 'false'"
      :aria-controls="panelId"
      @click="open = !open"
    >
      {{ t('shell.more') }}
      <Icon
        name="chevron-down"
        class="size-4 transition-transform duration-[var(--duration-base)] motion-reduce:transition-none"
        :class="open ? 'rotate-180' : ''"
      />
    </button>

    <Transition
      enter-active-class="transition duration-[var(--duration-quick)] ease-[var(--ease-atelier)] motion-reduce:transition-none"
      leave-active-class="transition duration-[var(--duration-quick)] ease-in motion-reduce:transition-none"
      enter-from-class="opacity-0 -translate-y-1"
      leave-to-class="opacity-0 -translate-y-1"
    >
      <div
        v-if="open"
        :id="panelId"
        class="absolute top-full left-0 z-50 mt-2 w-60 rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)] p-2 shadow-[var(--shadow-overlay)]"
      >
        <ul v-if="items.length > 0" class="flex flex-col gap-0.5">
          <li v-for="item in items" :key="item.key">
            <Link
              :href="item.href"
              :aria-current="isActive(item.href) ? 'page' : undefined"
              :class="linkClasses(item.href)"
              @click="open = false"
            >
              <Icon v-if="item.icon" :name="item.icon" class="size-4 shrink-0" />
              <span class="flex-1">{{ item.label }}</span>
              <span
                v-if="item.badge"
                class="inline-flex min-w-5 items-center justify-center rounded-full bg-[var(--color-accent-strong)] px-1.5 text-[0.6875rem] leading-5 font-semibold text-[var(--color-on-accent)]"
              >
                {{ item.badge > 99 ? `${n(99)}+` : n(item.badge) }}
                <span class="sr-only">{{ t('shell.due') }}</span>
              </span>
            </Link>
          </li>
        </ul>

        <template v-if="admin.length > 0">
          <p
            class="px-3 pb-1 text-label uppercase text-[var(--color-ink-muted)]"
            :class="items.length > 0 ? 'mt-2 border-t border-[var(--color-hairline)] pt-3' : 'pt-2'"
          >
            {{ t('shell.sections.admin') }}
          </p>
          <ul class="flex flex-col gap-0.5" :aria-label="t('shell.sections.admin')">
            <li v-for="item in admin" :key="item.key">
              <Link
                :href="item.href"
                :aria-current="isActive(item.href) ? 'page' : undefined"
                :class="linkClasses(item.href)"
                @click="open = false"
              >
                <Icon v-if="item.icon" :name="item.icon" class="size-4 shrink-0" />
                {{ item.label }}
              </Link>
            </li>
          </ul>
        </template>
      </div>
    </Transition>
  </div>
</template>
