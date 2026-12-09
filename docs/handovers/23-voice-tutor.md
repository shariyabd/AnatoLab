# Handover 23 — Conversational Voice Tutor

**PRD:** Final PRD 5.1 (Conversational Voice Anatomy Tutor), §15 (STT/TTS provider interfaces)
· **Stage:** S3 (re-planned 2026-12-09) · **Mode:** Solo; it may run at the same time as 25 and 47, which share no file with it · **Branch:** `feat/f23-voice-tutor`

**Depends on:** 21 (actions executed during voice turns), 22 (enriched context: lesson, view, level). Both are merged on `main` (`a122329`, `1010781`).
**Consumed by:** 30 (runs after 23; also edits `TutorPanel.vue`), 29 (teach-back voice input), 42 (`voice_answer` question type), 50 (voice UI patterns)

> Read first: `docs/handovers/final-prd-program.md` (§2 rule 3, §4.4, §6) · `CLAUDE.md` invariants 1–3 ·
> handover 19 decision D5 (browser speech, Bangla voice caveats) · handover 18 C3 · handover 22

## Objective

Make voice a first-class, **provider-agnostic** way to talk to the tutor: hold-to-talk,
toggle, and optional hands-free continuous conversation; a visible listening indicator with
a level meter; voice selection with male/female where the platform exposes it; saved
preferences. Browser Web Speech stays the default (free, no key); a server path exists
behind STT/TTS interfaces so a local/open-source or free-tier provider can be plugged in later.

## Already exists — do not rebuild

- `resources/js/composables/useVoice.ts`: `SpeechRecognition` (`continuous=false`,
  interim results, bn-BD→bn-IN retry), `speak`, `pickVoice()` scoring, `hasVoiceFor`;
  exports `recognitionSupported, synthesisSupported, isListening, interim, listenError,
  isSpeaking, startListening, stopListening, cancelListening, speak, stopSpeaking, hasVoiceFor`.
- `TutorPanel.vue`: click-toggle mic, auto-send transcripts ≥ 3 chars, read-aloud toggle, "no voice" note.
- `useNarration.ts` (organ narration) — **not touched**.
- Tutor pipeline incl. 21 actions and 22 context.
- `TutorPanel.vue` as it is after stages 1–2, all of which must keep working:
  - from 21: the `viewerActions` prop, the `actions` emit and `TutorActionChip` ("Show me again");
  - from 22: the `pendingQuestion`, `lessonSlug` and `viewContext` props and the exposed `askIntent()`;
  - `useTutor.ask()` / `explain()` take an optional `TutorAskContext` (intent, lesson slug, view).
  A voice turn sends the same context a typed question would.
- From 24: `useLearningMode()` (mode and narrator). Voice replies read aloud the same text the panel shows, so the mode and narrator apply unchanged.

## Out of scope

- Teach-back spoken answers → **29** (consumes `useVoice`). Voice question type → **42**.
- Peer voice chat (WebRTC) → **50**. Any paid STT/TTS adapter — not built here.

## Ownership (exclusive)

- **Approval-gated:** `app/Contracts/SpeechToTextInterface.php`, `app/Contracts/TextToSpeechInterface.php`,
  `app/Contracts/Transcript.php`, `app/Contracts/SpeechAudio.php`, `app/Contracts/VoiceSpec.php`
- `app/Infrastructure/Voice/NullSpeechToText.php`, `NullTextToSpeech.php`
- `app/Providers/VoiceServiceProvider.php`, `config/voice.php`
- `app/Services/Voice/**` (`VoiceService`, `VoicePreferenceService`)
- `app/Models/VoicePreference.php`, migration `*_create_voice_preferences_table.php`
- `app/Http/Controllers/Api/V1/VoiceController.php`, `app/Http/Requests/Voice/**`, `app/Http/Resources/Voice/**`
- `routes/features/voice.php`
- `resources/js/voice/**` — `types.ts`, `WebSpeechInput.ts`, `WebSpeechOutput.ts`, `ServerSpeechInput.ts`, `ServerSpeechOutput.ts`, `levelMeter.ts`, `voiceCatalog.ts`
- `resources/js/Components/Voice/**` — `VoiceButton.vue`, `ListeningIndicator.vue`, `VoiceSettings.vue`
- `lang/{en,bn}/ui/voice.json`
- Tests: `tests/Feature/Voice/**`, `resources/js/voice/*.test.ts`, `resources/js/Components/Voice/*.test.ts`, `tests/e2e/voice-tutor.spec.ts`

## Additive edits to foreign files (§6 permits 23 in S3)

- `resources/js/composables/useVoice.ts` — refactor onto `resources/js/voice/` providers; **keep every existing export and its behaviour**; add `mode`, `voices`, `selectedVoice`, `voiceGender`, `level`, `setVoice`, `setMode`.
- `resources/js/Components/Tutor/TutorPanel.vue` — replace inline mic with `VoiceButton` + `ListeningIndicator`; continuous loop wiring; settings popover.

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\VoiceServiceProvider::class` (after `RagServiceProvider`).
- `LearningEventType`: `voice_turn` (pre-allocated).
- `.env.example`: `VOICE_PROVIDER=browser`, `VOICE_MAX_UPLOAD_SECONDS=30`.
- No npm/composer dependencies (level meter uses WebAudio `AnalyserNode`).

## Contract published

### Backend (after approval)

```php
interface SpeechToTextInterface { public function transcribe(string $audioPath, string $locale): Transcript; }
interface TextToSpeechInterface { public function synthesize(string $text, string $locale, VoiceSpec $voice): SpeechAudio; }
final readonly class Transcript { public function __construct(public string $text, public ?float $confidence, public bool $offline) {} }
final readonly class SpeechAudio { public function __construct(public ?string $path, public string $mime, public bool $offline) {} }
final readonly class VoiceSpec { public function __construct(public ?string $voiceId, public ?string $gender, public float $rate = 1.0) {} }
```

`config/voice.php`: `provider` = `browser` (server endpoints return 409 `{data:{useBrowser:true}}`) | `null` (offline=true) | adapter key.

`voice_preferences`: `id`, `user_id` fk unique cascade, `voice_uri` string null, `gender` string(10) null (`female|male|any`),
`rate` decimal(3,2) default 1.00 (0.75–1.25), `mode` string(12) default `toggle` (`toggle|hold|continuous`), `auto_read` bool default false, timestamps.

| Method | Path | Name | Body → Response |
|---|---|---|---|
| POST | `/api/v1/voice/transcribe` | `api.v1.voice.transcribe` | multipart `audio` (webm/ogg/wav ≤ 30 s, ≤ 2 MB), `locale` → `{data:{text, confidence, source:"server"\|"offline"}}` |
| POST | `/api/v1/voice/speak` | `api.v1.voice.speak` | `{text ≤ 1200, locale, voice_id?, gender?, rate?}` → audio stream or 409 `useBrowser` |
| GET | `/api/v1/voice/preferences` | `api.v1.voice.preferences.show` | → `{data:{voiceUri, gender, rate, mode, autoRead}}` |
| PUT | `/api/v1/voice/preferences` | `api.v1.voice.preferences.update` | same keys → same |

Rate limiter `voice` (20/min/user). Uploaded audio is deleted after transcription; never stored.

### Frontend (`resources/js/voice/types.ts`)

```ts
export interface SpeechInputProvider { readonly supported: boolean; start(o: {lang: string; continuous: boolean}): void; stop(): void; cancel(): void;
  on(e: 'interim'|'final'|'error'|'end'|'level', fn: (p: any) => void): () => void }
export interface SpeechOutputProvider { readonly supported: boolean; voices(lang?: string): VoiceOption[]; speak(text: string, o: {lang: string; voice?: VoiceOption; rate?: number}): Promise<void>; stop(): void }
export interface VoiceOption { id: string; name: string; lang: string; gender: 'female'|'male'|'unknown'; local: boolean }
```

Gender is **only** what the platform declares or a curated name map in `voiceCatalog.ts`;
otherwise `unknown` and the male/female filter hides itself ("where supported").

---

## Phases

### Phase 0 — Approval gate (human)

**Goal:** sign-off for five new files in frozen `app/Contracts/**` (§2 rule 3).
**Tasks:** open a PR containing only the interface/DTO signatures above + rationale; request approval.
**Acceptance criteria:** written human approval recorded in the PR. **If not approved: stop Phases 2 and 3**; Phases 1, 4, 5 proceed (browser-only), and `ServerSpeech*` providers are not shipped.
**Commit:** `feat(voice): speech provider contracts (approval)`

### Phase 1 — Frontend provider layer

**Tasks:** `resources/js/voice/types.ts`, `WebSpeechInput` (continuous capable, bn-BD→bn-IN retry preserved), `WebSpeechOutput` (voice list, `voiceschanged` handling), `voiceCatalog.ts`, `levelMeter.ts` (getUserMedia + AnalyserNode, RMS 0..1, released on stop); refactor `useVoice.ts` onto providers with the new exports.
**Depends on:** 21, 22 merged.
**Acceptance criteria:** 1. Every existing `useVoice` test passes unchanged. 2. Level meter releases the mic track on stop/unmount. 3. Unsupported browser ⇒ all flags false, no errors.
**Tests:** Vitest with fake `SpeechRecognition`/`speechSynthesis`/`AudioContext`.
**Commit:** `refactor(voice): provider-agnostic speech input and output`

### Phase 2 — Server contracts, null adapters, preferences

**Tasks:** contracts (approved), null adapters, `config/voice.php`, `VoiceServiceProvider`, migration + model, `VoicePreferenceService`, preferences endpoints.
**Depends on:** Phase 0 approved.
**Acceptance criteria:** 1. Preferences round-trip and validate ranges. 2. Provider `browser` ⇒ transcribe/speak return 409 `useBrowser`. 3. `null` ⇒ `source:"offline"`, empty text.
**Tests:** Pest feature tests; provider binding test per config value.
**Commit:** `feat(voice): speech contracts, null adapters and preferences`

### Phase 3 — Server speech endpoints + client providers

**Tasks:** `VoiceService` (takes `User`, `UploadedFile` path, `string $locale`), transcribe/speak controllers with limits, audio deletion; `ServerSpeechInput` (MediaRecorder → upload) and `ServerSpeechOutput` (blob audio) selected when `config.voice.provider` is a server adapter (shared via Inertia prop `voiceProvider`).
**Depends on:** Phase 2.
**Acceptance criteria:** 1. Files > 30 s / > 2 MB / wrong mime ⇒ 422. 2. Temp file deleted in all paths (assert storage). 3. Rate limit returns 429.
**Tests:** Pest with fake STT/TTS bound in container; Vitest server providers with mocked fetch.
**Commit:** `feat(voice): server transcription and speech endpoints`

### Phase 4 — Voice UX: modes, indicator, voice picker

**Tasks:** `VoiceButton` (toggle click; hold via pointerdown/up and Space key; continuous on/off), `ListeningIndicator` (animated level bars, `aria-live` "listening"/"thinking"/"speaking"), `VoiceSettings` (voice list filtered by locale, gender filter where known, rate, mode, auto-read) saved via preferences API (localStorage fallback when Phase 2 absent); integrate into `TutorPanel`.
**Depends on:** Phase 1 (Phase 2 optional).
**Acceptance criteria:** 1. Hold-to-talk sends on release; < 3 chars discarded. 2. Bangla with no bn voice shows the D5 note and stays silent rather than reading with an English voice. 3. `prefers-reduced-motion` ⇒ static indicator.
**Tests:** Vitest components (pointer + keyboard hold), TutorPanel integration.
**Commit:** `feat(tutor): voice modes, listening indicator and voice selection`

### Phase 5 — Continuous conversation loop + context

**Tasks:** continuous mode state machine `idle → listening → sending → speaking → listening` (barge-in: user speech stops TTS); each turn sends 22's context (`intent: free`, `lessonSlug`, `view`) and runs 21 actions while speaking; auto-stop after 2 silent turns or 5 min; `voice_turn` learning event; conversation history continues in the same `conversationId`.
**Depends on:** Phase 4.
**Acceptance criteria:** 1. "What is this?" with LV selected answers about LV and highlights it. 2. Follow-up "Why is it important?" uses the same conversation. 3. Leaving the page stops mic and speech.
**Tests:** Vitest state machine (fake providers); Playwright `voice-tutor.spec.ts` with injected fake `SpeechRecognition` (offline provider).
**Commit:** `feat(tutor): hands-free continuous voice conversation`

## Handover acceptance criteria

1. Push-to-talk (hold), toggle and continuous modes work in Chromium with browser speech, en + bn.
2. Voice selection and male/female filter where the platform supports it; preferences persist.
3. Voice turns use current 3D, lesson and level context and run validated 3D actions.
4. No paid provider required; server path exists only if Phase 0 approved.

## Constraints

- `app/Contracts/**` frozen: nothing lands there without Phase 0 approval.
- Never record or upload audio in browser mode; server mode deletes audio after transcription.
- Services take `User` + `string $locale`; no `request()`/`auth()`.
- Mic permission is requested only on user gesture; continuous mode shows a persistent indicator.
