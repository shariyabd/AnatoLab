<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import { lockScroll, trapFocus } from '@/lib/focusTrap'
import {
  MIN_QUERY_LENGTH,
  RESULT_GROUP_LABELS,
  RESULT_ICONS,
  searchCatalogue,
  type SearchResultDto,
} from '@/lib/search'
import { playCue } from '@/lib/sound'
import type { NavItem } from '@/types/inertia'

/**
 * The ⌘K / Ctrl+K command palette — handover 18 (C7).
 *
 * One field that reaches every published organ, structure, lesson and quiz
 * (GET /api/v1/search) plus every navigation destination the student can see
 * (the shared `navigation` prop, so it never lists a page the nav would not).
 *
 * WAI-ARIA combobox pattern: focus stays in the input, ↑/↓ move the active
 * option (announced through aria-activedescendant), Enter opens it, Escape
 * closes. Tab is trapped inside the dialog like any other modal.
 *
 * Requests are debounced and each keystroke aborts the previous one, so a
 * slow reply to "he" can never overwrite the reply to "heart".
 *
 * Handover 19 (C3): strings are `shell.search.*` keys; result group headings
 * use `shell.search.groups.<type>`, falling back to lib/search's English.
 */
const props = defineProps<{
  navItems: readonly NavItem[]
}>()

const open = defineModel<boolean>('open', { default: false })

const { t } = useI18n()

function groupLabel(type: SearchResultDto['type']): string {
  const key = `shell.search.groups.${type}`
  const label = t(key)

  return label === key ? RESULT_GROUP_LABELS[type] : label
}

interface PaletteItem {
  id: string
  title: string
  subtitle: string | null
  href: string
  icon: string
  group: string
}

const query = ref('')
const results = ref<SearchResultDto[]>([])
const status = ref<'idle' | 'loading' | 'error'>('idle')
const activeIndex = ref(0)

const panel = ref<HTMLElement | null>(null)
const input = ref<HTMLInputElement | null>(null)
const list = ref<HTMLElement | null>(null)

let releaseFocus: (() => void) | null = null
let releaseScroll: (() => void) | null = null
let debounce: ReturnType<typeof setTimeout> | null = null
let inflight: AbortController | null = null

const DEBOUNCE_MS = 140

const navMatches = computed<PaletteItem[]>(() => {
  const term = query.value.trim().toLowerCase()

  return props.navItems
    .filter((item) => term === '' || item.label.toLowerCase().includes(term))
    .map((item) => ({
      id: `nav-${item.key}`,
      title: item.label,
      subtitle: null,
      href: item.href,
      icon: item.icon ?? 'arrow-right',
      group: t('shell.search.go_to'),
    }))
})

const items = computed<PaletteItem[]>(() => [
  ...results.value.map((result, index) => ({
    id: `result-${index}`,
    title: result.title,
    subtitle: result.subtitle,
    href: result.href,
    icon: RESULT_ICONS[result.type],
    group: groupLabel(result.type),
  })),
  ...navMatches.value,
])

const groups = computed(() => {
  const ordered: { label: string; entries: { item: PaletteItem; index: number }[] }[] = []

  items.value.forEach((item, index) => {
    let group = ordered.find((entry) => entry.label === item.group)

    if (group === undefined) {
      group = { label: item.group, entries: [] }
      ordered.push(group)
    }

    group.entries.push({ item, index })
  })

  return ordered
})

const activeId = computed(() => {
  const item = items.value[activeIndex.value]

  return item === undefined ? undefined : `palette-option-${item.id}`
})

const searching = computed(() => query.value.trim().length >= MIN_QUERY_LENGTH)

function cancelPending(): void {
  if (debounce !== null) clearTimeout(debounce)
  debounce = null
  inflight?.abort()
  inflight = null
}

watch(query, (value) => {
  activeIndex.value = 0
  cancelPending()

  if (value.trim().length < MIN_QUERY_LENGTH) {
    results.value = []
    status.value = 'idle'

    return
  }

  status.value = 'loading'

  debounce = setTimeout(() => {
    const controller = new AbortController()
    inflight = controller

    searchCatalogue(value, controller.signal)
      .then((rows) => {
        if (controller.signal.aborted) return
        results.value = rows
        status.value = 'idle'
      })
      .catch((error: unknown) => {
        if (
          controller.signal.aborted ||
          (error instanceof DOMException && error.name === 'AbortError')
        ) {
          return
        }
        results.value = []
        status.value = 'error'
      })
  }, DEBOUNCE_MS)
})

function close(): void {
  open.value = false
}

function choose(item: PaletteItem | undefined): void {
  if (item === undefined) return

  playCue('select')
  close()
  router.visit(item.href)
}

function scrollActiveIntoView(): void {
  void nextTick(() => {
    const id = activeId.value
    if (id === undefined) return
    const option = list.value?.querySelector<HTMLElement>(`[id="${id}"]`)
    // Optional call: jsdom, and some embedded webviews, lack scrollIntoView.
    option?.scrollIntoView?.({ block: 'nearest' })
  })
}

function onKeydown(event: KeyboardEvent): void {
  const count = items.value.length

  if (event.key === 'ArrowDown' && count > 0) {
    event.preventDefault()
    activeIndex.value = (activeIndex.value + 1) % count
    playCue('tick')
    scrollActiveIntoView()
  } else if (event.key === 'ArrowUp' && count > 0) {
    event.preventDefault()
    activeIndex.value = (activeIndex.value - 1 + count) % count
    playCue('tick')
    scrollActiveIntoView()
  } else if (event.key === 'Enter') {
    event.preventDefault()
    choose(items.value[activeIndex.value])
  }
}

function release(): void {
  releaseFocus?.()
  releaseScroll?.()
  releaseFocus = null
  releaseScroll = null
  cancelPending()
}

watch(
  open,
  async (isOpen) => {
    if (!isOpen) {
      release()

      return
    }

    query.value = ''
    results.value = []
    status.value = 'idle'
    activeIndex.value = 0

    await nextTick()

    if (panel.value === null) return

    playCue('open')
    releaseScroll = lockScroll()
    releaseFocus = trapFocus(panel.value, { initialFocus: input.value, onEscape: close })
  },
  { immediate: true },
)

onBeforeUnmount(release)
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition-opacity duration-[var(--duration-base)] ease-[var(--ease-atelier)]"
      leave-active-class="transition-opacity duration-[var(--duration-quick)] ease-in"
      enter-from-class="opacity-0"
      leave-to-class="opacity-0"
    >
      <div v-if="open" class="fixed inset-0 z-[80] flex justify-center px-3 pt-[10vh] sm:pt-[14vh]">
        <div
          class="fixed inset-0 bg-[rgb(42_35_32/0.34)] backdrop-blur-[2px]"
          aria-hidden="true"
          @click="close"
        />

        <div
          ref="panel"
          role="dialog"
          aria-modal="true"
          :aria-label="t('shell.search.dialog_label')"
          class="relative flex max-h-[min(34rem,76vh)] w-full max-w-xl flex-col overflow-hidden rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)] shadow-[var(--shadow-overlay)] outline-none [animation:atelier-pop-in_var(--duration-slow)_var(--ease-atelier)_both]"
        >
          <div class="flex items-center gap-3 border-b border-[var(--color-hairline)] px-4">
            <Icon name="search" class="size-5 shrink-0 text-[var(--color-ink-muted)]" />
            <input
              ref="input"
              v-model="query"
              type="text"
              role="combobox"
              aria-autocomplete="list"
              aria-expanded="true"
              aria-controls="command-palette-list"
              :aria-activedescendant="activeId"
              :aria-label="t('shell.search.input_label')"
              :placeholder="t('shell.search.placeholder')"
              autocomplete="off"
              spellcheck="false"
              class="h-14 min-w-0 flex-1 bg-transparent text-[1rem] text-[var(--color-ink)] outline-none placeholder:text-[var(--color-ink-muted)] focus-visible:outline-none"
              @keydown="onKeydown"
            />
            <Icon
              v-if="status === 'loading'"
              name="loader"
              class="size-4 shrink-0 animate-spin text-[var(--color-ink-muted)]"
            />
            <kbd
              class="hidden shrink-0 rounded-md border border-[var(--color-hairline)] bg-[var(--color-paper)] px-1.5 py-0.5 font-ui text-[0.6875rem] text-[var(--color-ink-muted)] sm:inline"
            >
              {{ t('shell.search.key_escape') }}
            </kbd>
          </div>

          <div
            id="command-palette-list"
            ref="list"
            role="listbox"
            :aria-label="t('shell.search.results')"
            class="min-h-0 flex-1 overflow-y-auto p-2"
          >
            <div v-for="group in groups" :key="group.label" role="group" :aria-label="group.label">
              <p
                class="px-3 pt-3 pb-1.5 text-label uppercase text-[var(--color-ink-muted)]"
                aria-hidden="true"
              >
                {{ group.label }}
              </p>
              <div
                v-for="{ item, index } in group.entries"
                :id="`palette-option-${item.id}`"
                :key="item.id"
                role="option"
                :aria-selected="index === activeIndex ? 'true' : 'false'"
                class="flex cursor-pointer items-center gap-3 rounded-tile px-3 py-2.5 transition-colors duration-[var(--duration-quick)]"
                :class="
                  index === activeIndex
                    ? 'bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]'
                    : 'text-[var(--color-ink)]'
                "
                @mousemove="activeIndex = index"
                @click="choose(item)"
              >
                <span
                  class="flex size-8 shrink-0 items-center justify-center rounded-lg"
                  :class="
                    index === activeIndex
                      ? 'bg-[var(--color-surface)]'
                      : 'bg-[var(--color-surface-sunk)] text-[var(--color-ink-soft)]'
                  "
                  aria-hidden="true"
                >
                  <Icon :name="item.icon" class="size-4" />
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block truncate text-ui font-medium">{{ item.title }}</span>
                  <span
                    v-if="item.subtitle"
                    class="block truncate text-[0.8125rem]"
                    :class="
                      index === activeIndex
                        ? 'text-[var(--color-accent-ink)]'
                        : 'text-[var(--color-ink-muted)]'
                    "
                  >
                    {{ item.subtitle }}
                  </span>
                </span>
                <Icon v-if="index === activeIndex" name="arrow-right" class="size-4 shrink-0" />
              </div>
            </div>

            <p
              v-if="searching && status === 'idle' && items.length === 0"
              class="px-3 py-10 text-center text-ui text-[var(--color-ink-soft)]"
            >
              {{ t('shell.search.no_match', { query: query.trim() }) }}
            </p>
            <p
              v-else-if="status === 'error'"
              class="px-3 py-10 text-center text-ui text-[var(--color-danger-ink)]"
              role="alert"
            >
              {{ t('shell.search.unavailable') }}
            </p>
          </div>

          <p class="sr-only" aria-live="polite">
            <template v-if="searching && status === 'idle'">
              {{ t('shell.search.result_count', { count: results.length }) }}
            </template>
          </p>

          <div
            class="hidden items-center gap-4 border-t border-[var(--color-hairline)] bg-[var(--color-paper)] px-4 py-2.5 text-[0.75rem] text-[var(--color-ink-muted)] sm:flex"
            aria-hidden="true"
          >
            <span class="flex items-center gap-1.5">
              <Icon name="chevron-up" class="size-3.5" /><Icon
                name="chevron-down"
                class="size-3.5"
              />
              {{ t('shell.search.hint_navigate') }}
            </span>
            <span class="flex items-center gap-1.5"
              ><kbd class="font-ui">↵</kbd> {{ t('shell.search.hint_open') }}</span
            >
            <span class="flex items-center gap-1.5"
              ><kbd class="font-ui">esc</kbd> {{ t('shell.search.hint_close') }}</span
            >
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
