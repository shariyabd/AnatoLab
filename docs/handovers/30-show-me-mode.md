# Handover 30 — "Show Me" Mode (deterministic pathway demonstrations)

**PRD:** Final PRD 5.4 ("Show Me" mode), §16 (AI + 3D command architecture)
· **Stage:** S4 (re-planned 2026-12-09, program §7.1) · **Mode:** Solo. It starts only after 23 is merged, because both edit `TutorPanel.vue` · **Branch:** `feat/f30-show-me-mode`

**Depends on:** 20 (pathways, `AnatomyGraphService`), 21 (action vocabulary, `TutorActionValidator`, `ViewerCommandRunner`, `useViewerCommands`), 22 (`TutorPanel` context props, `GraphPathwayResolver`). All are merged on `main`. 24 (`LearningMode`, merged) is used by one builder method. 23 must be merged first only for the `TutorPanel.vue` edit order; 30 uses no 23 API.
**Does not depend on:** 28 (predict-reveal-explain). 28 is parked. The `predict` step kind stays in the contract, and this handover plays it without 28 (see "Predict seam").
**Consumed by:** 31 (player, overlay, composable, script builder, offer registry), 32 (player, overlay), 28 (fills the predict seam later)

> Read first: `docs/handovers/final-prd-program.md` (§2, §4.2, §4.9, §5, §6, §7.1) · `CLAUDE.md` invariants 1, 2, 3, 5, 6, 7, 8 ·
> `docs/handovers/21-ai-3d-command-bridge.md` · `docs/handovers/22-point-and-ask.md` · `docs/handovers/23-voice-tutor.md` (the state `TutorPanel.vue` is in when this handover starts)

## Objective

A student asks "Show me how oxygenated blood travels", or presses **Show me** on Explore. The
viewer then plays a guided demonstration: **explanation → highlight → camera movement → animation
→ next structure → explanation**. The student can play, pause, go forward or back, and exit.

The demonstration is **deterministic**. The server builds a `DemonstrationScript` from a published
`AnatomyPathway`, and never asks the LLM to write it. When `AI_PROVIDER` is set, the LLM may do one
thing only: choose which published pathway matches the student's words, from a closed list. With
`AI_PROVIDER=null`, deterministic phrase matching does that job. Every viewer action in a script is
validated by 21's `TutorActionValidator` on the server and re-validated by 21's
`ViewerCommandRunner` in the browser. The LLM never drives Three.js.

## Already exists — do not rebuild (verified on `main` at `ba22e3a`)

- **Graph (20):**
  - `App\Services\Anatomy\AnatomyGraphService`:
    - `pathway(string $slug, string $locale): ?PathwayData`
    - `publishedPathways(string $locale): Collection<PathwaySummary>`
    - `pathwaysFor(Organ, string $locale)`
    - `pathwaysThrough(AnatomicalStructure, string $locale)`
    - `findPublishedOrgan(string $slug)`
    - `findPublishedStructure(int $id)`
    - Results are cached per locale.
  - DTOs in `App\Services\Anatomy\Graph\`:
    - `PathwayData {slug, name, kind: PathwayKind, steps: list<PathwayStepData>}`. It carries **no `description` and no `aliases`**.
    - `PathwayStepData {position, structureId: ?string, organSlug, name, caption: ?string, edgeLabel: ?string}`.
    - `PathwaySummary {slug, name, kind, stepCount, organSlugs}`.
  - Models `App\Models\AnatomyPathway` and `App\Models\AnatomyPathwayStep`:
    - `AnatomyPathway` has scope `published()`.
    - `aliases` is an array cast shaped `{en: string[], bn: string[]}`.
    - `name` and `description` are translatable through `HasTranslations`.
  - Six pathways, seeded from `database/seeders/data/pathways/*.php`:
    - airway, digestive-route, oxygen-pathway, pulmonary-circulation, systemic-circulation, urinary-route.
    - Every one has `organ => null` and spans **several organs**. For example, systemic-circulation goes heart → vascular-system → heart.
  - API `GET /api/v1/pathways?organ=` (`api.v1.pathways.index`) and `GET /api/v1/pathways/{slug}` (`api.v1.pathways.show`).
- **Heart content (drift from the program doc):** the heart has **one** valve structure, `mitral-valve`
  (published, and on systemic-circulation). The tricuspid, pulmonary and aortic valves exist only as
  `edge_label` text.
- **Command bridge (21):**
  - `App\Enums\TutorActionType` has 13 cases: focus, highlight, isolate, clear, camera, rotate, layer, visibility, animate, trace, compare, relate, simulate.
  - **There is no `orbit` action.** Camera movement is `camera {preset}` or `rotate {yaw, pitch}`, which the runner sends to `viewer.orbitTo`. A `focus` also flies the camera.
  - `App\Services\AI\Actions\TutorActionValidator::validate(array $raw, ?Organ $organ): list<TutorAction>`:
    - `MAX_ACTIONS` is 8, `MAX_HIGHLIGHT` is 6, and trace takes `MIN_TRACE` 2 to `MAX_TRACE` 12 ids.
    - The only permitted animation is `ANIMATIONS = ['tour']`.
    - Structure ids must belong to `$organ`.
  - `TutorAction {type, params}` and `toArray()`, which returns the flat wire shape `{type, ...params}`.
  - `PathwayResolver` is bound to `GraphPathwayResolver` by 22.
  - `OfflineActionPlanner` already adds a `trace` to tutor replies for "flow" questions. Leave it alone.
- **Viewer (21, frozen):** `resources/js/anatomy/types.ts`.
  - It defines `ViewerAction` (flat union), `RunReport {executed, skipped, cancelled}`, `CameraState` and `OrbitTarget`.
  - `ViewerCommandPrimitives` includes `getCameraState` and `setCameraState`.
  - `AnatomyViewer` honours `reducedMotion` (no fly-to easing, no trace pulse animation) and renders on demand.
- **Runner (21):**
  - `resources/js/anatomy/commands/ViewerCommandRunner.ts` and `commands/index.ts`. Both are owned by 21.
  - `resources/js/composables/useViewerCommands.ts` returns `{ run(actions), replay, cancel, isRunning, lastReport }`. A new `run` cancels the one in flight.
- **Explore (`Pages/Explore.vue`, 922 lines):**
  - It has an inline `commandViewer: CommandViewer` adapter over `ViewerStage` (`stage.value?.…`).
  - `const tutorCommands = useViewerCommands(...)`, with hooks `onRelate`, `onCompare` (seam) and `onSimulate`.
  - `runTutorActions`.
  - `<ViewerStage ref="stage" … :reduced-motion="prefersReducedMotion">` with a `#overlay` slot (where `ToolRail` lives).
  - `TutorPanel` is mounted in the `tutor` tab.
  - The organ switches by partial reload; the `organ` prop changes in place.
- **`TutorPanel.vue`** as 23 leaves it:
  - props `organSlug`, `organName`, `structureId`, `structureName`, `viewerActions`, `pendingQuestion`, `lessonSlug`, `viewContext`;
  - emits `conversation` and `actions`;
  - `send(question, intent)` is the single path for every student-authored question (typed, voice or chip);
  - `defineExpose({ ask: send, askIntent, … })`;
  - 21's `TutorActionChip` labelled "Show me again" replays a reply's actions. **Do not reuse that label.**
- **Narration:** `resources/js/composables/useNarration.ts`:
  - `useNarration()` returns `speak(text, locale): NarrationMode`, `stop`, `pause`, `resume`, a reactive `status` (`idle|speaking|paused`) and `mode` (`voice|captions`).
  - Pure exports `splitSentences(text)` and `captionDuration(sentence, locale)`.
  - It speaks through the browser's Web Speech API (no server TTS), and its captions still advance when there is no voice.
- `usePrefersReducedMotion()`.
- `useLearningMode()`, and `App\Services\Learning\LearningModeResolver::for(User): LearningMode` (explorer|student|advanced).
- **AI provider:**
  - `App\Contracts\AIProviderInterface::chat(array $messages, array $options = []): AIResponse`. `AIResponse` has `offline: bool`, which is true from `NullProvider`.
  - `QuizmasterAgent` shows the pattern: try the model, validate, fall back to deterministic.
  - Options keys are `max_tokens` and `temperature`.
- **Events:**
  - `LearningEventType::DemonstrationCompleted` (`demonstration_completed`) is pre-allocated.
  - It is **not client-reportable** (`isClientReportable()` is false), so it must be recorded server-side through `App\Services\Progress\AnalyticsService::record(User, list<LearningEventData>)`.
  - `LearningEventData(type, occurredAt, contextType ≤ 32 chars, contextId, payload)`.
- **i18n:**
  - `lang/{en,bn}/ui/<namespace>.json` is read client-side by `useI18n().t('ns.key')`, and server-side by `app(TranslationCatalog::class)->get('ns.key', Locale)`. `TutorIntent::catalogString` shows the server-side pattern.
  - Parity is enforced by `tests/Feature/I18n/TranslationCatalogTest.php`.
- **Routes:**
  - `routes/features/*.php` are auto-loaded (`routes/features/README.md`). Each file applies its own middleware and name prefix.
  - Controllers read `App::getLocale()` and pass it in.
- **Browser tests:** Playwright specs live in **`tests/Browser/*.spec.ts`**, not `tests/e2e/`. Example: `tests/Browser/point-and-ask.spec.ts`.

## Out of scope

- Guided tours, tour content, tour pages → **31**.
- Story mode → **32**.
- Prediction checkpoints, `prediction_prompts` and grading → **28**.
- Compare → **35**.
- Socratic tutoring → **27**.
- Any new viewer primitive or `types.ts` change (21 only).
- Any new TTS or STT. Narration uses `useNarration` only.
- **Organ switching inside a demonstration.** Steps on organs other than the one on stage become explain-only steps, with no actions.
- Authoring or editing pathways (20 and admin). The only pathway data change is the alias addition listed below.
- XP or gamification for demonstrations → **43**.

## Ownership (exclusive)

- `app/Enums/DemonstrationStepKind.php`
- `app/Services/Demo/**`:
  - `DemonstrationScript.php`, `DemonstrationStep.php`, `DemonstrationScriptBuilder.php`
  - `ShowMeService.php`, `ShowMeQuery.php`, `ShowMeOption.php`
  - `ShowMeRequestDetector.php`, `PathwayMatcher.php`, `AiPathwayPicker.php`
  - `Offers/ShowMeOffer.php`, `Offers/ShowMeOfferSource.php`, `Offers/ShowMeOfferRegistry.php`, `Offers/PathwayOfferSource.php`
- `app/Providers/DemoServiceProvider.php`
- `app/Http/Controllers/Api/V1/ShowMeController.php`
- `app/Http/Requests/Demo/**`: `ShowMeRequest.php`, `MatchShowMeRequest.php`, `ShowMeOptionsRequest.php`, `CompleteShowMeRequest.php`
- `app/Http/Resources/Demo/**`: `DemonstrationScriptResource.php`, `ShowMeOfferResource.php`, `ShowMeOptionResource.php`
- `routes/features/show-me.php`
- `resources/js/anatomy/commands/DemonstrationPlayer.ts`
- `resources/js/anatomy/commands/demonstration.ts`: script types and port interfaces. It is framework-free.
- `resources/js/composables/useDemonstration.ts`, `resources/js/composables/useShowMe.ts`
- `resources/js/Components/Demo/**`:
  - `DemonstrationOverlay.vue`, `ShowMeMenu.vue`, `ShowMeOfferChip.vue`
  - `stageCommandViewer.ts`: a pure helper that builds a `CommandViewer` from a `ViewerStage` getter, for 31 and 32.
- `lang/{en,bn}/ui/show-me.json`
- Tests:
  - `tests/Feature/Demo/**`, `tests/Unit/Demo/**`
  - `resources/js/anatomy/commands/DemonstrationPlayer.test.ts`
  - `resources/js/composables/useDemonstration.test.ts`, `resources/js/composables/useShowMe.test.ts`
  - `resources/js/Components/Demo/*.test.ts`
  - `tests/Browser/show-me.spec.ts`

31 and 32 **reuse** every file above and **never edit** them. A bug found later in these files is
fixed in a follow-up to 30, never inside 31 or 32.

## Additive edits to foreign files (§6 and §7.1 permit 30 in S4)

- **`resources/js/Components/Tutor/TutorPanel.vue`**:
  - Add a prop `showMeOffers?: boolean` (default `false`) and an emit `(event: 'show-me', offer: ShowMeOfferPayload)`.
  - In `send()`, only when `intent === null` (free text, typed or voice) and `showMeOffers` is true, call `useShowMe().match(...)` **without awaiting it before the tutor request**. It must not block or delay the reply.
  - Keep the result in one panel-level ref, `showMeOffer`, and render a `ShowMeOfferChip` under the latest live reply.
  - A new `send()` clears the ref. A failed match shows nothing.
  - Change nothing else: keep every 21, 22 and 23 prop, emit and behaviour.
- **`resources/js/Pages/Explore.vue`**:
  - Create `useDemonstration` with `executor: tutorCommands`. The executor is the existing `useViewerCommands` instance, so the tutor and a demonstration share one channel and can never fight over the camera.
  - Mount `DemonstrationOverlay` and `ShowMeMenu` in `ViewerStage`'s `#overlay` slot.
  - Pass `:show-me-offers="canInteract"` and `@show-me="startFromOffer"` to `TutorPanel`.
  - Call `demo.exit()` on organ switch, in the existing `watch(() => props.organ?.slug, …)`.
  - Call `demo.pause()` when the student selects a structure while a demonstration is playing.
  - Record completion through `useShowMe().complete(...)` from the composable's `onEnded`.
- **`database/seeders/data/pathways/systemic-circulation.php`** (data owned by 20): append to `aliases`:
  - `en`: `'oxygenated blood'`, `'oxygen-rich blood'`
  - `bn`: `'অক্সিজেনসমৃদ্ধ রক্ত'`

  This is append-only; change nothing else. It is what makes the PRD's own example resolve deterministically (Phase 3, criterion 1).
- **No** edits to `AiServiceProvider.php`, `PromptBuilder.php`, `AITutorService.php`, `OfflineTutorComposer.php`, `types.ts`, `AnatomyViewer.ts`, `ViewerCommandRunner.ts`, `commands/index.ts` or `useViewerCommands.ts`.
  - 30 adds no tutor prompt fragment.
  - The pathway picker's prompt belongs to `AiPathwayPicker` (a separate model call, like `QuizmasterAgent`), not to the tutor's prompt.

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\DemoServiceProvider::class`, appended after the last existing line (after 23's `VoiceServiceProvider`).
- `LearningEventType`: `demonstration_completed` is already pre-allocated. Nothing to add.
- No `DatabaseSeeder`, `config/navigation.php`, `package.json`, `composer.json` or `.env` lines.

## Contract published

### PHP

```php
enum DemonstrationStepKind: string { case Explain = 'explain'; case Action = 'action'; case Predict = 'predict'; case Pause = 'pause'; }

// App\Services\Demo
final readonly class DemonstrationStep {
    /** @param list<TutorAction> $actions */
    public function __construct(public DemonstrationStepKind $kind, public ?string $text = null, public array $actions = [],
        public ?string $predictionSlug = null, public ?string $organSlug = null) {}
}
final readonly class DemonstrationScript {
    /** @param list<DemonstrationStep> $steps */
    public function __construct(public string $title, public ?string $pathwaySlug, public array $steps) {}
}
final readonly class ShowMeQuery { public function __construct(public User $user, public string $text, public string $locale,
    public ?Organ $organ = null, public ?AnatomicalStructure $structure = null) {} }
final readonly class ShowMeOption { public function __construct(public string $pathwaySlug, public string $title, public int $onStageSteps) {} }

// App\Services\Demo\Offers
final readonly class ShowMeOffer {   // kind 'demonstration' needs pathwaySlug; kind 'link' needs href
    public function __construct(public string $kind, public string $title, public ?string $pathwaySlug, public ?string $href,
        public string $matchedBy /* alias|keyword|ai|tour */) {}
}
interface ShowMeOfferSource { public function priority(): int; public function offer(ShowMeQuery $query): ?ShowMeOffer; }
// ShowMeOfferRegistry::TAG = 'demo.offer-sources'. Sources run in ascending priority(); first non-null wins.
// PathwayOfferSource::priority() = 100. 31 registers its tour source below 100.
```

**`DemonstrationScriptBuilder`** (pure and deterministic; it reads data through `AnatomyGraphService` and Eloquent, and nothing else):

- `fromPathway(string $pathwaySlug, Organ $stage, string $locale): ?DemonstrationScript`
- `fromStructures(string $title, ?string $intro, list<AnatomicalStructure> $structures, Organ $stage, string $locale, LearningMode $mode = LearningMode::Student): ?DemonstrationScript`.
  This method is published for 31 and 32. It is not used by Explore.

**`ShowMeService`** (takes `User` and the locale as arguments; it never reads `request()`, `auth()` or `session()`):

- `match(ShowMeQuery): ?ShowMeOffer`
- `script(User, Organ $stage, string $locale, ?string $pathwaySlug, ?string $text, ?AnatomicalStructure $structure): ?DemonstrationScript`
- `options(Organ $stage, ?AnatomicalStructure $structure, string $locale): list<ShowMeOption>`
- `recordCompletion(User, string $pathwaySlug, int $stepsSeen): bool`

### Script-building rules (`fromPathway`)

Let `on-stage` mean: a step with a non-null `structureId` whose `organSlug` equals `$stage->slug`.

1. `$data = AnatomyGraphService::pathway($slug, $locale)`. If it is null, return null. If there are fewer than 2 distinct on-stage
   structure ids, return null: the pathway is not demonstrable on this organ.
2. **Intro step:** `action` with:
   - `text` = the pathway's translated `description` (read from `AnatomyPathway::published()`), or `$data->name` when that is empty;
   - `actions` = `[clear, camera{preset:'anterior'}]`.
3. **For each pathway step, in order:**
   - **On-stage step:** `action` with:
     - `text` = `caption ?? name`;
     - `organSlug` = the stage slug;
     - `actions` = `[clear, highlight{[id], 'primary'}, focus{id}]`. This is the explanation, then the highlight, then the camera move.
   - **Any other step** (another organ, or a whole-organ step): `explain` with:
     - `text` = `"{name}: {caption}"`, or just `name` when there is no caption;
     - `organSlug` = that step's organ;
     - no actions.
   - **Then, if the step has an `edgeLabel`:**
     - When **both** this step and the next step are on-stage structures: an `action` step with `text` = the edgeLabel and `actions` = `[clear, trace{[thisId, nextId]}]`. This is the animation that leads to the next structure.
     - Otherwise: an `explain` step with `text` = the edgeLabel.
4. **Summary step:** `action` with:
   - `text` = `show-me.script.summary` from the catalog in `$locale`;
   - `actions` = `[clear, trace{every on-stage id in order}]`, with consecutive repeats collapsed and the list capped at 12.
5. **Validation and limits:**
   - Every step's raw actions go through `TutorActionValidator::validate($raw, $stage)`. A step whose validated list is empty becomes `explain`, keeping its text.
   - Text is trimmed to at most 600 characters. There are at most 40 steps; drop from the middle, and always keep the intro and summary steps.
   - The builder never emits `predict` or `pause`, and never emits `animate`, `simulate`, `relate` or `compare`.
6. Every `action` step starts with `clear`. That makes each step self-contained, so **previous** and **next** need no history.

### Script-building rules (`fromStructures`)

These are the same rules without edges or a summary trace:

- An optional intro `explain` step (`$intro`).
- One `action` step per structure:
  - `text`: `explorer_description ?? description` when the mode is explorer, otherwise `description`, in `$locale`;
  - `actions`: `[clear, highlight, focus]`.
- A closing `action` step with `highlight{all ids (≤ 6), 'primary'}` and no text.
- Structures not on `$stage` are dropped. If none remain, return null.

### Matching (`PathwayOfferSource`, for the tutor's free text)

1. **`ShowMeRequestDetector::isShowMe(string $text): bool`** is deterministic. It checks the EN and BN patterns whatever the page locale:
   - en: `show me`, `demonstrate`, `walk me through`, `take me through`, `how does … (travel|flow|move|go)`, `path (of|taken by)`, `trace`;
   - bn: `দেখাও`, `দেখান`, `দেখিয়ে দাও`, `দেখাতে পারো`, `কীভাবে … (যায়|প্রবাহিত)`.

   If the text is not a show-me request, the source returns null.
2. **`PathwayMatcher::match(string $text, string $locale, Organ $stage): ?PathwayMatch`** is deterministic:
   - **Normalise:** lower-case with `mb_strtolower`, strip punctuation (keep Bangla letters), and collapse whitespace.
   - **Phrase pass:** for every published pathway, each of `aliases[$locale]`, `aliases['en']`, and the name in `$locale` and in `en`, is tested as a substring of the normalised text. The longest alias that matches wins.
   - **Keyword pass** (only when the phrase pass finds nothing): count the query tokens, after a stop-word list (in the class), that equal an alias or name token, or share a prefix of 5 or more characters with one. At least 2 matching tokens are required.
   - **Filter and tie-break:** candidates with fewer than 2 on-stage structure steps are dropped. Ties go to more on-stage steps, then to the slug in ascending order.
3. **`AiPathwayPicker::pick(string $text, string $locale, list<PathwaySummary> $candidates): ?string`** runs only when steps 1 and 2 found no pathway:
   - It sends one `chat` call with `temperature` 0 and `max_tokens` 20. The system prompt lists the candidate slugs and names, and asks for exactly one slug or `none`.
   - The reply is accepted only if it is **exactly** one of the candidate slugs. Anything else, `AIResponse::offline`, or any exception, returns null.
   - Candidates are the demonstrable pathways for the stage organ only.
   - It never sees or produces actions.
4. The result is `ShowMeOffer{kind:'demonstration', title: pathway name, pathwaySlug, href:null, matchedBy: alias|keyword|ai}`.

### HTTP (`routes/features/show-me.php`; middleware `auth`, plus `throttle:show-me` = 30/min/user, defined in `DemoServiceProvider`)

| Method | Path | Name | Body / query → Response |
|---|---|---|---|
| POST | `/api/v1/show-me` | `api.v1.show-me` | `{organ_slug (published), pathway_slug?, query? ≤ 500, structure_id? (published, in organ)}`. One of `pathway_slug`, `query` or `structure_id` is required. Returns `{data: DemonstrationScript}`, or 404 when nothing is demonstrable |
| POST | `/api/v1/show-me/match` | `api.v1.show-me.match` | `{query ≤ 500, organ_slug, structure_id?}`. Returns `{data:{offer: ShowMeOffer \| null}}` |
| GET | `/api/v1/show-me/options` | `api.v1.show-me.options` | `?organ=&structure=`. Returns `{data:[{pathwaySlug, title, onStageSteps}]}`: `pathwaysThrough(structure)` when a structure is given, otherwise `pathwaysFor(organ)`, keeping only pathways with ≥ 2 on-stage steps |
| POST | `/api/v1/show-me/complete` | `api.v1.show-me.complete` | `{pathway_slug (published), steps_seen 1..40}`. Returns 204. Records `demonstration_completed` with `contextType 'pathway'`, `contextId` the pathway id, and `payload {steps_seen}` |

How `POST /api/v1/show-me` resolves the pathway: `pathway_slug` if given, else `match(query)`, else the first `options(organ, structure)` entry.

The wire shape keeps the program §4.9 contract exactly. Keys whose value is null are **omitted**:

```json
{"data":{"title":"Systemic circulation","pathwaySlug":"systemic-circulation","steps":[
  {"kind":"action","text":"…","organSlug":"heart","actions":[{"type":"clear"},{"type":"camera","preset":"anterior"}]},
  {"kind":"explain","text":"Vascular system: …","organSlug":"vascular-system"}]}}
```

### Frontend (`resources/js/anatomy/commands/demonstration.ts`: framework-free and type-only, apart from constants)

```ts
export type DemonstrationStepKind = 'explain' | 'action' | 'predict' | 'pause'
export interface DemonstrationStep { readonly kind: DemonstrationStepKind; readonly text?: string; readonly actions?: readonly ViewerAction[];
  readonly predictionSlug?: string; readonly organSlug?: string }
export interface DemonstrationScript { readonly title: string; readonly pathwaySlug?: string; readonly steps: readonly DemonstrationStep[] }
/** useViewerCommands' return value satisfies this. */
export interface DemonstrationExecutor { run(actions: readonly unknown[]): Promise<RunReport>; cancel(): void }
/** Resolves when the text has been spoken, or its caption time has elapsed; rejects never. */
export interface DemonstrationNarrator { say(text: string, signal: AbortSignal): Promise<void>; pause(): void; resume(): void; stop(): void }
export interface DemonstrationCamera { get(): CameraState | null; set(state: CameraState): Promise<void> }
export type DemonstrationState = 'idle' | 'playing' | 'paused' | 'waiting' | 'ended'
export interface DemonstrationEventMap {
  step: { index: number; step: DemonstrationStep }
  state: { state: DemonstrationState }
  waiting: { index: number; kind: 'pause' | 'predict'; predictionSlug?: string }
  skipped: { index: number; report: RunReport }
  ended: { stepsSeen: number }
}
```

**`DemonstrationPlayer`** has this API:

- `new DemonstrationPlayer(script, { executor, narrator, camera? })`
- Methods: `play()`, `pause()`, `resume()`, `next()`, `previous()`, `goTo(index)`, `continue()`, `exit()`, `dispose()`.
- `on(event, fn): Unsubscribe`.
- Read-only properties: `state`, `index`, `total`.

**Player rules:**

- **Running a step:**
  - An `action` step runs `executor.run(actions)` and `narrator.say(text)` **concurrently**. The step is done when both have settled.
  - An `explain` step runs only the narration.
  - A step with a `RunReport` that has skips emits `skipped`, and the player carries on.
- **Advancing:** in `playing`, the player moves to the next step automatically. After the last step it emits `ended` and sets the state to `ended`.
- **`pause` and `predict` steps:** the player says the text, then enters `waiting` and emits `waiting`. Only `continue()` advances.
- **`pause()` and `resume()`:**
  - `pause()` calls `narrator.pause()`. An action already in flight finishes, but the player does not advance.
  - `resume()` calls `narrator.resume()`. If the step had already finished, the player advances.
- **`next()`, `previous()` and `goTo(i)`:**
  - They call `executor.cancel()` and `narrator.stop()`.
  - If the target is not an `action` step, the player first re-runs, **silently** (no narration), the actions of the nearest `action` step before it, so the view matches.
  - Then it runs the target step.
  - `previous()` at index 0 restarts step 0.
- **`exit()`:**
  - It cancels, stops the narration, and runs `[{type:'clear'}]`.
  - If a camera port was given, it restores the `CameraState` captured at the first `play()`.
  - The state becomes `idle`.
- **Timing:** there is **no** `requestAnimationFrame`, `setInterval` or per-frame work. The player awaits promises only, and timing lives in the narrator port, so render-on-demand is preserved.
- **Framework-free:** the player imports only `../types` and `./demonstration`. It never fetches and never touches `window.speechSynthesis`.

**`useDemonstration(options)`** takes `{ executor: DemonstrationExecutor; camera?: () => DemonstrationCamera | null; locale: () => 'en' | 'bn'; onEnded?: (e) => void }` and returns:

- reactive values: `script`, `state`, `index`, `total`, `step`, `narration` (`'on' | 'off' | 'unavailable'`), `active`;
- methods: `load(script)`, `start()`, `play`, `pause`, `resume`, `next`, `previous`, `goTo`, `continue`, `exit`, `toggleNarration`.

Its narrator:

- When narration is **on**, it uses `useNarration().speak(text, locale)` and resolves when `status` returns to `idle`.
- When narration is **off**, it resolves after the sum of `captionDuration(sentence, locale)` over `splitSentences(text)`.
- Either way, the caption shows `step.text` in full.
- The narration preference is kept in localStorage as `anatolab.demo.narration`, default `off`.

Only step and state changes are reactive (`shallowRef`). Everything stops on scope dispose.

**`useShowMe()`** returns `{ match(query, organSlug, structureId?), script(req), options(organSlug, structureId?), complete(pathwaySlug, stepsSeen) }`. It uses `fetch` with the CSRF header, following `useExamApi.ts`'s pattern.

**`DemonstrationOverlay.vue`**:

- **Props:** `{ title: string; step: DemonstrationStep | null; index: number; total: number; state: DemonstrationState; narration: 'on'|'off'|'unavailable' }`.
- **Emits:** `play`, `pause`, `next`, `previous`, `exit`, `continue`, `toggle-narration`.
- **Slots:**
  - `predict` (slot props `{ step, continue }`). Its default renders `step.text` as a reflective question with a **Continue** button.
  - `controls-extra`: an extra control row. 31 uses it for "Ask the tutor".
- **Accessibility:**
  - The overlay is a `role="region"` with the label `show-me.overlay.label`.
  - The caption is `aria-live="polite"` and always visible.
  - It shows "Step {n} of {total}" (Bangla digits under bn).
  - Buttons have touch targets of at least 44 px.
- **Keyboard:** Space toggles play and pause, ←/→ go back and forward, and Esc exits. Shortcuts are active only while focus is inside the overlay, never when focus is in an input, textarea or contenteditable element.
- **Focus:** it moves to Play/Pause on mount and returns to the opener on exit.
- **Reduced motion:** with `prefers-reduced-motion`, there are no overlay transitions.

**`ShowMeMenu.vue`**:

- **Props:** `{ organSlug, structureId: string | null, disabled }`.
- **Emits:** `choose(pathwaySlug)`.
- It is a "Show me" button that opens a list from `options()`, and is hidden when the list is empty.

**`ShowMeOfferChip.vue`**:

- **Props:** `{ offer }`.
- **Emits:** `start(offer)` for kind `demonstration`. For kind `link`, it renders an Inertia `Link` to `href` that the student must click.
- The label is `show-me.offer.watch` ("Watch: {title}") or `show-me.offer.open` ("Open: {title}").
- It never auto-starts and never auto-navigates.

**`stageCommandViewer(getStage)`** returns a `CommandViewer` with the same mapping as Explore's inline adapter, plus `getCameraState` and `setCameraState`.

### Predict seam (28 parked)

- Without 28, a `predict` step behaves exactly like `pause`: the overlay's default `predict` slot shows `step.text` as a reflective question with Continue, and `predictionSlug` is **ignored**.
- 28 fills the seam **without editing 30's files**:
  - a host (Explore, the tour page, the story page) passes `PredictionCheckpoint` into the overlay's `predict` slot and calls `continue` after the reveal;
  - 28 decides which producer inserts `predict` steps.
- 30's tests cover a fixture script with a `predict` step.

---

## Phases

### Phase 1 — Contract: enum, DTOs, TS types, catalog

**Goal:** every name in "Contract published" exists, with no behaviour yet.
**Tasks:**
- Add `DemonstrationStepKind`.
- Add the PHP DTOs `DemonstrationStep`, `DemonstrationScript`, `ShowMeQuery`, `ShowMeOption` and `Offers/ShowMeOffer`, and the `ShowMeOfferSource` interface.
- Add `DemonstrationScriptResource` (omit null keys; actions through `TutorAction::toArray()`).
- Add `resources/js/anatomy/commands/demonstration.ts`.
- Add `lang/{en,bn}/ui/show-me.json` with every key the later phases use:
  - `overlay.*`: label, play, pause, next, previous, exit, continue, step_of, narration_on, narration_off, narration_unavailable;
  - `menu.*`: button, empty;
  - `offer.*`: watch, open;
  - `script.summary`;
  - `errors.*`: not_demonstrable, failed.
- Add `DemoServiceProvider` (empty `register`, plus the `show-me` rate limiter in `boot`).
**Depends on:** 20, 21, 22 and 23 merged.
**Acceptance criteria:**
1. All files have `declare(strict_types=1);` and PHPStan passes.
2. `DemonstrationScriptResource` serialises a fixture script to the exact JSON in the contract, with null keys omitted.
3. EN and BN `show-me.json` have identical key sets and placeholders.
**Tests:** Pest unit test of the resource shape; the existing i18n parity tests.
**Commit:** `feat(show-me): demonstration script contract`

### Phase 2 — Deterministic script builder

**Goal:** turn a pathway, or a list of structures, into a validated script.
**Tasks:**
- Write `DemonstrationScriptBuilder::fromPathway` and `fromStructures`, following the rules above exactly.
- Inject `AnatomyGraphService`, `TutorActionValidator` and `TranslationCatalog`.
**Depends on:** Phase 1.
**Acceptance criteria:**
1. `fromPathway('systemic-circulation', heart, 'en')`:
   - the `action` steps that focus a structure focus left-atrium, mitral-valve, left-ventricle, aorta and right-atrium, in that order;
   - the last step is a `trace` over exactly those 5 ids in that order;
   - the first step's actions are `[clear, camera anterior]`.
2. The edge "through the aortic valve" (LV → aorta) produces an `action` step with `trace [lv, aorta]`. An edge leading to an off-stage step produces an `explain` step.
3. Steps on `vascular-system` (if visible) are `explain` steps with `organSlug: "vascular-system"` and no actions.
4. With `'bn'`, every text is the Bangla caption, edge label or catalog string, and no English text leaks.
5. `fromPathway('airway', heart, 'en')` is null, because the heart has 0 airway steps.
6. Two calls give identical results (`==` on serialised output).
7. Every action in every script passes `TutorActionValidator::validate(..., heart)` unchanged.
8. `fromStructures` with explorer mode uses `explorer_description` where present, and drops structures from another organ.
**Tests:** Pest feature tests against the seeded heart and pathways (`RefreshDatabase` + the anatomy and pathway seeders), in en and bn.
**Commit:** `feat(show-me): deterministic demonstration scripts from pathways`

### Phase 3 — Matching, offers and the Show-me API

**Goal:** resolve a request to a script, and offer one from free text.
**Tasks:**
- Write `ShowMeRequestDetector`, `PathwayMatcher` and `AiPathwayPicker` (it depends on `AIProviderInterface`, never on a concrete).
- Write `Offers/ShowMeOfferRegistry`: it collects `demo.offer-sources` and sorts them by `priority()`.
- Write `PathwayOfferSource` and tag it in `DemoServiceProvider`.
- Write `ShowMeService`.
- Write the four FormRequests (`structure_id` must belong to `organ_slug`), `ShowMeController` (thin: FormRequest → service → Resource, with `App::getLocale()` passed in), and `routes/features/show-me.php`.
- Make the alias edit to `systemic-circulation.php`.
- `recordCompletion` writes `demonstration_completed` through `AnalyticsService`.
**Depends on:** Phase 2.
**Acceptance criteria:**
1. With `AI_PROVIDER=null`, `match("Show me how oxygenated blood travels", heart)` returns `systemic-circulation` with `matchedBy: alias`. The Bangla text "দেখাও অক্সিজেনসমৃদ্ধ রক্ত কীভাবে যায়" returns the same.
2. "What is the aorta?" (not a show-me request) returns `offer: null`, and no model call is made (assert with a fake provider).
3. With a fake online provider that answers `pulmonary-circulation` for an unmatched show-me text, the offer is `matchedBy: ai`. An answer of `drop table` or `airway` (not demonstrable on the heart) returns null.
4. `POST api.v1.show-me {organ_slug: heart, pathway_slug: systemic-circulation}` returns 200 with the Phase 2 script. `pathway_slug: airway` returns 404. A `structure_id` from the lungs returns 422. Unauthenticated returns 401.
5. `GET api.v1.show-me.options?organ=heart` lists pulmonary-circulation, systemic-circulation and oxygen-pathway (≥ 2 on-stage steps), and never airway.
6. `POST api.v1.show-me.complete` returns 204 and dispatches one `demonstration_completed` row for the user. An unknown slug returns 422.
7. The 31st request in a minute returns 429.
8. No service reads `request()`, `auth()` or `session()` (`/boundary-audit`).
**Tests:** Pest feature tests (`Queue::fake()` for the event job, a fake `AIProviderInterface` bound in the container), and unit tests for the detector and matcher in en and bn.
**Commit:** `feat(show-me): pathway matching and the show-me API`

### Phase 4 — Framework-free `DemonstrationPlayer`

**Goal:** the state machine that plays a script through injected ports.
**Tasks:** write `DemonstrationPlayer.ts` following the player rules.
**Depends on:** Phase 1 (types only). It can run in parallel with Phases 2 and 3.
**Acceptance criteria:**
1. On a fixture with explain, action, pause, predict and action steps, `play()`:
   - runs the steps in order;
   - enters `waiting` at the pause and at the predict step;
   - advances only after `continue()`;
   - ends with `ended {stepsSeen: 5}`.
2. `pause()` during an action step's narration stops advancement, and `resume()` continues.
3. `previous()` from an explain step that follows an action step silently re-runs that action step's actions before the explain narration.
4. `exit()` calls `executor.cancel()` and `narrator.stop()`, runs `[{type:'clear'}]`, and restores the captured camera state.
5. `requestAnimationFrame` and `setInterval` are never called (spied).
6. The file imports no `vue`, `@inertiajs` or `axios`, and does not call `fetch(`.
**Tests:** Vitest with a fake executor (records action batches, resolves a `RunReport`) and a fake narrator (manually resolved promises).
**Commit:** `feat(show-me): framework-free demonstration player`

### Phase 5 — Composables and components

**Goal:** the Vue layer that 30, 31 and 32 all mount.
**Tasks:**
- Write `useDemonstration.ts` (narrator built on `useNarration`, captions fallback, localStorage preference) and `useShowMe.ts`.
- Write `DemonstrationOverlay.vue`, `ShowMeMenu.vue`, `ShowMeOfferChip.vue` and `stageCommandViewer.ts`.
**Depends on:** Phases 3 and 4.
**Acceptance criteria:**
1. The overlay shows the caption for every step, including when narration is `unavailable`. Space, ←, → and Esc work while focus is inside the overlay, and do nothing while an input has focus.
2. The default `predict` slot shows the text and a Continue button that emits `continue`.
3. With `prefers-reduced-motion`, the overlay renders no transition classes.
4. Narration `off` waits the caption duration; narration `on` waits for `useNarration` to return to `idle` (fake `speechSynthesis`).
5. `ShowMeOfferChip` with kind `link` renders a link and emits nothing; with kind `demonstration` it emits `start` only on click or Enter.
6. All strings come from `show-me.*`, and the Bangla rendering shows Bangla digits in "Step n of total".
**Tests:** Vitest for each component and composable.
**Commit:** `feat(show-me): demonstration overlay, menu and offer chip`

### Phase 6 — Explore and tutor integration

**Goal:** both PRD entry points work end to end.
**Tasks:** make the additive edits to `Explore.vue` and `TutorPanel.vue` listed above, and write `tests/Browser/show-me.spec.ts`.
**Depends on:** Phase 5.
**Acceptance criteria:**
1. On Explore (heart), **Show me** → systemic circulation plays the script. Next, Previous, Pause and Exit work. Exit clears the highlights and trace and returns the camera.
2. Typing "Show me how oxygenated blood travels" in the tutor shows the normal reply **plus** a "Watch: Systemic circulation" chip. Nothing plays until the chip is clicked.
3. Typing "What is the aorta?" shows no chip.
4. Switching organ during a demonstration exits it. Selecting a structure pauses it.
5. Reaching the end records exactly one `demonstration_completed`.
6. The existing Explore, TutorPanel, point-ask and voice tests pass unchanged.
**Tests:** Vitest (`Explore.show-me.test.ts`, `TutorPanel.show-me.test.ts`); Playwright `tests/Browser/show-me.spec.ts`: heart → Show me → systemic circulation → Next ×2 → Exit. It needs a seeded DB and a running server; report it as written-but-not-run if neither is available.
**Commit:** `feat(explore): show-me demonstrations from Explore and the tutor`

## Handover acceptance criteria

1. "Show me how oxygenated blood travels" works **offline** (`AI_PROVIDER=null`) in en and bn. It produces the same script every time, from the knowledge graph.
2. Every viewer effect goes through `TutorActionValidator` (server) and `ViewerCommandRunner` (client). The LLM chooses at most a slug from a closed list.
3. Play, pause, next, previous and exit work, all from the keyboard. Captions are always shown. Narration is optional. Reduced motion is respected. The player adds no render loop.
4. The tutor *offers* demonstrations and never auto-starts or auto-navigates.
5. `predict` steps play as reflective pauses without 28.
6. `types.ts`, `AnatomyViewer.ts`, `ViewerCommandRunner.ts`, `useViewerCommands.ts`, `PromptBuilder.php` and `AITutorService.php` are unchanged in the diff.
7. `/boundary-audit` is clean, and Pint, PHPStan, targeted Pest and targeted Vitest pass. Show the output.

## Constraints

- Invariant 3:
  - `DemonstrationPlayer.ts` and `demonstration.ts` stay framework-free.
  - Fetching lives only in `useShowMe.ts`.
  - The bridge to the viewer is `useViewerCommands` (or `stageCommandViewer`) and `useAnatomyViewer` as they are today.
- Invariant 5: `FIT_SIZE` is untouched. Scripts carry structure ids, never positions.
- Invariant 1: services take `User` and `string $locale` as arguments.
- Invariant 2: `AiPathwayPicker` type-hints `AIProviderInterface`.
- Invariant 7: thin controllers. Never pass `$request->all()` on.
- No health statements appear in any script.
- The tutor's free-text reply is unchanged. The chip is additive.
- No new npm or composer packages. Never commit: the human commits.
