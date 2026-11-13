<script setup lang="ts">
import { computed, ref } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import { CHANNEL_STYLE, eventText } from './livingText'
import type { LivingEventChannel, LivingFeedEvent, LivingOrgan } from '@/types/living'

/**
 * The event feed: "Your pancreas released insulin…", newest first, one icon
 * and colour per channel, filterable by channel.
 *
 * Text is built at render time from the event's i18n key and params, so a
 * language switch re-reads the whole feed. Only the newest message is
 * announced (a polite live region holding one line), so a screen reader hears
 * each event once instead of the whole list re-reading.
 */
const props = withDefaults(
  defineProps<{
    events: readonly LivingFeedEvent[]
    organs: ReadonlyMap<string, Pick<LivingOrgan, 'name'>>
    limit?: number
  }>(),
  { limit: 40 },
)

const emit = defineEmits<{ clear: []; focus: [slug: string] }>()

const { t, locale } = useI18n()

type Filter = 'all' | LivingEventChannel
const filter = ref<Filter>('all')
const FILTERS: readonly Filter[] = [
  'all',
  'hormone',
  'nerve',
  'digestion',
  'heartbeat',
  'breath',
  'urinary',
]

const visible = computed(() =>
  props.events
    .filter((event) => filter.value === 'all' || event.channel === filter.value)
    .slice(0, props.limit),
)

const newest = computed(() => {
  const event = props.events[0]
  return event === undefined ? '' : eventText(event, props.organs, t, locale.value)
})
</script>

<template>
  <div class="flex min-h-0 flex-col gap-2" data-testid="living-feed">
    <div class="flex items-center justify-between gap-2">
      <h2 class="living-eyebrow">{{ t('living.feed.title') }}</h2>
      <button
        v-if="events.length > 0"
        type="button"
        class="cursor-pointer rounded-full px-2 py-0.5 text-[0.75rem] text-[var(--lab-muted)] hover:text-[var(--lab-ink)]"
        data-testid="living-feed-clear"
        @click="emit('clear')"
      >
        {{ t('living.feed.clear') }}
      </button>
    </div>

    <div class="flex flex-wrap gap-1 pb-0.5" role="group" :aria-label="t('living.feed.filter')">
      <button
        v-for="key in FILTERS"
        :key="key"
        type="button"
        class="living-filter shrink-0 cursor-pointer rounded-full px-2.5 py-1 text-[0.75rem] whitespace-nowrap"
        :class="{ 'is-active': filter === key }"
        :aria-pressed="filter === key ? 'true' : 'false'"
        :data-testid="`living-feed-filter-${key}`"
        @click="filter = key"
      >
        {{ key === 'all' ? t('living.feed.all') : t(`living.feed.channels.${key}`) }}
      </button>
    </div>

    <p class="sr-only" aria-live="polite" aria-atomic="true">{{ newest }}</p>

    <p
      v-if="visible.length === 0"
      class="rounded-xl border border-dashed border-[var(--lab-line-strong)] px-3 py-4 text-center text-[0.8125rem] text-[var(--lab-muted)]"
    >
      {{ t('living.feed.empty') }}
    </p>

    <TransitionGroup
      v-else
      tag="ol"
      name="living-feed"
      class="living-scroll flex min-h-0 flex-1 flex-col gap-1.5 overflow-y-auto pr-1"
    >
      <li
        v-for="event in visible"
        :key="event.id"
        class="living-feed-item flex items-start gap-2.5 rounded-xl px-2.5 py-2"
        :data-channel="event.channel"
        data-testid="living-feed-item"
      >
        <span
          class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full"
          :style="{
            background: `color-mix(in srgb, ${CHANNEL_STYLE[event.channel].color} 18%, transparent)`,
            color: CHANNEL_STYLE[event.channel].color,
          }"
          :title="t(`living.feed.channels.${event.channel}`)"
        >
          <Icon :name="CHANNEL_STYLE[event.channel].icon" class="size-3.5" :weight="2" />
        </span>
        <span class="min-w-0 flex-1 text-[0.8125rem] leading-snug text-[var(--lab-ink-soft)]">
          {{ eventText(event, organs, t, locale) }}
          <button
            v-if="event.organ !== null && organs.has(event.organ)"
            type="button"
            class="ml-1 cursor-pointer text-[0.75rem] font-medium text-[var(--lab-accent)] underline-offset-2 hover:underline"
            @click="emit('focus', event.organ)"
          >
            {{ organs.get(event.organ)?.name }} →
          </button>
        </span>
      </li>
    </TransitionGroup>
  </div>
</template>

<style scoped>
.living-filter {
  color: var(--lab-ink-soft);
  border: 1px solid var(--lab-line);
}
.living-filter.is-active {
  background: var(--lab-ink);
  border-color: var(--lab-ink);
  color: #221b17;
}
.living-feed-item {
  background: rgb(255 236 222 / 0.035);
  border: 1px solid transparent;
}
.living-feed-item:first-child {
  border-color: var(--lab-line);
  background: rgb(255 236 222 / 0.07);
}
.living-feed-enter-active {
  transition:
    opacity 260ms ease,
    transform 260ms ease;
}
.living-feed-enter-from {
  /* Never fully invisible: on a starved main thread the fade can lag behind. */
  opacity: 0.4;
  transform: translateY(-6px);
}
@media (prefers-reduced-motion: reduce) {
  .living-feed-enter-active {
    transition: none;
  }
}
</style>
