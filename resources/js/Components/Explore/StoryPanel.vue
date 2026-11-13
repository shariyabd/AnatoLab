<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { UiButton, UiEmptyState } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import { useNarration, type NarrationMode } from '@/composables/useNarration'
import type { CommunicationChannel, OrganStoryDto } from '@/types/body'

/**
 * The body story — the Explore panel's "Body story" tab (handover 19, C4 + C7).
 *
 * How the organ works, what it needs, what harms it, who it talks to and a day
 * in numbers, plus "Let the organ speak": its first-person narration read
 * aloud in the page's language with a live caption.
 *
 * Partner chips open that organ in Explore when it is one the library can
 * open (`openable`), and are plain text otherwise — a link to an organ with no
 * model would be a dead end. Opening goes through the page (`open-organ`) so
 * it is the same partial reload as a library click, not a full navigation.
 *
 * The narration stops on an organ switch and when the panel unmounts; the
 * caption always plays, voice or no voice (decision D5).
 */
const props = withDefaults(
  defineProps<{
    organName: string
    organSlug: string
    story: OrganStoryDto | null
    /** Organ slugs the library can open. */
    openable?: readonly string[]
  }>(),
  { openable: () => [] },
)

const emit = defineEmits<{
  (event: 'open-organ', slug: string): void
}>()

const { t, locale } = useI18n()
const narration = useNarration()

const CHANNEL_ICONS: Record<CommunicationChannel, string> = {
  nerve: 'zap',
  hormone: 'droplet',
  blood: 'heart-pulse',
  lymph: 'shield',
  mechanical: 'move',
}

const CHANNEL_TINTS: Record<CommunicationChannel, string> = {
  nerve: 'bg-[var(--color-warning-soft)] text-[var(--color-warning-ink)]',
  hormone: 'bg-[var(--color-info-soft)] text-[var(--color-info-ink)]',
  blood: 'bg-[var(--color-danger-soft)] text-[var(--color-danger-ink)]',
  lymph: 'bg-[var(--color-success-soft)] text-[var(--color-success-ink)]',
  mechanical: 'bg-[var(--color-surface-sunk)] text-[var(--color-ink-soft)]',
}

const paragraphs = computed(() =>
  (props.story?.howItWorks ?? '')
    .split(/\n{2,}/)
    .map((paragraph) => paragraph.trim())
    .filter((paragraph) => paragraph !== ''),
)

const openableSet = computed(() => new Set(props.openable))

// ----------------------------------------------------------------- narration

/** How the last run played, so the note survives the end of the caption. */
const lastMode = ref<NarrationMode | null>(null)

const captionsNote = computed(() => {
  if (lastMode.value !== 'captions') return null
  if (!narration.supported) return t('explore.story.no_speech')
  return t('explore.story.no_voice', {
    language: t(`explore.story.language.${locale.value}`),
  })
})

function play(): void {
  const text = props.story?.narration ?? ''
  if (text.trim() === '') return
  lastMode.value = narration.speak(text, locale.value)
}

function stop(): void {
  narration.stop()
}

// A new organ, or a new language, is a new story: the old one stops.
watch(
  () => [props.organSlug, locale.value] as const,
  () => {
    narration.stop()
    lastMode.value = null
  },
)

const captionBox = ref<HTMLElement | null>(null)

// Keeps the sentence being read in view inside the caption box.
watch(narration.current, (index) => {
  if (index < 0) return
  void nextTick(() => {
    const line = captionBox.value?.querySelector<HTMLElement>(`[data-sentence="${String(index)}"]`)
    if (line !== null && line !== undefined && typeof line.scrollIntoView === 'function') {
      line.scrollIntoView({ block: 'nearest', behavior: 'smooth' })
    }
  })
})

defineExpose({ play, stop })
</script>

<template>
  <section
    class="rounded-card bg-[var(--color-surface)] p-5 shadow-card sm:p-6"
    aria-labelledby="story-heading"
    data-story-panel
  >
    <SectionLabel tag="h2" id="story-heading">{{ t('explore.story.heading') }}</SectionLabel>

    <UiEmptyState
      v-if="story === null"
      compact
      icon="book-open"
      :title="t('explore.story.empty_title')"
      :description="t('explore.story.empty_description')"
      class="mt-2"
    />

    <div v-else class="mt-3 space-y-6">
      <!-- Let the organ speak. -->
      <div class="rounded-tile bg-[var(--color-accent-soft)] p-4" data-narration>
        <div class="flex flex-wrap items-center gap-2">
          <UiButton v-if="!narration.speaking.value" icon="volume" data-speak @click="play">
            {{ t('explore.story.speak', { organ: organName }) }}
          </UiButton>
          <template v-else>
            <UiButton
              variant="secondary"
              size="sm"
              :icon="narration.paused.value ? 'play' : 'pause'"
              data-pause
              @click="narration.toggle()"
            >
              {{ narration.paused.value ? t('explore.story.resume') : t('explore.story.pause') }}
            </UiButton>
            <UiButton variant="ghost" size="sm" icon="stop" data-stop @click="stop">
              {{ t('explore.story.stop') }}
            </UiButton>
            <span class="text-ui text-[var(--color-accent-ink)]" role="status">
              {{
                narration.paused.value
                  ? t('explore.story.paused')
                  : t('explore.story.speaking', { organ: organName })
              }}
            </span>
          </template>
        </div>

        <p
          v-if="captionsNote"
          class="mt-3 flex gap-2 text-[0.8125rem] leading-relaxed text-[var(--color-ink-soft)]"
          data-captions-note
        >
          <Icon name="volume-off" class="mt-0.5 size-3.5 shrink-0" />
          <span>{{ captionsNote }}</span>
        </p>

        <!-- The caption: every sentence, the one being read highlighted. -->
        <div
          v-if="narration.speaking.value"
          ref="captionBox"
          class="mt-3 max-h-56 overflow-y-auto rounded-tile bg-[var(--color-surface)] p-3.5"
          :aria-label="t('explore.story.caption_label')"
          role="region"
          data-caption
        >
          <p class="font-body text-[1rem] leading-relaxed">
            <span
              v-for="(sentence, index) in narration.sentences.value"
              :key="index"
              :data-sentence="index"
              class="rounded-[0.25rem] transition-colors duration-[var(--duration-quick)]"
              :class="
                index === narration.current.value
                  ? 'bg-[var(--color-accent-soft)] text-[var(--color-ink)]'
                  : 'text-[var(--color-ink-muted)]'
              "
              :aria-current="index === narration.current.value ? 'true' : undefined"
              >{{ sentence }}{{ ' ' }}</span
            >
          </p>
        </div>
      </div>

      <div>
        <SectionLabel tag="h3">{{ t('explore.story.how_it_works') }}</SectionLabel>
        <p
          v-for="(paragraph, index) in paragraphs"
          :key="index"
          class="mt-2 font-body text-body text-[var(--color-ink-soft)]"
        >
          {{ paragraph }}
        </p>
      </div>

      <div v-if="story.needs.length > 0">
        <SectionLabel tag="h3">{{ t('explore.story.needs') }}</SectionLabel>
        <ul class="mt-2 grid gap-2">
          <li
            v-for="(card, index) in story.needs"
            :key="`need-${index}`"
            class="flex gap-3 rounded-tile bg-[var(--color-success-soft)] p-3"
          >
            <Icon
              :name="card.icon"
              class="mt-0.5 size-4 shrink-0 text-[var(--color-success-ink)]"
            />
            <span class="min-w-0">
              <span class="block text-ui font-semibold text-[var(--color-ink)]">{{
                card.title
              }}</span>
              <span
                class="mt-0.5 block text-[0.875rem] leading-relaxed text-[var(--color-ink-soft)]"
              >
                {{ card.detail }}
              </span>
            </span>
          </li>
        </ul>
      </div>

      <div v-if="story.harms.length > 0">
        <SectionLabel tag="h3">{{ t('explore.story.harms') }}</SectionLabel>
        <ul class="mt-2 grid gap-2">
          <li
            v-for="(card, index) in story.harms"
            :key="`harm-${index}`"
            class="flex gap-3 rounded-tile bg-[var(--color-danger-soft)] p-3"
          >
            <Icon :name="card.icon" class="mt-0.5 size-4 shrink-0 text-[var(--color-danger-ink)]" />
            <span class="min-w-0">
              <span class="block text-ui font-semibold text-[var(--color-ink)]">{{
                card.title
              }}</span>
              <span
                class="mt-0.5 block text-[0.875rem] leading-relaxed text-[var(--color-ink-soft)]"
              >
                {{ card.detail }}
              </span>
            </span>
          </li>
        </ul>
      </div>

      <div v-if="story.communication.length > 0">
        <SectionLabel tag="h3">{{ t('explore.story.communicates') }}</SectionLabel>
        <ul class="mt-2 space-y-3" data-communication>
          <li
            v-for="(link, index) in story.communication"
            :key="`link-${index}`"
            class="border-b border-[var(--color-hairline)] pb-3 last:border-b-0 last:pb-0"
          >
            <div class="flex flex-wrap items-center gap-2">
              <span
                class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[0.75rem] font-medium"
                :class="CHANNEL_TINTS[link.channel]"
                :title="
                  t('explore.story.channel_label', {
                    channel: t(`explore.story.channel.${link.channel}`),
                  })
                "
                :data-channel="link.channel"
              >
                <Icon :name="CHANNEL_ICONS[link.channel]" class="size-3.5" />
                {{ t(`explore.story.channel.${link.channel}`) }}
              </span>
              <a
                v-if="link.organ !== null && openableSet.has(link.organ)"
                :href="`/explore/${link.organ}`"
                class="inline-flex items-center gap-1 rounded-full border border-[var(--color-hairline-strong)] px-2.5 py-0.5 text-[0.8125rem] font-medium text-[var(--color-ink)] transition-colors hover:border-[var(--color-accent)] hover:bg-[var(--color-accent-soft)] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[var(--color-accent-strong)]"
                :aria-label="t('explore.story.open_partner', { organ: link.partner })"
                :data-partner="link.organ"
                @click.prevent="emit('open-organ', link.organ)"
              >
                {{ link.partner }}
                <Icon name="arrow-right" class="size-3" />
              </a>
              <span
                v-else
                class="inline-flex items-center rounded-full bg-[var(--color-surface-sunk)] px-2.5 py-0.5 text-[0.8125rem] font-medium text-[var(--color-ink-soft)]"
              >
                {{ link.partner }}
              </span>
            </div>
            <p class="mt-1.5 text-[0.875rem] leading-relaxed text-[var(--color-ink-soft)]">
              {{ link.message }}
            </p>
          </li>
        </ul>
      </div>

      <div v-if="story.dailyNumbers.length > 0">
        <SectionLabel tag="h3">{{ t('explore.story.daily_numbers') }}</SectionLabel>
        <dl class="mt-2 grid grid-cols-2 gap-2">
          <div
            v-for="(item, index) in story.dailyNumbers"
            :key="`number-${index}`"
            class="flex flex-col rounded-tile bg-[var(--color-surface-sunk)] p-3"
          >
            <dt class="order-2 mt-0.5 text-[0.8125rem] leading-snug text-[var(--color-ink-soft)]">
              {{ item.label }}
            </dt>
            <dd class="order-1 font-display text-[1.25rem] leading-snug text-[var(--color-ink)]">
              {{ item.value }}
            </dd>
          </div>
        </dl>
      </div>
    </div>
  </section>
</template>
