<script setup lang="ts">
import { computed, toRef, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import { useNarration, type NarrationLocale } from '@/composables/useNarration'
import { nowText } from './livingText'
import { useOrganStory } from './useOrganStory'
import type { CommunicationChannel } from '@/types/body'
import type { LivingOrgan, LivingScenarioName, LivingVitals } from '@/types/living'

/**
 * The organ drawer: what the clicked organ is, what it is doing right now in
 * this scenario (with live numbers), and its story — how it works, what it
 * needs, what harms it, how it talks to other parts — plus "Let it speak",
 * which reads its first-person narration aloud with captions (C7).
 *
 * The story is fetched when the drawer opens; the narration is already in the
 * page props, so speaking can start before the story arrives.
 */
const props = defineProps<{
  organ: LivingOrgan | null
  scenario: LivingScenarioName
  vitals: LivingVitals | null
  /** The page's X-ray state; the drawer covers the layers panel, so it offers the switch too. */
  xray?: boolean
}>()

const emit = defineEmits<{
  close: []
  focus: [slug: string]
  'update:xray': [on: boolean]
}>()

const { t, locale } = useI18n()
const narration = useNarration()

const storySlug = computed(() =>
  props.organ !== null && props.organ.hasStory ? props.organ.slug : null,
)
const { story, isLoading, failed, retry } = useOrganStory(
  storySlug,
  toRef(() => locale.value),
)

const now = computed(() =>
  props.organ === null
    ? ''
    : nowText(props.organ.slug, props.scenario, props.vitals, props.organ.name, t, locale.value),
)

const narrationText = computed(() => story.value?.narration || props.organ?.narration || '')
const narrationLocale = computed<NarrationLocale>(() => (locale.value === 'bn' ? 'bn' : 'en'))

const silentReason = computed<string | null>(() => {
  if (!narration.speaking.value || narration.mode.value !== 'captions') return null
  if (!narration.supported) return t('living.drawer.speech_unsupported')
  return narrationLocale.value === 'bn'
    ? t('living.drawer.no_bangla_voice')
    : t('living.drawer.no_voice')
})

function toggleSpeech(): void {
  if (narration.speaking.value) {
    narration.stop()
    return
  }
  if (narrationText.value !== '') narration.speak(narrationText.value, narrationLocale.value)
}

// A different organ (or none) must never keep talking about the last one.
watch(
  () => props.organ?.slug,
  () => narration.stop(),
)

const CHANNEL_ICON: Readonly<Record<CommunicationChannel, string>> = {
  nerve: 'zap',
  hormone: 'sparkles',
  blood: 'droplet',
  lymph: 'shield',
  mechanical: 'move',
}
</script>

<template>
  <article
    v-if="organ !== null"
    class="flex min-h-0 flex-col"
    :aria-labelledby="`living-organ-${organ.slug}`"
    data-testid="living-organ-drawer"
  >
    <header class="flex items-start gap-3">
      <div class="min-w-0 flex-1">
        <p class="flex items-center gap-1.5 text-[0.75rem] text-[var(--lab-muted)]">
          <span
            class="size-2 rounded-full"
            :style="{ background: organ.system.color }"
            aria-hidden="true"
          />
          {{ organ.system.name }}
        </p>
        <h2
          :id="`living-organ-${organ.slug}`"
          class="mt-0.5 font-serif text-[1.5rem] leading-tight font-semibold text-[var(--lab-ink)]"
        >
          {{ organ.name }}
        </h2>
        <p
          v-if="organ.tagline"
          class="mt-1 text-[0.875rem] leading-snug text-[var(--lab-ink-soft)]"
        >
          {{ organ.tagline }}
        </p>
      </div>
      <button
        type="button"
        class="flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-full text-[var(--lab-muted)] hover:bg-[rgb(255_236_222/0.08)] hover:text-[var(--lab-ink)]"
        :aria-label="t('living.drawer.close')"
        data-testid="living-organ-close"
        @click="emit('close')"
      >
        <Icon name="x" class="size-4" />
      </button>
    </header>

    <div class="mt-3 flex flex-wrap gap-2">
      <button
        type="button"
        class="living-speak inline-flex cursor-pointer items-center gap-2 rounded-full px-3.5 py-2 text-[0.8125rem] font-semibold"
        :class="{ 'is-speaking': narration.speaking.value }"
        :disabled="narrationText === ''"
        :aria-pressed="narration.speaking.value ? 'true' : 'false'"
        data-testid="living-speak"
        @click="toggleSpeech"
      >
        <Icon :name="narration.speaking.value ? 'stop' : 'volume'" class="size-4" :weight="2" />
        {{
          narration.speaking.value
            ? t('living.drawer.stop_speaking')
            : t('living.drawer.let_it_speak')
        }}
      </button>
      <button
        type="button"
        class="living-ghost inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3 py-2 text-[0.8125rem]"
        @click="emit('focus', organ.slug)"
      >
        <Icon name="crosshair" class="size-4" />
        {{ t('living.drawer.focus') }}
      </button>
      <button
        v-if="xray !== undefined"
        type="button"
        class="living-ghost inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3 py-2 text-[0.8125rem]"
        :class="{ 'is-on': xray }"
        :aria-pressed="xray ? 'true' : 'false'"
        data-testid="living-organ-xray"
        @click="emit('update:xray', !xray)"
      >
        <Icon name="eye" class="size-4" />
        {{ t('living.drawer.xray') }}
      </button>
      <Link
        v-if="organ.exploreUrl"
        :href="organ.exploreUrl"
        class="living-ghost inline-flex items-center gap-1.5 rounded-full px-3 py-2 text-[0.8125rem]"
      >
        {{ t('living.drawer.open_in_explore') }}
        <Icon name="arrow-right" class="size-4" />
      </Link>
    </div>

    <div class="living-scroll mt-3 min-h-0 flex-1 space-y-4 overflow-y-auto pr-1">
      <!-- Narration captions -->
      <section
        v-if="narration.speaking.value"
        class="rounded-xl border border-[var(--lab-line)] bg-[rgb(0_0_0/0.2)] p-3"
        data-testid="living-captions"
      >
        <h3 class="living-eyebrow mb-1.5">{{ t('living.drawer.narration_title') }}</h3>
        <p v-if="silentReason" class="mb-2 text-[0.75rem] text-[#ffcf9a]">{{ silentReason }}</p>
        <p class="text-[0.9375rem] leading-relaxed" :lang="narration.locale.value">
          <span
            v-for="(sentence, index) in narration.sentences.value"
            :key="index"
            class="transition-colors"
            :class="
              index === narration.current.value
                ? 'text-[var(--lab-ink)]'
                : 'text-[var(--lab-muted)]'
            "
            >{{ sentence }}{{ ' ' }}</span
          >
        </p>
      </section>
      <p v-else-if="narrationText === ''" class="text-[0.75rem] text-[var(--lab-muted)]">
        {{ t('living.drawer.no_narration') }}
      </p>

      <!-- Right now -->
      <section class="living-now rounded-xl p-3" data-testid="living-organ-now">
        <h3 class="living-eyebrow mb-1 !text-[var(--lab-accent)]">
          {{ t('living.drawer.now_title') }} · {{ t(`living.scenario.${scenario}`) }}
        </h3>
        <p class="text-[0.875rem] leading-relaxed text-[var(--lab-ink)]">{{ now }}</p>
      </section>

      <!-- Story -->
      <p
        v-if="!organ.hasStory"
        class="text-[0.8125rem] text-[var(--lab-muted)]"
        data-testid="living-story-draft"
      >
        {{ t('living.drawer.story_draft') }}
      </p>
      <p v-else-if="isLoading" class="text-[0.8125rem] text-[var(--lab-muted)]" role="status">
        {{ t('living.drawer.loading_story') }}
      </p>
      <div v-else-if="failed" class="text-[0.8125rem] text-[#ffb4a6]" role="alert">
        {{ t('living.drawer.story_failed') }}
        <button type="button" class="ml-1 cursor-pointer underline" @click="retry">
          {{ t('living.drawer.retry') }}
        </button>
      </div>
      <template v-else-if="story">
        <section data-testid="living-story">
          <h3 class="living-eyebrow mb-1">{{ t('living.drawer.how_it_works') }}</h3>
          <p class="text-[0.875rem] leading-relaxed text-[var(--lab-ink-soft)]">
            {{ story.howItWorks }}
          </p>
        </section>

        <section v-if="story.needs.length > 0">
          <h3 class="living-eyebrow mb-1.5">{{ t('living.drawer.needs') }}</h3>
          <ul class="space-y-1.5">
            <li
              v-for="(card, index) in story.needs"
              :key="index"
              class="living-card living-card--good"
            >
              <Icon :name="card.icon" class="mt-0.5 size-4 shrink-0 text-[#8fd6a8]" />
              <span>
                <span class="block text-[0.8125rem] font-semibold text-[var(--lab-ink)]">{{
                  card.title
                }}</span>
                <span class="block text-[0.8125rem] leading-snug text-[var(--lab-ink-soft)]">{{
                  card.detail
                }}</span>
              </span>
            </li>
          </ul>
        </section>

        <section v-if="story.harms.length > 0">
          <h3 class="living-eyebrow mb-1.5">{{ t('living.drawer.harms') }}</h3>
          <ul class="space-y-1.5">
            <li
              v-for="(card, index) in story.harms"
              :key="index"
              class="living-card living-card--bad"
            >
              <Icon :name="card.icon" class="mt-0.5 size-4 shrink-0 text-[#ff9f8f]" />
              <span>
                <span class="block text-[0.8125rem] font-semibold text-[var(--lab-ink)]">{{
                  card.title
                }}</span>
                <span class="block text-[0.8125rem] leading-snug text-[var(--lab-ink-soft)]">{{
                  card.detail
                }}</span>
              </span>
            </li>
          </ul>
        </section>

        <section v-if="story.communication.length > 0">
          <h3 class="living-eyebrow mb-1.5">{{ t('living.drawer.communication') }}</h3>
          <ul class="space-y-1.5">
            <li v-for="(link, index) in story.communication" :key="index" class="living-card">
              <Icon
                :name="CHANNEL_ICON[link.channel]"
                class="mt-0.5 size-4 shrink-0 text-[var(--lab-accent)]"
              />
              <span class="min-w-0">
                <span class="flex flex-wrap items-center gap-1.5">
                  <span class="text-[0.8125rem] font-semibold text-[var(--lab-ink)]">{{
                    link.partner
                  }}</span>
                  <span
                    class="rounded-full border border-[var(--lab-line-strong)] px-1.5 text-[0.6875rem] text-[var(--lab-muted)]"
                  >
                    {{ t(`living.drawer.channel.${link.channel}`) }}
                  </span>
                </span>
                <span class="block text-[0.8125rem] leading-snug text-[var(--lab-ink-soft)]">{{
                  link.message
                }}</span>
              </span>
            </li>
          </ul>
        </section>

        <section v-if="story.dailyNumbers.length > 0">
          <h3 class="living-eyebrow mb-1.5">{{ t('living.drawer.daily_numbers') }}</h3>
          <dl class="grid grid-cols-2 gap-1.5">
            <div
              v-for="(entry, index) in story.dailyNumbers"
              :key="index"
              class="rounded-xl border border-[var(--lab-line)] px-2.5 py-2"
            >
              <dt class="text-[0.6875rem] text-[var(--lab-muted)]">{{ entry.label }}</dt>
              <dd class="text-[0.875rem] font-semibold text-[var(--lab-ink)]">{{ entry.value }}</dd>
            </div>
          </dl>
        </section>
      </template>
    </div>
  </article>
</template>

<style scoped>
.living-speak {
  background: var(--lab-accent-strong);
  color: #fff;
}
.living-speak:hover:not(:disabled) {
  background: var(--lab-accent);
}
.living-speak:disabled {
  opacity: 0.45;
  cursor: default;
}
.living-speak.is-speaking {
  background: var(--lab-ink);
  color: #221b17;
}
.living-ghost {
  border: 1px solid var(--lab-line-strong);
  color: var(--lab-ink-soft);
}
.living-ghost:hover {
  color: var(--lab-ink);
  background: rgb(255 236 222 / 0.06);
}
.living-ghost.is-on {
  border-color: var(--lab-accent);
  color: var(--lab-ink);
  background: rgb(240 138 111 / 0.16);
}
.living-now {
  background: linear-gradient(135deg, rgb(240 138 111 / 0.16), rgb(240 138 111 / 0.04));
  border: 1px solid rgb(240 138 111 / 0.3);
}
.living-card {
  display: flex;
  gap: 0.6rem;
  border-radius: 0.75rem;
  border: 1px solid var(--lab-line);
  padding: 0.55rem 0.7rem;
  background: rgb(255 236 222 / 0.03);
}
.living-card--good {
  border-color: rgb(143 214 168 / 0.22);
}
.living-card--bad {
  border-color: rgb(255 159 143 / 0.22);
}
</style>
