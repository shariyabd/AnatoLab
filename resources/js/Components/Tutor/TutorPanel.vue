<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiButton } from '@/Components/Ui'
import { controlClasses } from '@/Components/Ui/controlClasses'
import ShowMeOfferChip from '@/Components/Demo/ShowMeOfferChip.vue'
import TutorActionChip from '@/Components/Tutor/TutorActionChip.vue'
import TutorMessage from '@/Components/Tutor/TutorMessage.vue'
import ListeningIndicator, { type IndicatorState } from '@/Components/Voice/ListeningIndicator.vue'
import VoiceButton from '@/Components/Voice/VoiceButton.vue'
import VoiceSettings from '@/Components/Voice/VoiceSettings.vue'
import { toPlainText } from '@/Components/Tutor/markdown'
import { usePrefersReducedMotion } from '@/composables/usePrefersReducedMotion'
import { useShowMe, type ShowMeOfferPayload } from '@/composables/useShowMe'
import { useSound } from '@/composables/useSound'
import { jsonHeaders, useTutor } from '@/composables/useTutor'
import { useTutorI18n } from '@/composables/useTutorI18n'
import { useTutorPractice } from '@/composables/useTutorPractice'
import { useVoice } from '@/composables/useVoice'
import { speechProvidersFor } from '@/voice'
import { ConversationLoop, type LoopState, type LoopStopReason } from '@/voice/conversationLoop'
import {
  DEFAULT_PREFERENCES,
  fetchPreferences,
  loadLocalPreferences,
  savePreferences,
  type VoicePreferences,
} from '@/voice/preferences'
import type { VoiceMode } from '@/voice/types'
import type {
  PendingQuestion,
  PointAskView,
  TutorActionPayload,
  TutorAskContext,
  TutorConversation,
  TutorIntent,
  TutorSubject,
  TutorTurn,
} from '@/types/tutor'

/**
 * The AI tutor, as a self-contained component — redesigned for handover 18 (C3).
 *
 * It takes its subject entirely through props: give it the selected organ and
 * structure and it works anywhere (Explore, the tutor workspace, a lesson),
 * with no knowledge of the viewer. The original five props and the absence of
 * required emits are unchanged, so every existing host keeps working.
 *
 * The conversation is kept per organ: a structure change inserts a small
 * divider rather than wiping the thread, and coming back to an organ brings
 * its thread back.
 *
 * It never renders a status code, a provider name, or a stack trace. An outage
 * shows a sentence and leaves everything around it working (PRD §40).
 *
 * Handover 19: every string is a `tutor.*` catalog key, replies arrive in the
 * page's language (the server reads the locale), voice input listens in
 * Bangla (bn-BD, falling back to bn-IN) when the page is Bangla, and
 * read-aloud uses a Bangla voice — or says the device has none.
 *
 * Handover 23: the microphone is a VoiceButton with three modes — tap to
 * talk, hold to talk, and a hands-free conversation loop — plus a listening
 * indicator and voice settings (voice, male/female where known, speed, mode,
 * read-aloud), saved per learner. A spoken question is sent exactly like a
 * typed one, with the same lesson and view context, so 3D actions in the
 * reply run while it is read aloud.
 *
 * Handover 30: with `showMeOffers`, a free-text question (typed or spoken)
 * also asks, without delaying the reply, whether there is something to
 * demonstrate; a match shows a "Watch: …" chip under the reply. The chip only
 * emits `show-me`; nothing plays until the student presses it.
 */
const props = withDefaults(
  defineProps<{
    organSlug?: string | null
    organName?: string | null
    structureId?: number | null
    structureName?: string | null
    /** Rendered in the header; the host page usually knows a better one. */
    heading?: string
    /** Show the Explain / Hint / Quiz me row. */
    quickActions?: boolean
    /**
     * A 3D viewer is listening to `actions` (handover 21): show "Show me
     * again" under replies that moved it. Off by default, so hosts with no
     * viewer show only simulation offers.
     */
    viewerActions?: boolean
    /**
     * Point-and-Ask (handover 22): a tapped chip for the panel to send. A new
     * object is a new question; the same object is never sent twice.
     */
    pendingQuestion?: PendingQuestion | null
    /** The lesson the student is in; the server reads its title, not this. */
    lessonSlug?: string | null
    /** Reads the 3D view at the moment a question is sent. */
    viewContext?: (() => PointAskView | null) | null
    /** Handover 30: offer "Show me" demonstrations for free-text questions. */
    showMeOffers?: boolean
  }>(),
  {
    organSlug: null,
    organName: null,
    structureId: null,
    structureName: null,
    heading: undefined,
    quickActions: true,
    viewerActions: false,
    pendingQuestion: null,
    lessonSlug: null,
    viewContext: null,
    showMeOffers: false,
  },
)

const emit = defineEmits<{
  /** The server id of the current thread, whenever a reply creates or continues one. */
  (event: 'conversation', id: number): void
  /**
   * A live reply carried 3D actions, or the student asked to see them again
   * (handover 21). Already validated server-side; the host's command runner
   * re-validates them before the viewer sees any.
   */
  (event: 'actions', actions: readonly TutorActionPayload[]): void
  /** The student pressed a show-me offer's chip (handover 30). */
  (event: 'show-me', offer: ShowMeOfferPayload): void
}>()

function actionsOf(entry: {
  readonly actions?: readonly TutorActionPayload[]
}): readonly TutorActionPayload[] {
  return entry.actions ?? []
}

const subject = (): TutorSubject => ({
  organSlug: props.organSlug,
  organName: props.organName,
  structureId: props.structureId,
  structureName: props.structureName,
})

const {
  entries,
  isThinking,
  error,
  conversationId,
  latestLiveKey,
  reset,
  restore,
  noteContextChange,
  ask,
  explain,
  hint,
} = useTutor(subject)

const { t, locale, speechLang } = useTutorI18n()
const { isStarting, practiceAvailable, startPractice } = useTutorPractice()
const page = usePage()
const voice = useVoice({
  lang: () => speechLang.value,
  ...speechProvidersFor((page?.props as Record<string, unknown> | undefined)?.voiceProvider),
})
const reducedMotion = usePrefersReducedMotion()
const { play } = useSound()

const draft = ref('')
const notice = ref<string | null>(null)
const inputEl = ref<HTMLInputElement | null>(null)
const scroller = ref<HTMLElement | null>(null)
const inputId = `tutor-question-${useId()}`

const headingText = computed(() => props.heading ?? t('tutor.panel.heading'))
const focus = computed(() => props.structureName ?? props.organName ?? null)
const contextLabel = computed(() => {
  if (props.structureName && props.organName) return `${props.structureName} · ${props.organName}`

  return focus.value
})
const hasContext = computed(() => props.structureId !== null || props.organSlug !== null)
const canSend = computed(() => draft.value.trim().length >= 3 && !isThinking.value)
const showQuizMe = computed(() => practiceAvailable.value && props.organSlug !== null)

/** English reads a name mid-sentence in lower case; Bangla has no case. */
const inSentence = (name: string): string => (locale.value === 'en' ? name.toLowerCase() : name)

/** An example that fits what is selected, rather than one fixed heart question. */
const placeholder = computed(() =>
  focus.value === null
    ? t('tutor.panel.placeholder_any')
    : t('tutor.panel.placeholder_focus', { name: inSentence(focus.value) }),
)

const starters = computed<string[]>(() => {
  const name = focus.value
  if (name === null) return [t('tutor.panel.starter_heart'), t('tutor.panel.starter_lungs')]

  const starters = [
    t('tutor.panel.starter_what_does', { name: inSentence(name) }),
    t('tutor.panel.starter_where', { name: inSentence(name) }),
  ]

  // A whole organ also has a story to tell (handover 19): what harms it.
  if (props.structureName === null && props.organName !== null) {
    starters.push(t('tutor.panel.starter_harms', { name: inSentence(props.organName) }))
  }

  return starters
})

/* ---- Read aloud ------------------------------------------------------- */

const READ_ALOUD_KEY = 'anatolab.tutor.readAloud'

function loadReadAloud(): boolean {
  try {
    return window.localStorage.getItem(READ_ALOUD_KEY) === '1'
  } catch {
    return false
  }
}

const readAloud = ref(voice.synthesisSupported && loadReadAloud())

/** The hands-free conversation's state (handover 23, phase 5). */
const loopState = ref<LoopState>('idle')
const conversationOn = computed(() => loopState.value !== 'idle')

/** Read-aloud is on but the device cannot speak this language (Bangla). */
const noVoice = computed(
  () => (readAloud.value || conversationOn.value) && !voice.hasVoiceFor(speechLang.value),
)

function setReadAloud(on: boolean): void {
  readAloud.value = voice.synthesisSupported && on
  if (!readAloud.value) voice.stopSpeaking()
  try {
    window.localStorage.setItem(READ_ALOUD_KEY, readAloud.value ? '1' : '0')
  } catch {
    // Storage blocked: the toggle still works for this visit.
  }
}

function toggleReadAloud(): void {
  setReadAloud(!readAloud.value)
  updatePreferences({ autoRead: readAloud.value })
}

/* ---- Voice preferences (handover 23) ---------------------------------- */

const signedIn = computed(() => {
  const auth = (page?.props as Record<string, unknown> | undefined)?.auth as
    { user?: unknown } | undefined

  return auth?.user !== null && auth?.user !== undefined
})

const preferences = ref<VoicePreferences>({ ...DEFAULT_PREFERENCES, autoRead: readAloud.value })
const settingsOpen = ref(false)
const hasVoiceControls = computed(() => voice.recognitionSupported || voice.synthesisSupported)

/** Make the voice follow `next`; read-aloud too, unless told this device decides it. */
function applyPreferences(next: VoicePreferences, options: { readAloud: boolean }): void {
  preferences.value = next
  voice.setRate(next.rate)
  voice.setGender(next.gender ?? 'any')
  voice.setVoice(next.voiceUri)
  if (next.mode !== voice.mode.value) setVoiceMode(next.mode)
  if (options.readAloud && next.autoRead !== readAloud.value) setReadAloud(next.autoRead)
}

function updatePreferences(changes: Partial<VoicePreferences>): void {
  const next = { ...preferences.value, ...changes }
  applyPreferences(next, { readAloud: 'autoRead' in changes })
  void savePreferences(next, { remote: signedIn.value })
}

/* A voice saved by URI may load after the page does (Chrome lists voices late). */
watch(voice.availableVoices, () => {
  const uri = preferences.value.voiceUri
  if (uri !== null && voice.selectedVoice.value === null) voice.setVoice(uri)
})

onMounted(() => {
  const local = loadLocalPreferences()
  // Read-aloud already has its own switch on this device; it wins when set.
  const deviceDecides = readAloudStored()
  if (local !== null) applyPreferences(local, { readAloud: !deviceDecides })
  if (!signedIn.value) return

  void fetchPreferences().then((remote) => {
    if (remote !== null) applyPreferences(remote, { readAloud: !deviceDecides })
  })
})

function readAloudStored(): boolean {
  try {
    return window.localStorage.getItem(READ_ALOUD_KEY) !== null
  } catch {
    return false
  }
}

/** Notes a question asked by voice (`voice_turn`, recorded server-side). */
function recordVoiceTurn(mode: VoiceMode): void {
  if (!signedIn.value) return
  void fetch('/api/v1/voice/turns', {
    method: 'POST',
    credentials: 'same-origin',
    headers: jsonHeaders(true),
    body: JSON.stringify({ mode }),
  }).catch(() => undefined)
}

/* ---- Context changes -------------------------------------------------- */

watch(
  () => [props.organSlug, props.structureId] as const,
  ([organ, structure], [previousOrgan, previousStructure]) => {
    notice.value = null
    if (organ !== previousOrgan || structure === previousStructure) return

    noteContextChange(
      t('tutor.panel.now_asking_about', { name: focus.value ?? t('tutor.panel.whole_organ') }),
    )
  },
)

/* ---- New replies ------------------------------------------------------ */

watch(latestLiveKey, (key) => {
  if (key === null) return
  // In a hands-free conversation the loop reads the reply itself.
  if (!conversationOn.value) voice.stopSpeaking()
  play('tick')

  const reply = entries.value.find((entry) => entry.key === key)
  if (
    readAloud.value &&
    !conversationOn.value &&
    reply !== undefined &&
    reply.role === 'assistant'
  ) {
    voice.speak(toPlainText((reply as TutorTurn).content), speechLang.value)
  }

  if (reply !== undefined && reply.role === 'assistant') {
    const actions = actionsOf(reply)
    if (actions.length > 0) emit('actions', actions)
  }
})

watch(conversationId, (id) => {
  if (id !== null) emit('conversation', id)
})

function scrollToEnd(): void {
  void nextTick(() => {
    const el = scroller.value
    if (el === null) return
    if (typeof el.scrollTo === 'function') {
      el.scrollTo({ top: el.scrollHeight, behavior: reducedMotion.value ? 'auto' : 'smooth' })
    } else {
      el.scrollTop = el.scrollHeight
    }
  })
}

watch(() => [entries.value.length, isThinking.value, error.value], scrollToEnd)

/* ---- Actions ---------------------------------------------------------- */

/** Lesson and view travel with every question (handover 22). */
function askContext(intent: TutorIntent | null = null): TutorAskContext {
  return {
    intent,
    lessonSlug: props.lessonSlug,
    view: props.viewContext?.() ?? null,
  }
}

/* ---- Show me offers (handover 30) ------------------------------------- */

const showMe = useShowMe()

/** The offer for the latest question, shown under the reply that followed it. */
const showMeOffer = ref<{ offer: ShowMeOfferPayload; after: string | null } | null>(null)
let showMeTicket = 0

/** Asks in the background; a failed or stale match shows nothing. */
function offerShowMe(question: string, ticket: number): void {
  const organSlug = props.organSlug
  if (organSlug === null) return

  const after = latestLiveKey.value
  void showMe.match(question, organSlug, props.structureId).then((offer) => {
    if (ticket === showMeTicket && offer !== null) showMeOffer.value = { offer, after }
  })
}

async function send(question: string, intent: TutorIntent | null = null): Promise<void> {
  voice.stopSpeaking()
  notice.value = null
  showMeOffer.value = null
  const ticket = ++showMeTicket
  const reply = ask(question, askContext(intent))
  if (intent === null && props.showMeOffers) offerShowMe(question, ticket)
  await reply
}

/** A Point-and-Ask chip: its question, sent with its intent. */
async function askIntent(intent: TutorIntent, text: string): Promise<void> {
  await send(text, intent)
}

let handledQuestion: PendingQuestion | null = null

watch(
  () => props.pendingQuestion,
  (question) => {
    if (question === null || question === undefined || question === handledQuestion) return
    handledQuestion = question
    void askIntent(question.intent, question.text)
  },
  { immediate: true },
)

async function submit(): Promise<void> {
  if (!canSend.value) return

  const question = draft.value.trim()
  draft.value = ''
  await send(question)
}

async function runExplain(): Promise<void> {
  voice.stopSpeaking()
  notice.value = null
  await explain(askContext())
}

async function runHint(): Promise<void> {
  voice.stopSpeaking()
  notice.value = null
  const question = draft.value.trim()
  draft.value = ''
  await hint(question)
}

async function quizMe(): Promise<void> {
  if (props.organSlug === null || isStarting.value) return

  notice.value = null
  const outcome = await startPractice({
    organSlug: props.organSlug,
    structureId: props.structureId,
  })

  if (outcome.ok) {
    play('whoosh')
    router.visit(`/exams/${encodeURIComponent(outcome.session.sessionId)}`)
    return
  }

  notice.value = outcome.message
}

/** A spoken question: sent like a typed one, then noted as a voice turn. */
async function sendVoice(question: string, mode: VoiceMode): Promise<void> {
  draft.value = ''
  await send(question)
  recordVoiceTurn(mode)
}

function toggleMic(): void {
  if (voice.isListening.value) {
    voice.stopListening()
    return
  }

  play('select')
  voice.startListening((transcript) => {
    if (transcript.trim().length >= 3) {
      void sendVoice(transcript.trim(), 'toggle')
    } else {
      draft.value = transcript
    }
  })
}

/* ---- Hold to talk ------------------------------------------------------ */

function startHold(): void {
  if (isThinking.value) return
  play('select')
  voice.startListening((transcript) => {
    // Sent on release; a fragment under three characters is discarded.
    if (transcript.trim().length >= 3) void sendVoice(transcript.trim(), 'hold')
  })
}

function endHold(): void {
  voice.stopListening()
}

/* ---- Hands-free conversation (phase 5) -------------------------------- */

const conversationNotice: Record<Exclude<LoopStopReason, 'user'>, string> = {
  silence: 'voice.conversation.ended_silence',
  timeout: 'voice.conversation.ended_time',
}

const loop = new ConversationLoop({
  listen: (handlers) =>
    voice.startListening(handlers.onFinal, speechLang.value, {
      onInterim: handlers.onInterim,
      onEnd: handlers.onEnd,
      keepSpeaking: handlers.keepSpeaking,
    }),
  cancelListening: () => voice.cancelListening(),
  send: async (text) => {
    const before = latestLiveKey.value
    await sendVoice(text, 'continuous')
    const key = latestLiveKey.value
    if (key === null || key === before) return null
    const reply = entries.value.find((entry) => entry.key === key)
    if (reply === undefined || reply.role !== 'assistant') return null

    return toPlainText((reply as TutorTurn).content)
  },
  speak: (text) => voice.speakAsync(text, speechLang.value),
  stopSpeaking: () => voice.stopSpeaking(),
  onState: (state) => {
    loopState.value = state
  },
  onStop: (reason) => {
    if (reason !== 'user') notice.value = t(conversationNotice[reason])
  },
})

function toggleConversation(): void {
  if (loop.active) {
    loop.stop()
    return
  }
  play('select')
  notice.value = null
  loop.start()
}

function setVoiceMode(mode: VoiceMode): void {
  if (loop.active) loop.stop()
  voice.setMode(mode)
}

function onVoiceToggle(): void {
  if (voice.mode.value === 'continuous') toggleConversation()
  else toggleMic()
}

/** What the indicator shows: the loop's state while it runs, else the mic's. */
const indicatorState = computed<IndicatorState>(() => {
  if (conversationOn.value) {
    if (loopState.value === 'sending') return 'thinking'
    if (loopState.value === 'speaking') return voice.isSpeaking.value ? 'speaking' : 'listening'

    return 'listening'
  }
  if (voice.isListening.value) return 'listening'
  if (voice.isSpeaking.value) return 'speaking'

  return 'idle'
})

// Leaving the page ends the conversation; useVoice releases the mic and speech.
onBeforeUnmount(() => loop.stop())

function focusInput(): void {
  inputEl.value?.focus()
}

function startNewThread(): void {
  voice.stopSpeaking()
  notice.value = null
  reset()
}

function restoreConversation(conversation: TutorConversation): void {
  voice.stopSpeaking()
  notice.value = null
  restore(conversation)
  scrollToEnd()
}

const inputValue = computed(() => (voice.isListening.value ? voice.interim.value : draft.value))

function onInput(event: Event): void {
  draft.value = (event.target as HTMLInputElement).value
}

defineExpose({ ask: send, askIntent, explain: runExplain, quizMe, focusInput, restoreConversation })
</script>

<template>
  <section
    class="flex h-full min-h-0 flex-col overflow-hidden rounded-card border border-[var(--color-hairline)] bg-[var(--color-paper)] shadow-card"
    :aria-label="t('tutor.panel.aria')"
    :lang="locale"
  >
    <header
      class="flex items-start gap-3 border-b border-[var(--color-hairline)] bg-[var(--color-surface)] px-4 py-3 sm:px-5"
    >
      <span
        class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-full bg-[var(--color-accent-strong)] text-[var(--color-on-accent)]"
        aria-hidden="true"
      >
        <Icon name="sparkles" class="size-4.5" />
      </span>
      <div class="min-w-0 flex-1">
        <h2 class="font-display text-[1.125rem] leading-tight font-semibold tracking-[-0.01em]">
          {{ headingText }}
        </h2>
        <p
          class="mt-1 inline-flex max-w-full items-center gap-1.5 rounded-full bg-[var(--color-surface-sunk)] px-2.5 py-0.5 text-[0.75rem] text-[var(--color-ink-soft)]"
          data-context-chip
        >
          <span
            class="size-1.5 shrink-0 rounded-full"
            :class="focus ? 'bg-[var(--color-accent)]' : 'bg-[var(--color-hairline-strong)]'"
            aria-hidden="true"
          />
          <span class="truncate">
            <template v-if="contextLabel">{{
              t('tutor.panel.asking_about', { label: contextLabel })
            }}</template>
            <template v-else>{{ t('tutor.panel.no_context') }}</template>
          </span>
        </p>
      </div>

      <div class="flex shrink-0 items-center gap-1">
        <UiButton
          v-if="voice.synthesisSupported"
          variant="ghost"
          size="sm"
          :icon="readAloud ? 'volume' : 'volume-off'"
          :aria-pressed="readAloud ? 'true' : 'false'"
          :aria-label="readAloud ? t('tutor.panel.read_aloud_on') : t('tutor.panel.read_aloud_off')"
          :title="
            readAloud ? t('tutor.panel.read_aloud_title_on') : t('tutor.panel.read_aloud_title_off')
          "
          data-read-aloud
          @click="toggleReadAloud"
        />
        <div v-if="hasVoiceControls" class="relative">
          <UiButton
            variant="ghost"
            size="sm"
            icon="sliders"
            :aria-label="t('voice.settings.open')"
            :aria-expanded="settingsOpen ? 'true' : 'false'"
            :title="t('voice.settings.open')"
            data-voice-settings
            @click="settingsOpen = !settingsOpen"
          />
          <VoiceSettings
            v-if="settingsOpen"
            class="absolute top-full right-0 z-20 mt-2"
            :voices="voice.availableVoices.value"
            :preferences="preferences"
            :recognition-supported="voice.recognitionSupported"
            :synthesis-supported="voice.synthesisSupported"
            @update="updatePreferences"
            @close="settingsOpen = false"
          />
        </div>
        <UiButton
          v-if="entries.length > 0"
          variant="ghost"
          size="sm"
          icon="refresh"
          :aria-label="t('tutor.panel.new_conversation_aria')"
          :title="t('tutor.panel.new_conversation')"
          @click="startNewThread"
        />
      </div>
    </header>

    <div ref="scroller" class="min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-5">
      <div v-if="entries.length === 0 && !isThinking" class="flex flex-col items-start gap-3 py-2">
        <p class="font-body text-[0.9375rem] leading-relaxed text-[var(--color-ink-soft)]">
          {{ t('tutor.panel.intro') }}
        </p>
        <div class="flex flex-wrap gap-2">
          <button
            v-for="starter in starters"
            :key="starter"
            type="button"
            class="rounded-full border border-dashed border-[var(--color-hairline-strong)] px-3 py-1.5 text-left text-[0.8125rem] text-[var(--color-ink-soft)] transition-colors duration-[var(--duration-quick)] hover:border-[var(--color-accent)] hover:text-[var(--color-ink)] disabled:opacity-55"
            :disabled="isThinking"
            @click="send(starter)"
          >
            {{ starter }}
          </button>
        </div>
      </div>

      <ul class="space-y-4" :aria-label="t('tutor.panel.conversation')">
        <template v-for="entry in entries" :key="entry.key">
          <li
            v-if="entry.role === 'divider'"
            class="flex items-center gap-3 text-[0.75rem] text-[var(--color-ink-muted)]"
            data-divider
          >
            <span class="h-px flex-1 bg-[var(--color-hairline)]" aria-hidden="true" />
            <span class="inline-flex items-center gap-1.5">
              <Icon name="crosshair" class="size-3.5" />
              {{ entry.label }}
            </span>
            <span class="h-px flex-1 bg-[var(--color-hairline)]" aria-hidden="true" />
          </li>
          <TutorMessage
            v-else
            :turn="entry"
            :animate="entry.key === latestLiveKey"
            :reduced-motion="reducedMotion"
            @follow-up="(question) => send(question)"
            @revealed="scrollToEnd"
          />
          <li
            v-if="entry.role === 'assistant' && actionsOf(entry).length > 0"
            class="pl-11"
            data-actions-row
          >
            <TutorActionChip
              :actions="actionsOf(entry)"
              :replayable="viewerActions"
              @replay="emit('actions', actionsOf(entry))"
            />
          </li>
          <li
            v-if="
              showMeOffer !== null &&
              entry.role === 'assistant' &&
              entry.key === latestLiveKey &&
              entry.key !== showMeOffer.after
            "
            class="pl-11"
            data-show-me-row
          >
            <ShowMeOfferChip
              :offer="showMeOffer.offer"
              @start="(offer: ShowMeOfferPayload) => emit('show-me', offer)"
            />
          </li>
        </template>

        <li v-if="isThinking" class="flex items-center gap-3" data-typing>
          <span
            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]"
            aria-hidden="true"
          >
            <Icon name="bot" class="size-4" />
          </span>
          <span
            class="inline-flex items-center gap-1 rounded-full border border-[var(--color-hairline)] bg-[var(--color-surface)] px-3.5 py-2.5"
            aria-hidden="true"
          >
            <span
              v-for="dot in 3"
              :key="dot"
              class="size-1.5 animate-bounce rounded-full bg-[var(--color-ink-muted)] motion-reduce:animate-none"
              :style="{ animationDelay: `${(dot - 1) * 140}ms` }"
            />
          </span>
          <span class="sr-only">{{ t('tutor.panel.thinking') }}</span>
        </li>
      </ul>

      <p
        v-if="error"
        class="mt-4 flex items-start gap-2 rounded-tile bg-[var(--color-danger-soft)] px-3 py-2.5 text-ui text-[var(--color-danger-ink)]"
        role="alert"
      >
        <Icon name="alert" class="mt-0.5 size-4 shrink-0" />
        {{ error }}
      </p>
    </div>

    <footer
      class="border-t border-[var(--color-hairline)] bg-[var(--color-surface)] px-4 py-3 sm:px-5"
    >
      <p
        v-if="notice"
        class="mb-2.5 flex items-start gap-2 rounded-tile bg-[var(--color-info-soft)] px-3 py-2 text-[0.8125rem] text-[var(--color-info-ink)]"
        role="status"
        data-notice
      >
        <Icon name="info" class="mt-0.5 size-3.5 shrink-0" />
        {{ notice }}
      </p>

      <p
        v-if="noVoice"
        class="mb-2.5 flex items-start gap-2 text-[0.75rem] text-[var(--color-ink-muted)]"
        role="status"
        data-no-voice
      >
        <Icon name="volume-off" class="mt-0.5 size-3.5 shrink-0" />
        {{ t('tutor.panel.no_voice') }}
      </p>

      <div v-if="quickActions" class="mb-2.5 flex flex-wrap gap-1.5" data-quick-actions>
        <UiButton
          variant="soft"
          size="sm"
          icon="sparkles"
          :disabled="!hasContext || isThinking"
          data-action="explain"
          @click="runExplain"
        >
          {{ t('tutor.panel.explain') }}
        </UiButton>
        <UiButton
          variant="soft"
          size="sm"
          icon="lightbulb"
          :disabled="!hasContext || isThinking"
          data-action="hint"
          @click="runHint"
        >
          {{ t('tutor.panel.hint') }}
        </UiButton>
        <UiButton
          v-if="showQuizMe"
          variant="soft"
          size="sm"
          icon="target"
          :loading="isStarting"
          :disabled="isThinking"
          data-action="quiz"
          @click="quizMe"
        >
          {{ t('tutor.panel.quiz_me') }}
        </UiButton>
      </div>

      <ListeningIndicator
        class="mb-2.5"
        :state="indicatorState"
        :level="voice.level.value"
        :reduced-motion="reducedMotion"
        :conversation="conversationOn"
      />

      <form class="flex items-center gap-2" @submit.prevent="submit">
        <label class="sr-only" :for="inputId">{{ t('tutor.panel.input_label') }}</label>
        <div class="relative min-w-0 flex-1">
          <input
            :id="inputId"
            ref="inputEl"
            :value="inputValue"
            type="text"
            maxlength="500"
            autocomplete="off"
            :readonly="voice.isListening.value"
            :placeholder="voice.isListening.value ? t('tutor.panel.listening') : placeholder"
            :class="[controlClasses(false), 'h-10 px-3.5']"
            @input="onInput"
          />
        </div>
        <VoiceButton
          v-if="voice.recognitionSupported"
          :mode="voice.mode.value"
          :active="voice.mode.value === 'continuous' ? conversationOn : voice.isListening.value"
          :disabled="isThinking && !conversationOn"
          @toggle="onVoiceToggle"
          @press="startHold"
          @release="endHold"
        />
        <UiButton
          type="submit"
          icon="send"
          :aria-label="t('tutor.panel.send')"
          :disabled="!canSend"
        />
      </form>

      <p
        v-if="voice.isListening.value || voice.listenError.value"
        class="mt-2 text-[0.75rem]"
        :class="
          voice.listenError.value
            ? 'text-[var(--color-danger-ink)]'
            : 'text-[var(--color-ink-muted)]'
        "
        aria-live="polite"
      >
        {{ voice.listenError.value ?? t('tutor.panel.listening_hint') }}
      </p>
    </footer>
  </section>
</template>
