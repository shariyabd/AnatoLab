<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { LocaleCode } from '@/i18n'
import type { AuthUser } from '@/types/inertia'
import { useLocaleSwitch } from './localeSwitch'

/**
 * The account menu — handover 18 (C7).
 *
 * Initials avatar in the accent tint, the student's name beside it on wide
 * screens, and a small menu: who is signed in, their level, and Log out.
 * Menu-button pattern: Enter/Space/↓ opens and focuses the first item,
 * Escape closes and returns focus to the button, a click outside closes.
 *
 * Handover 19 (C3): the language choice is here too, as a pair of
 * `menuitemradio` items (the header toggle is hidden below `sm`).
 */
const props = defineProps<{ user: AuthUser }>()

const { t, locale, locales } = useI18n()
const { switchTo } = useLocaleSwitch()

const open = ref(false)
const button = ref<HTMLButtonElement | null>(null)
const menu = ref<HTMLElement | null>(null)
const id = `user-menu-${useId()}`

const initials = computed(() => {
  const parts = props.user.name.trim().split(/\s+/).filter(Boolean)
  const first = parts[0]?.[0] ?? '?'
  const last = parts.length > 1 ? (parts[parts.length - 1]?.[0] ?? '') : ''

  return `${first}${last}`.toUpperCase()
})

function items(): HTMLElement[] {
  return [
    ...(menu.value?.querySelectorAll<HTMLElement>('[role="menuitem"], [role="menuitemradio"]') ??
      []),
  ]
}

function onDocumentPointer(event: PointerEvent): void {
  const target = event.target as Node | null

  if (target !== null && !menu.value?.contains(target) && !button.value?.contains(target)) {
    open.value = false
  }
}

watch(open, async (isOpen) => {
  if (isOpen) {
    document.addEventListener('pointerdown', onDocumentPointer, true)
    await nextTick()
    items()[0]?.focus()
  } else {
    document.removeEventListener('pointerdown', onDocumentPointer, true)
  }
})

onBeforeUnmount(() => document.removeEventListener('pointerdown', onDocumentPointer, true))

function onButtonKeydown(event: KeyboardEvent): void {
  if (event.key === 'ArrowDown') {
    event.preventDefault()
    open.value = true
  }
}

function onMenuKeydown(event: KeyboardEvent): void {
  const list = items()
  const index = list.indexOf(document.activeElement as HTMLElement)

  if (event.key === 'Escape') {
    event.preventDefault()
    open.value = false
    button.value?.focus()
  } else if (event.key === 'ArrowDown') {
    event.preventDefault()
    list[(index + 1) % list.length]?.focus()
  } else if (event.key === 'ArrowUp') {
    event.preventDefault()
    list[(index - 1 + list.length) % list.length]?.focus()
  } else if (event.key === 'Tab') {
    open.value = false
  }
}

function chooseLocale(code: LocaleCode): void {
  open.value = false
  button.value?.focus()
  switchTo(code)
}

function logout(): void {
  open.value = false
  router.post('/logout')
}
</script>

<template>
  <div class="relative">
    <button
      ref="button"
      type="button"
      class="flex cursor-pointer items-center gap-2 rounded-full py-1 pr-2 pl-1 transition-colors duration-[var(--duration-quick)] hover:bg-[var(--color-surface-sunk)]"
      aria-haspopup="menu"
      :aria-expanded="open ? 'true' : 'false'"
      :aria-controls="id"
      @click="open = !open"
      @keydown="onButtonKeydown"
    >
      <span
        class="flex size-8 items-center justify-center rounded-full border border-[color-mix(in_srgb,var(--color-accent)_45%,transparent)] bg-[var(--color-accent-soft)] text-[0.75rem] font-semibold tracking-wide text-[var(--color-accent-ink)]"
        aria-hidden="true"
      >
        {{ initials }}
      </span>
      <span
        class="hidden max-w-[9rem] truncate text-ui font-medium text-[var(--color-ink)] min-[1800px]:inline"
      >
        {{ user.name }}
      </span>
      <span class="sr-only min-[1800px]:hidden">{{
        t('shell.account.menu_for', { name: user.name })
      }}</span>
      <Icon
        name="chevron-down"
        class="size-4 text-[var(--color-ink-muted)] transition-transform duration-[var(--duration-base)]"
        :class="open ? 'rotate-180' : ''"
      />
    </button>

    <Transition
      enter-active-class="transition duration-[var(--duration-quick)] ease-[var(--ease-atelier)]"
      leave-active-class="transition duration-[var(--duration-quick)] ease-in"
      enter-from-class="opacity-0 -translate-y-1"
      leave-to-class="opacity-0 -translate-y-1"
    >
      <div
        v-if="open"
        :id="id"
        ref="menu"
        role="menu"
        :aria-label="t('shell.account.menu_label')"
        class="absolute top-full right-0 z-50 mt-2 w-64 rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)] p-2 shadow-[var(--shadow-overlay)]"
        @keydown="onMenuKeydown"
      >
        <div class="px-3 pt-2 pb-3" role="none">
          <p class="truncate text-ui font-semibold text-[var(--color-ink)]">{{ user.name }}</p>
          <p class="truncate text-[0.8125rem] text-[var(--color-ink-muted)]">{{ user.email }}</p>
          <p class="mt-2 flex items-center gap-1.5 text-[0.75rem] text-[var(--color-ink-soft)]">
            <Icon name="star" class="size-3.5 text-[var(--color-accent-strong)]" />
            {{ t('shell.account.level_xp', { level: user.level, xp: user.xp }) }}
          </p>
        </div>
        <div
          class="border-t border-[var(--color-hairline)] py-1.5"
          role="group"
          :aria-label="t('shell.language.label')"
        >
          <p
            class="flex items-center gap-1.5 px-3 pt-1 pb-1 text-label uppercase text-[var(--color-ink-muted)]"
            aria-hidden="true"
          >
            <Icon name="globe" class="size-3.5" />
            {{ t('shell.language.label') }}
          </p>
          <button
            v-for="option in locales"
            :key="option.code"
            type="button"
            role="menuitemradio"
            tabindex="-1"
            :lang="option.code"
            :aria-checked="option.code === locale ? 'true' : 'false'"
            class="flex w-full cursor-pointer items-center gap-2.5 rounded-tile px-3 py-2 text-left text-ui text-[var(--color-ink)] hover:bg-[var(--color-surface-sunk)] focus-visible:bg-[var(--color-surface-sunk)]"
            @click="chooseLocale(option.code)"
          >
            <span class="flex-1">{{ option.nativeLabel }}</span>
            <Icon
              v-if="option.code === locale"
              name="check"
              class="size-4 text-[var(--color-accent-strong)]"
            />
          </button>
        </div>
        <div class="border-t border-[var(--color-hairline)] pt-1.5" role="none">
          <button
            type="button"
            role="menuitem"
            tabindex="-1"
            class="flex w-full cursor-pointer items-center gap-2.5 rounded-tile px-3 py-2 text-left text-ui text-[var(--color-ink)] hover:bg-[var(--color-surface-sunk)] focus-visible:bg-[var(--color-surface-sunk)]"
            @click="logout"
          >
            <Icon name="logout" class="size-4 text-[var(--color-ink-soft)]" />
            {{ t('shell.account.log_out') }}
          </button>
        </div>
      </div>
    </Transition>
  </div>
</template>
