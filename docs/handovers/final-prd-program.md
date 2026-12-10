# Final PRD Program — Handovers 20–50

**Source:** `AnatoLab_Final_PRD.md` §5–§16 (the planned/new features). §4 (already
implemented) is out of scope.
**Builds on:** handovers 01–19. The `CLAUDE.md` invariants remain binding, without exception.
**Execution:** sub-agent driven. Each handover has an owner agent. Each **phase** inside a
handover is one sub-agent task, and each phase can be committed and reviewed on its own.

This document is the contract every handover 20–50 codes against. It defines:

- the shared rules
- the orchestrator-only registries
- every **cross-handover name** (tables, services, routes, viewer actions)
- the exclusive file ownership of each handover
- the execution order

Where a handover disagrees with this document, **this document wins**.

---

## 1. What already exists (verified against code, 2026-12-09) — never rebuild

| Area | Exists | Gap these handovers fill |
|---|---|---|
| Tutor | `AITutorService::respond`, `AIContextBuilder`, `PromptBuilder`, `AIResponseValidator`, `OfflineTutorComposer`, `TutorTask` ask/explain/hint, conversations, 4 agents (tutor, quizmaster, study-coach, examiner) | Nothing in a tutor reply can drive the viewer. The lesson is never passed as context (the `SEAM — Handover 06` comment) |
| Voice | `useVoice.ts`: browser Web Speech, click-toggle mic, read-aloud. `useNarration.ts` | No STT/TTS provider interfaces, no voice picker, no male/female choice, no hold-to-talk or continuous mode, no level meter |
| Viewer | `AnatomyViewer`: focus, highlight, isolate, layers, cross-section, labels, show/hide, `triggerAnimation`, `applySimulationState` (closed `VisualDirectives`), conditions and split compare | No path tracing, no multi-structure tones, no camera presets or state get/set, and no executor for actions requested by the tutor |
| Graph | `structure_relations` with relation types adjacent, part_of, flows_into, counterpart. About 99 rows | No pathway table, no graph API, no graph UI |
| Health | `organ_stories` (needs, harms, communication), `organ_conditions` (causes, signs, prevention), `HealthPanel.vue` | No sources, review status, age suitability, nutrition, warning signs or when-to-seek-help; no trust tier on knowledge documents |
| Learner | `EducationLevel`, `DifficultyPreference`, `learning_mastery` (accuracy, recency, hint reliance, coverage), `RecommendedActivity` lesson\|quiz | No learning mode, no skill dimensions, no misconceptions, no confidence capture, no learner profile |
| Assessment | `QuestionType` mcq\|spatial\|short_answer, assessment sessions and exams, `ShortAnswerGrader` (deterministic) | No matching, trace, sequence, prediction, compare, voice or teach-back question types |
| Missions | `MissionType` trace_pathway\|identify | No function-finding or connect types |
| Gamification | XP, levels, streaks, achievements and certificates | Missions and simulations earn no XP; no tiers, progress map, challenges or unlockables |
| Roles | `UserRole` student\|admin | No teacher role, classes, assignments or real-time features (no broadcasting at all) |

---

## 2. Shared rules (in addition to CLAUDE.md)

1. **Orchestrator-only files.** Lane agents never edit these. They report the exact lines
   they need, and the orchestrator applies them between stages:
   - `database/seeders/DatabaseSeeder.php`
   - `bootstrap/providers.php`
   - `config/navigation.php`
   - `routes/web.php`, `routes/api.php`, `routes/features.php`
   - `package.json`, `composer.json`, `.env`, `.env.example`
   - `app/Enums/LearningEventType.php` (§5 pre-allocates its new cases)
2. **One owner per file and per table.** Every handover lists what it owns. Touching another
   handover's file is a scope violation, unless the change is listed under "Additive edits to
   foreign files" in that handover. That section is the only sanctioned exception.
3. **Additive only on shared contracts.** `resources/js/anatomy/types.ts` may grow
   (new optional methods, events and types); no existing member changes shape.
   `app/Contracts/**` is **frozen**: handover 23 (STT/TTS) and handover 37 (embedding split)
   each start with an approval gate (phase 0) and must not proceed without human sign-off.
   `FIT_SIZE` stays 3.8.
4. **Answer keys never reach the client** (invariant 4). This applies to every new activity
   type: predictions, teach-back concepts, escape-room puzzles, story stages, matching
   pairs and sequences. The server grades. Reveals happen only after submission, using the
   names `wasCorrect`, `correctLabel`, `correctStructureId`.
5. **The LLM never drives Three.js directly.** Every viewer effect from AI goes through
   the closed action vocabulary (§4.2), server-side validation (`TutorActionValidator`) and
   client-side re-validation (`ViewerCommandRunner`).
6. **Offline first.** Every AI feature has a deterministic offline path that works with
   `AI_PROVIDER=null`, as handover 18 decision 4 already requires.
7. **Bilingual.** Every new user-facing string goes in `lang/{en,bn}/ui/<namespace>.json`,
   with one namespace per handover, named after it. Every new content field uses
   `HasTranslations` (`content_translations`).
8. **Health content is never invented by an agent.** Agents build structure, pipelines and
   UI. Health statements are seeded only from data files that cite a real source. An agent
   may never set `review_status = approved`: approval is a human action, either in the
   admin review queue or through reviewer metadata a human wrote into the data file.
9. **New prompt text goes through the fragment registry** created in handover 21
   (`ai.prompt-fragments` tag). After handover 21 merges, no handover edits
   `PromptBuilder.php`.
10. **Additional observers, not edits.** To react to attempts, lesson completion and similar
    events, register your **own** observer or listener in your **own** service provider.
    Never edit `AttemptObserver` or another lane's observer.
11. **Verification per phase.** Run targeted tests only (`./vendor/bin/pest --filter`,
    `npx vitest run <path>`), then Pint and PHPStan on the files you touched. The full
    `/verify` gate runs at the end of each stage, run by the orchestrator. Lanes never run
    `migrate:fresh` on the shared DB, `npm install`, `composer require` or `vite build`.
12. **Branch per handover:** `feat/fNN-<slug>`, one commit per phase (or more), using the
    messages the handover gives. Never commit to `main`. The human commits and merges.

### Handover file shape

Every handover has these sections:

- **Header:** PRD refs, stage, mode, branch, depends on, consumed by
- **Objective**
- **Already exists — do not rebuild**
- **Out of scope** (with the owning handover named)
- **Ownership (exclusive)**
- **Additive edits to foreign files**
- **Registry lines to request**
- **Contract published**
- **Phases.** Each phase gives: goal, tasks, depends on, acceptance criteria, tests, commit message.
- **Handover acceptance criteria**
- **Constraints**

---

## 3. The handovers

**Folder layout and status (re-planned 2026-12-09).** Stage 1 is done. In stage 2, 22 and 24 are done and 25 and 47 are open. PRD 5.1–5.5 were pulled forward: 23, 30 and 31 were stages 3–5 and are done. The order in §7.1 supersedes §7.

| Where | What | Status |
|---|---|---|
| `docs/handovers/` | Active handovers: 20, 21, 22, 24, 36, 44 (done); 25, 47 (open); 23, 30, 31 (stages 3–5, done) | **Active** |
| `docs/handovers/later/` | Parked handovers already written: 26, 27, 37–43, 45, 46, 48–50 | **Parked**: complete drafts |
| *(no file yet)* | 28, 29, 32, 33, 34, 35 | **Planned only**: their contracts are in §4 and their order in §7.1, but the handover files still need writing |

Moving a stage from parked to active:

1. Re-read §8 (the reconciliation notes).
2. Re-check each parked file's "Already exists" section against the code as it stands then, because earlier stages will have changed it.
3. Move the file up out of `later/`.

Handovers 28–35 then need writing, in the same file shape (§2), from §4.8–§4.9 and §8. They do not need to be replanned.

| # | File | PRD | Summary |
|---|---|---|---|
| 20 | `20-anatomy-knowledge-graph.md` | 5.16 (data), §16 base | Pathways, extended relations, graph and pathway APIs |
| 21 | `21-ai-3d-command-bridge.md` | 5.2, §16 | Closed action vocabulary, validator, viewer primitives, command runner, prompt-fragment registry |
| 22 | `22-point-and-ask.md` | 5.3, 5.16 (UI) | Context enrichment, quick-ask intents, relationship graph panel |
| 23 | `23-voice-tutor.md` | 5.1, §15 | STT/TTS provider interfaces, voice picker, hold/continuous modes, level meter |
| 24 | `24-learning-modes.md` | 5.11 | Explorer / Student / Advanced modes and narrator personas |
| 25 | `25-misconception-engine.md` | 5.9 | Misconception catalogue, detection, profile and interventions |
| 26 | `26-adaptive-learner-profile.md` | 5.10, §14 | Skill dimensions, confidence, learner profile, adaptive selection, recommendation registry |
| 27 | `27-socratic-tutoring.md` | 5.6 | Question-first tutoring threads |
| 28 | `28-predict-reveal-explain.md` | 5.7 | Prediction checkpoints (simulations first) |
| 29 | `29-teach-back.md` | 5.8 | Explain-in-your-own-words evaluation |
| 30 | `30-show-me-mode.md` | 5.4 | Deterministic pathway demonstrations and the `DemonstrationPlayer` |
| 31 | `31-guided-tours.md` | 5.5 | Interruptible timed organ tours ending in a short assessment |
| 32 | `32-story-mode.md` | 5.12 | Interactive anatomy stories ("Journey of a Red Blood Cell") |
| 33 | `33-missions-v2.md` | 5.13 | New mission types (function-finding, connect) and the PRD's mission content |
| 34 | `34-escape-room.md` | 5.14 | Timed multi-puzzle anatomy escape rooms |
| 35 | `35-compare-structures.md` | 5.15 | Two-structure comparison, same organ and across organs |
| 36 | `36-health-knowledge-foundation.md` | §7, §8 (data) | Sources, health topics and statements, review workflow, red flags |
| 37 | `37-health-ai-safety-trusted-rag.md` | §8, §9, §15 | Trust tiers, health intent, emergency escalation, safety rules, embedding interface |
| 38 | `38-organ-health-hub.md` | 6.1–6.4 | Health hub, Keep It Healthy, nutrition, What to Avoid |
| 39 | `39-disease-awareness-get-help.md` | 6.5, 6.6 | Condition detail pages and the When Should I Get Help page |
| 40 | `40-system-health-maps.md` | 6.7 | System chains and lifestyle factors across systems |
| 41 | `41-my-body-a-z.md` | 6.8 | The five-level body-literacy journey |
| 42 | `42-advanced-assessment.md` | §12 | Grader registry and seven new question types |
| 43 | `43-gamification-v2.md` | §13 | XP for learning behaviour, badge tiers, progress map, challenges, bonus unlocks |
| 44 | `44-teacher-classrooms.md` | §10 | Teacher role, classrooms, enrolment, teacher lessons |
| 45 | `45-assignments-class-quizzes.md` | §10 | Assignments, class quizzes, submissions |
| 46 | `46-teacher-dashboard.md` | §10 | Class progress, weak topics, class misconception map |
| 47 | `47-realtime-foundation.md` | §10/§11 infra | Reverb broadcasting, Echo client, presence pattern |
| 48 | `48-shared-scene-sync.md` | §11 core | Shared 3D session state sync library and sessions |
| 49 | `49-live-classroom.md` | §10 live | Teacher-led live session: follow-me, annotations, live questions |
| 50 | `50-peer-collaboration-voice.md` | §11 | Peer sessions, shared challenges, voice chat |

**PRD items covered by existing code, so no handover:** the existing parts of §13
(XP, levels, achievements, streaks, missions); the "mission" and "MCQ/spatial" types in §12.
"Simulation outcome" in §12 is covered by the prediction type (handovers 28 and 42).

---

## 4. Cross-handover contracts (names are binding)

### 4.1 Handover 20 — Knowledge graph

- **`anatomy_pathways` table:** `slug` (unique), `name`, `kind`, `organ_id` (null), `body_system_id` (null), `description`, `aliases` (json, the phrases used for matching), `is_published`.
  - `kind` (`PathwayKind` enum): blood_flow | airway | oxygen | digestive | neural | urinary | lymph | hormonal.
- **`anatomy_pathway_steps` table:** `pathway_id`, `position`, `structure_id` (null), `organ_id`, `caption`, `edge_label` (null).
  - A step with a null `structure_id` points at a whole organ (for example "Lungs").
- **Translations:** `name`, `description`, `caption` and `edge_label` are translatable.
- **`StructureRelationType`:** add (append only) connects_to, supplies, drains, innervates, regulates.
- **`App\Services\Anatomy\AnatomyGraphService`:**
  - `neighbourhood(AnatomicalStructure $s, int $depth, string $locale): RelationGraph`
  - `organTree(Organ $o, string $locale): RelationGraph`
  - `pathway(string $slug, string $locale): ?PathwayData`
  - `pathwaysFor(Organ $o, string $locale): Collection`
  - `pathwaysThrough(AnatomicalStructure $s, string $locale): Collection`
- **API** (routes in `routes/features/anatomy-graph.php`):
  - `GET /api/v1/structures/{structure}/graph?depth=1|2` (`api.v1.graph.structure`) returns `{data:{root:{id,name,organSlug}, nodes:[{id,name,organSlug,kind:"structure"|"organ"}], edges:[{from,to,type,label}]}}`.
  - `GET /api/v1/organs/{organ}/graph` (`api.v1.graph.organ`) returns the same shape.
  - `GET /api/v1/pathways?organ=` (`api.v1.pathways.index`).
  - `GET /api/v1/pathways/{slug}` (`api.v1.pathways.show`) returns `{data:{slug,name,kind,steps:[{position,structureId|null,organSlug,name,caption,edgeLabel}]}}`.

### 4.2 Handover 21 — AI → 3D command bridge

**Action vocabulary (closed).** `ViewerAction` is added to `types.ts`, and the PHP enum is
`App\Enums\TutorActionType`.

| type | params |
|---|---|
| `focus` | `{structureId}` |
| `highlight` | `{structureIds: string[] (1–6), tone?: 'primary'\|'secondary'}` |
| `isolate` | `{structureId}` |
| `clear` | `{}` (clear highlight, isolate and trace) |
| `camera` | `{preset: 'anterior'\|'posterior'\|'left'\|'right'\|'superior'\|'inferior'\|'reset'}` |
| `rotate` | `{yaw: -180..180, pitch: -80..80}` (degrees) |
| `layer` | `{layer: 'solid'\|'wireframe'\|'section'}` |
| `visibility` | `{structureId, visible: boolean}` |
| `animate` | `{animationId}` (only ids returned by `viewer.listAnimations()`) |
| `trace` | `{structureIds: string[] (2–12)}` or `{pathwaySlug}` (resolved server-side to ids) |
| `compare` | `{structureIds: [a, b]}` |
| `relate` | `{structureId}` (highlights its graph neighbours, using graph data from 20) |
| `simulate` | `{simulationSlug}` (**offered** as a button; never auto-navigates) |

**PHP (owned by handover 21):**

- `App\Services\AI\Actions\TutorAction` (readonly: `type`, `params`)
- `TutorActionParser::extract(string $content): array{content: string, raw: array}`. The model appends a fenced ` ```actions ` JSON block, and the parser strips it from the answer.
- `TutorActionValidator::validate(array $raw, ?Organ $organ): list<TutorAction>`. It:
  - drops unknown types;
  - drops structure ids that are not published in the organ (or not on the pathway);
  - clamps numbers;
  - keeps at most 8 actions.
- `TutorReply` gains `actions` (additive). `TutorReplyResource` emits `actions: [{type, ...params}]`.

**Prompt fragments (owned by handover 21):**

- `App\Services\AI\Prompt\PromptFragment` interface:
  - `key(): string`
  - `appliesTo(PromptContext $c): bool`
  - `render(PromptContext $c): string`
- `PromptContext` (readonly): `user`, `task`, `locale`, `organ?`, `structure?`, `intent?`.
- `PromptFragmentRegistry` collects services tagged `ai.prompt-fragments`, sorted by key. `PromptBuilder` appends them.

**Viewer additions (`AnatomyViewer` and `types.ts`, additive, owned by handover 21):**

- `highlightStructures(ids: string[], tone: 'primary'|'secondary'): void`
- `clearHighlights(): void`
- `frameStructures(ids: string[]): Promise<void>`
- `orbitTo(target: {preset} | {yaw, pitch}): Promise<void>`
- `getCameraState(): CameraState`, where `CameraState = {position:[x,y,z], target:[x,y,z], zoom:number}`
- `setCameraState(s: CameraState, opts?: {animate?: boolean}): Promise<void>`
- `tracePath(ids: string[], opts?: {durationMs?, loop?}): Promise<void>`
- `clearTrace(): void`
- `listAnimations(): string[]`
- New event `trace:step {index, structureId}`.

**Frontend runner (owned by handover 21):**

- `resources/js/anatomy/commands/ViewerCommandRunner.ts` (framework-free): `run(actions, {signal}): Promise<RunReport>`. It runs actions sequentially, re-validates each against the loaded organ, can be cancelled, and reports skipped actions.
- Composable bridge: `resources/js/composables/useViewerCommands.ts`.
- Hook points for actions the viewer cannot run itself:
  - `onCompare(ids)`, which handover 35 implements;
  - `onSimulate(slug)` and `onRelate(id)`, which handover 22 implements.

### 4.3 Handover 22 — Context

- **`App\Enums\TutorIntent`:** what_is | function | importance | connections | failure | keep_healthy | free.
- **`TutorRequestData` (additive fields):** `intent`, `lessonSlug?`, `view?`, where `view` is `{nearestPreset, isolated, layer, crossSection}`.
- **`AIContextBuilder`:** passes lesson and body system through `App\Services\AI\Context\PointContext`. The frozen `LearningContext` is not touched.
- **Components:** `Components/Anatomy/RelationshipGraph.vue` and `Components/Explore/PointAskChips.vue`.

### 4.4 Handover 23 — Voice

- **Contracts (approval gate):** `App\Contracts\SpeechToTextInterface::transcribe(string $audioPath, string $locale): Transcript` and `App\Contracts\TextToSpeechInterface::synthesize(string $text, string $locale, VoiceSpec $voice): SpeechAudio`.
  - Implementations: `NullSpeechToText` and `NullTextToSpeech`.
  - Config: `config/voice.php` (`VOICE_PROVIDER=browser|null|<adapter>`).
- **Frontend interfaces:** `resources/js/voice/types.ts` defines `SpeechInputProvider` and `SpeechOutputProvider`, implemented by `WebSpeechInput`, `WebSpeechOutput`, `ServerSpeechInput` and `ServerSpeechOutput`.
- **`useVoice.ts`:** keeps every current export and adds `mode` ('toggle'|'hold'|'continuous'), `voices`, `selectedVoice`, `voiceGender`, `level` (0..1) and `setVoice`.
- **`voice_preferences` table:** `user_id` (unique), `voice_uri`, `gender`, `rate`, `mode`, `auto_read`.
- **API:**
  - `POST /api/v1/voice/transcribe` (`api.v1.voice.transcribe`)
  - `POST /api/v1/voice/speak` (`api.v1.voice.speak`)
  - `GET|PUT /api/v1/voice/preferences` (`api.v1.voice.preferences.*`)

### 4.5 Handover 24 — Learning modes

- **`App\Enums\LearningMode`:** explorer | student | advanced.
- **`users` table:** `learning_mode` (nullable; the effective default comes from `education_level`) and `narrator` (nullable string).
- **Inertia shared prop:** `learningMode`. The layout root carries `data-learning-mode`. The composable is `useLearningMode()`, which returns `{ mode, isExplorer, isAdvanced, narrator }`.
- **`anatomical_structures` table:** add `explorer_description` and `advanced_notes` (nullable, translatable).
- **Service:** `App\Services\Learning\LearningModeResolver::for(User $u): LearningMode`. Other handovers use it whenever they need the mode.

### 4.6 Handover 25 — Misconceptions

- **`misconceptions` table:** `slug`, `concept`, `statement`, `explanation`, `patterns` (json; deterministic phrases per locale), `organ_id?`, `structure_id?`, `intervention_type`, `intervention_ref`.
  - `intervention_type` (`MisconceptionIntervention` enum): lesson | compare | pathway | flashcards | tour | story.
- **`user_misconceptions` table:** `user_id`, `misconception_id`, `detections`, `last_detected_at`, `status` (active|resolved), `resolved_at`, `evidence` (json, last 5).
- **`question_options` table:** add `misconception_id` (nullable).
- **`App\Enums\MisconceptionSource`:** option_choice | socratic | teach_back | prediction | voice | escape_room.
- **`App\Services\Learning\MisconceptionService`:**
  - `record(User, Misconception, MisconceptionSource, array $evidence = []): void`
  - `activeFor(User, int $limit = 5): Collection`
  - `resolve(User, Misconception): void`
  - `catalogFor(Organ $o): Collection`
- **`App\Services\Learning\MisconceptionMatcher::match(string $text, ?Organ $o, string $locale): list<Misconception>`.** Deterministic. Handovers 27, 28 and 29 call it.
- **API:** `GET /api/v1/misconceptions` (`api.v1.misconceptions.index`).

### 4.7 Handover 26 — Adaptive learning and learner profile

- **`App\Enums\SkillDimension`:** recognition | spatial | functional | relational | vocabulary | application.
- **Columns:** `questions.skill_dimension` (nullable; inferred when null), `attempts.confidence` (tinyint nullable, 1–3), `users.preferred_style` (nullable).
- **`learner_skill_scores` table:** `user_id`, `topic_type`, `topic_id`, `dimension`, `score`, `attempts`. Unique on the first four.
- **Services:**
  - `App\Services\Learning\SkillScoreService` (driven by its own attempt observer)
  - `App\Services\Learning\LearnerProfileService::profile(User, string $locale): LearnerProfile`
- **Recommendation registry:** interface `App\Services\Progress\Recommendations\RecommendationSource` with `recommend(User $u, string $locale): list<Recommendation>`, tagged `progress.recommendation-sources`.
  - `RecommendationService` merges and ranks every source.
  - Handovers 25, 29, 31 and 32 each register a source. They never edit `RecommendedActivity`.
  - **Contract change, applying from handover 26 onward:** `Recommendation.activity` becomes a string, matched against `RecommendedActivity` values or a source's own key.
- **API:** `GET /api/v1/profile/learning` (`api.v1.profile.learning`). Page: `/profile/learning`.

### 4.8 Handovers 27–29 — AI pedagogy

- **Handover 27 (Socratic):**
  - `socratic_threads` table: `user_id`, `conversation_id?`, `organ_id`, `topic`, `state` (json), `status`.
  - `SocraticTutorService::start(...)` and `reply(...)`, returning `SocraticTurn {kind: question|feedback|reveal, text, outcome?}`.
  - API: `POST /api/v1/ai/socratic`, `POST /api/v1/ai/socratic/{thread}/reply`.
- **Handover 28 (Predict):**
  - `prediction_prompts` table: `slug`, `context_type` (simulation|pathway|animation), `context_ref`, `question`, `options` (json; labels only), `answer_key` (json; server-only), `explanation`, `option_misconceptions` (json; server-only).
  - `prediction_attempts` table.
  - `PredictionService::prompt(slug)` and `submit(User, PredictionPrompt, PredictionAnswer): PredictionReveal`.
  - Component: `Components/Predict/PredictionCheckpoint.vue`. Composable: `usePrediction.ts`.
  - API: `GET /api/v1/predictions/{slug}`, `POST /api/v1/predictions/{slug}/answer`.
- **Handover 29 (Teach-back):**
  - `teach_back_prompts` table: `concepts`, `terminology` and `misconception_slugs` (all server-only).
  - `teach_back_attempts` table.
  - `TeachBackEvaluator` with a deterministic and an AI implementation. It returns `TeachBackResult {covered, missing, misconceptions, terminologyIssues, level 1–4, feedback}`.
  - API: `POST /api/v1/teach-back/{slug}`. Page: `/teach-back/{slug}`. Lesson step type `teach_back`.

### 4.9 Handovers 30–35 — Guided and playful learning

- **Handover 30 — `DemonstrationScript`:** `{title, pathwaySlug?, steps:[{kind:'explain'|'action'|'predict'|'pause', text?, actions?: ViewerAction[], predictionSlug?, organSlug?}]}`.
  - Player: framework-free `resources/js/anatomy/commands/DemonstrationPlayer.ts`.
  - Overlay component: `Components/Demo/DemonstrationOverlay.vue`. Composable: `useDemonstration.ts`.
  - API: `POST /api/v1/show-me` (`api.v1.show-me`).
  - Handovers 31 and 32 **reuse** the player and overlay and never edit them.
- **Handover 31:** `tours`, `tour_stops`, `tour_progress` tables. API under `/api/v1/tours`; page `/tours/{slug}`.
- **Handover 32:** `stories`, `story_chapters`, `story_progress` tables. API under `/api/v1/stories`; pages `/stories`, `/stories/{slug}`.
- **Handover 33:** `MissionType` gains `function_match` and `connect`.
- **Handover 34:** `escape_rooms`, `escape_room_puzzles`, `escape_room_runs` tables. API under `/api/v1/escape-rooms`; pages `/escape-rooms`.
- **Handover 35:** `structure_comparisons` table. `CompareService::compare(a, b, locale)`. API `GET /api/v1/compare?a=&b=`; page `/compare`.

### 4.10 Handovers 36–41 — Health

- **Handover 36 — tables:**
  - `health_sources`: `slug`, `title`, `publisher`, `url`, `source_type`, `trust_tier` (1–3), `accessed_at`, `licence_note`.
  - `health_topics`: `subject_type` (body_system|organ|structure), `subject_id`, `topic`, `position`.
  - `health_statements`: `health_topic_id`, `body` (translatable), `nutrition_role?` (encourage|limit), `age_band` (all|under_13|13_18|18_plus), `regions` (json?), `health_source_id`, `evidence_reference`, `content_version`, `review_status` (draft|in_review|approved|retired), `reviewed_at`, `reviewed_by`, `review_notes`.
  - `red_flags`: `slug`, `body_system_id?`, `label`, `description`, `action_text`, `health_source_id`, `review_status`, `regions`.
  - `organ_conditions` (additive columns): `mechanism`, `diagnosis_overview`, `treatment_categories` (json), `seek_help` (json), `review_status` (default `unreviewed`).
  - `users.region` (nullable).
- **Handover 36 — enums:** `HealthTopicType` (function | healthy_habits | nutrition | risk_factors | conditions | prevention | warning_signs | professional_care), `HealthSourceType` (government | public_health_org | medical_institution | peer_reviewed | clinical_guideline), `ReviewStatus`.
- **Handover 36 — service:** `App\Services\Health\HealthContentService`, with `hubFor(Organ, ?AnatomicalStructure, HealthAudience, string $locale): HealthHub`, `approvedStatements(...)` and `redFlags(?BodySystem, ?string $region, string $locale)`.
- **Handover 36 — config:** `config/health.php` holds `emergency_numbers` per region. Every number is human-verified and marked `verified_at`.
- **Handover 37:**
  - `knowledge_documents.trust_tier`; `KnowledgeSourceType` gains government, public_health, clinical_guideline, peer_reviewed.
  - `HealthIntentDetector`, which returns `HealthIntent {isHealth, isPersonalSymptom, isEmergency, isMedication}`.
  - `EmergencyResponder`, `HealthSafetyRules` (invoked by `AIResponseValidator`) and the `ai_safety_events` table.
  - Approval gate: `App\Contracts\EmbeddingProviderInterface`.
- **Handover 38:** `GET /api/v1/organs/{organ}/health?structure=` (`api.v1.health.hub`). Component: `Components/Health/Hub/**`.
- **Handover 39:** pages `/health/conditions/{organ}/{condition}`, `/health/organs/{organ}/conditions` and `/health/get-help`. Route names `health.conditions.show`, `health.conditions.index`, `health.get-help`.
- **Handover 40:** `lifestyle_factors` and `health_system_links` tables. Pages `/health/systems/{system}` and `/health/lifestyle/{factor}`.
- **Handover 41:** `journey_progress` table and `JourneyService::status(User, Organ|BodySystem)`. Page `/my-body`.

### 4.11 Handovers 42–50 — Assessment, gamification, classroom, real time

- **Handover 42:**
  - Grader registry `App\Services\Assessment\Graders\QuestionGrader` (one per type).
  - `QuestionType` gains matching | trace_path | sequence | prediction | compare_explain | voice_answer | teach_back.
  - `attempts.score` (decimal 0–1, nullable).
- **Handover 43:**
  - `achievements.tier` (bronze|silver|gold|null).
  - `challenges` and `challenge_progress` tables.
  - `AchievementCriterion` additions.
  - Page `/progress/map`.
- **Handover 44:**
  - `UserRole` gains `teacher`.
  - `classrooms` table: `uuid`, `teacher_id`, `name`, `join_code`, `archived_at`.
  - `classroom_members` table.
  - `lessons.classroom_id` and `lessons.author_id` (nullable).
  - `teacher` middleware. Pages under `/teach`; join page `/classes/join`.
- **Handover 45:** `assignments` and `assignment_submissions` tables. Pages `/teach/classes/{classroom}/assignments` and `/assignments`.
- **Handover 46:** `ClassAnalyticsService`. Page `/teach/classes/{classroom}/insights`.
- **Handover 47:** Reverb, `config/broadcasting.php`, `routes/channels.php`, `resources/js/realtime/echo.ts` and `REALTIME_ENABLED`.
- **Handover 48:**
  - `shared_sessions` table: `uuid`, `owner_id`, `classroom_id?`, `kind` (classroom|peer), `status`, `state` (json), `join_code`.
  - `shared_session_participants` table.
  - Framework-free `resources/js/anatomy/shared/SharedSceneSync.ts`.
  - Presence channel `shared-session.{uuid}`.
- **Handover 49:** `session_annotations` and `live_questions` tables. Pages `/teach/live/{session}` and `/live/{session}`.
- **Handover 50:** peer sessions (`kind=peer`), co-op challenges, and WebRTC voice signalled over whispers. Config: `config/realtime.php` (`ice_servers`).

---

## 5. Pre-allocated `LearningEventType` cases (orchestrator adds them before stage 1)

| Case | Owning handover |
|---|---|
| `tutor_action_run` | 21 |
| `point_ask` | 22 |
| `voice_turn` | 23 |
| `misconception_detected` | 25 |
| `socratic_answered` | 27 |
| `prediction_made` | 28 |
| `teach_back_submitted` | 29 |
| `demonstration_completed` | 30 |
| `tour_completed` | 31 |
| `story_chapter_completed` | 32 |
| `story_completed` | 32 |
| `escape_room_completed` | 34 |
| `comparison_viewed` | 35 |
| `health_topic_viewed` | 38 |
| `condition_viewed` | 39 |
| `red_flags_viewed` | 39 |
| `system_map_viewed` | 40 |
| `live_session_joined` | 49 |
| `peer_session_joined` | 50 |

---

## 6. Hot files: who may touch them, and in which stage

No two handovers in the same stage touch any of these files.

| File | Handovers (stage) |
|---|---|
| `Pages/Explore.vue` | 21 (S1) · 22 (S2) · 30 (S4) · 31 (S5) · 38 (S7) · 35 (S10) — stages as re-planned in §7.1 |
| `Components/Tutor/TutorPanel.vue` | 21 (S1) · 22 (S2) · 23 (S3) · 30 (S4) · 27 (S7) — stages as re-planned in §7.1 |
| `AITutorService.php` | 21 (S1) · 22 (S2) · 37 (S3) |
| `AIContextBuilder.php` | 22 (S2) only |
| `PromptBuilder.php` | 21 (S1) only. Afterwards, fragments only |
| `AIResponseValidator.php` | 37 (S3) only |
| `AnatomyViewer.ts` and `types.ts` | 21 (S1) only. Later needs go through 21's primitives |
| `AssessmentSessionService.php` | 26 (S3) · 42 (S8) |
| `AssessmentService.php` (grading) | 42 (S8) only |
| `RecommendationService.php` | 26 (S3) only. Afterwards, sources only |
| `GamificationService.php` | 43 (S8) only |
| `MissionService.php` | 33 (S6) · 50 (S8; co-op only, via a new class) |
| `Pages/Simulations/Show.vue` | 28 (S4) only |
| `Components/Explore/HealthPanel.vue` | 38 (S4) only |
| `LessonStepType.php` and `Components/Lessons/Steps/` | 29 (S5) · 32 (S6, no step type, so read-only) |

---

## 7. Execution order

Parallel stages hold **at most 4** handovers. `docs/handovers/README.md` recommends 3; the
fourth slot in each stage goes to a handover that owns no shared surface (separate tables,
pages and services). The orchestrator merges a stage, applies the registry lines, runs
`/verify`, then starts the next stage.

1. `20-anatomy-knowledge-graph.md`, `21-ai-3d-command-bridge.md`, `36-health-knowledge-foundation.md`, `44-teacher-classrooms.md` — Parallel
2. `22-point-and-ask.md`, `24-learning-modes.md`, `25-misconception-engine.md`, `47-realtime-foundation.md` — Parallel
3. `23-voice-tutor.md`, `26-adaptive-learner-profile.md`, `37-health-ai-safety-trusted-rag.md`, `45-assignments-class-quizzes.md` — Parallel
4. `27-socratic-tutoring.md`, `28-predict-reveal-explain.md`, `38-organ-health-hub.md`, `48-shared-scene-sync.md` — Parallel
5. `29-teach-back.md`, `30-show-me-mode.md`, `39-disease-awareness-get-help.md`, `46-teacher-dashboard.md` — Parallel
6. `31-guided-tours.md`, `32-story-mode.md`, `33-missions-v2.md`, `40-system-health-maps.md` — Parallel
7. `34-escape-room.md`, `35-compare-structures.md`, `49-live-classroom.md` — Parallel
8. `41-my-body-a-z.md`, `42-advanced-assessment.md`, `43-gamification-v2.md`, `50-peer-collaboration-voice.md` — Parallel

### 7.1 Re-plan (2026-12-09): PRD 5.1–5.5 pulled forward

**This order supersedes the list above.** PRD 5.1–5.5 are the current priority:

- 5.2 (21) and 5.3 (22) are done.
- 5.1 (23), 5.4 (30) and 5.5 (31) become active stages 3–5.
- The parked stages move to 6–11.

A stage number written in a parked handover's header is superseded by this list.

1. ✅ `20-anatomy-knowledge-graph.md`, `21-ai-3d-command-bridge.md`, `36-health-knowledge-foundation.md`, `44-teacher-classrooms.md` — Parallel
2. `22-point-and-ask.md` ✅, `24-learning-modes.md` ✅, `25-misconception-engine.md`, `47-realtime-foundation.md` — Parallel
3. ✅ `23-voice-tutor.md` — Solo. It shares no file with 25 or 47, so those can still be running.
4. ✅ `30-show-me-mode.md` — Solo. It runs after 23 because both edit `TutorPanel.vue`.
5. ✅ `31-guided-tours.md` — Solo. It reuses 30's player and overlay.
6. `26-adaptive-learner-profile.md`, `37-health-ai-safety-trusted-rag.md`, `45-assignments-class-quizzes.md` — Parallel (parked)
7. `27-socratic-tutoring.md`, `28-predict-reveal-explain.md`, `38-organ-health-hub.md`, `48-shared-scene-sync.md` — Parallel (parked)
8. `29-teach-back.md`, `39-disease-awareness-get-help.md`, `46-teacher-dashboard.md` — Parallel (parked)
9. `32-story-mode.md`, `33-missions-v2.md`, `40-system-health-maps.md` — Parallel (parked)
10. `34-escape-room.md`, `35-compare-structures.md`, `49-live-classroom.md` — Parallel (parked)
11. `41-my-body-a-z.md`, `42-advanced-assessment.md`, `43-gamification-v2.md`, `50-peer-collaboration-voice.md` — Parallel (parked)

**Dependency changes made by the re-plan:**

| Handover | Change |
|---|---|
| 30 | Its `predict` step kind stays in the contract. Until 28 lands, the player shows it as a reflective pause, and `predictionSlug` is ignored. 28 fills that seam later. |
| 31 | No longer needs 26. The closing assessment uses a fixed question set per tour, and adaptive selection is a seam for 26. It now needs only 20, 21, 22 and 30. |
| 32, 43 | Still satisfied: 30 and 31 now land earlier. |
| 31 | Adds a fourth table, `tour_questions`, beyond §4.9. The assessment engine has no quiz table and questions have no slug, so the tour's fixed question set needs its own table. |
| 30 | Appends the alias "oxygenated blood" (EN and BN) to 20's `systemic-circulation.php`, so that the PRD's own example matches deterministically. |

### Dependency check

| # | Needs (merged in an earlier stage) |
|---|---|
| 20, 21, 36, 44 | — |
| 22 | 20, 21 |
| 24 | 21 (fragment registry) |
| 25 | — (stage 2 keeps it off stage 1's hot files) |
| 47 | — |
| 23 | 21, 22 |
| 26 | 24, 25 |
| 37 | 21, 36 |
| 45 | 44 |
| 27 | 21, 24, 25 |
| 28 | 25 |
| 38 | 36 |
| 48 | 21, 47 |
| 29 | 23, 25 |
| 30 | 20, 21, 22 |
| 39 | 36 |
| 46 | 25, 26, 44, 45 |
| 31 | 26, 30 |
| 32 | 20, 24, 26, 30 |
| 33 | 20 |
| 40 | 20, 36 |
| 34 | 20, 28 |
| 35 | 20, 21 |
| 49 | 44, 45, 48 |
| 41 | 26, 29, 38, 39, 40 |
| 42 | 20, 23, 26, 28, 29, 35 |
| 43 | 31, 32, 33, 34 |
| 50 | 33, 48 |

**Additional dependencies found while writing the handovers.** They do not change the
stage order; every one of them is satisfied by an earlier stage:

| Handover | Also needs | Why |
|---|---|---|
| 27 | 20 | Builds its offline questions from pathways and relations |
| 38 | 24, 37 | Needs `LearningModeResolver` (24) and safe tutor answers (37) |
| 39 | 38 | Reuses `HubAudienceFactory` and `HealthDisclaimer.vue` |
| 42 | 21 | Uses `tracePath` to replay the correct route |
| 49 | 46 | Reads the weak-topics API |
| 50 | 49 | Reuses the annotation components |

**Solo stages:** none are needed, because the hot-file table in §6 puts no two
same-stage handovers on a shared file. If a stage's merge produces a conflict or a red
gate, the orchestrator re-runs the conflicting handovers **solo** in sequence before
moving on.

---

## 8. Reconciliation notes (written after the handovers; these amend §4 and §6)

The handover files already follow these notes. Where §4 and §6 say otherwise, these notes win.

### 8.1 Contract seams

1. **Handover 21: `PathwayResolver` seam.** 20 and 21 run in parallel, so 21 defines a
   `PathwayResolver` interface and binds it to `NullPathwayResolver`. Until 22 lands,
   `trace{pathwaySlug}` is dropped and `relate` is a no-op. Handover 22 (stage 2) binds
   `GraphPathwayResolver` and implements the `onRelate` hook.
2. **Handovers 25 → 26: recommendation source.** 25 (stage 2) ships
   `MisconceptionRecommendationSource` as a plain class exposing `candidates()`. 26
   (stage 3) is allowed to edit that file to add `implements RecommendationSource`,
   add `recommend()` and tag it. That edit is sanctioned.
3. **Handover 37:** `TutorReply.source` gains the value `'safety'`.
4. **Handover 36 enums:** adds `HealthAgeBand` and `NutritionRole`. `ReviewStatus` also has
   `unreviewed`, for existing `organ_conditions` rows.
5. **Contracts extended by handovers 48–50:**
   - 48: `shared_sessions` gains `leader_id`, `state_version` and `max_participants`.
   - 49: adds a `live_answers` table and a private channel `classroom.{uuid}.teacher`.
   - 50: adds `coop_runs`, `coop_run_steps`, `voice_consents` and `session_reports`, and possibly `classroom_peer_settings`.
   - 50 needs 49's annotation endpoints to accept peer sessions. That is a policy change for the orchestrator to make; 50 must not edit 49's files.
6. **Known limitation of handover 24:** offline tutor wording is not mode-specific, because
   24 does not own `OfflineTutorComposer.php`.

### 8.2 Hot files missing from §6

None of these collide within a stage.

| File | Handovers (stage) |
|---|---|
| `OfflineTutorComposer.php` | 21 (S1), 22 (S2) |
| Tutor FormRequests and `TutorRequestData` | 22 (S2) |
| `HandleInertiaRequests.php` | 44 (S1), 24 (S2), 47 (S2) — **24 and 47 share a stage**, so each adds one separate shared-prop line, and the second to merge rebases |
| `AppLayout.vue` | 24 (S2) |
| `Pages/Quiz/Show.vue` and `Pages/Exams/Take.vue` | 26 (S3), 42 (S8) |
| `QuestionType.php`, `Components/Quiz/QuestionCard.vue`, the exam question host, and admin question requests and controller | 42 (S8) |
| `KnowledgeSourceType.php`, `KnowledgeDocument` model and `StoreKnowledgeDocumentRequest` | 37 (S3) |
| `Pages/Dashboard.vue` | 43 (S8) |
| `Pages/Missions/Show.vue` | 50 (S8) |
| `Pages/Teach/Classes/Show.vue` (created by 44) | 45 (S3), 46 (S5), 49 (S7) |
| `routes/channels.php` (created by 47) | 48 (S4), 49 (S7) |
| `LessonController` (a one-line edit) | 44 (S1) |

### 8.3 Orchestrator registry additions

- **Rule 1 also covers** `bootstrap/app.php` (47's `withBroadcasting`) and the `composer dev`
  script (47's Reverb process). 44 registers its middleware alias in its own provider.
- **New service providers**, one `bootstrap/providers.php` line each:
  - Voice (23)
  - Learning (24)
  - Misconception (25)
  - AdaptiveLearning (26)
  - Socratic (27)
  - the providers of 36, 44 and 47 (named in their files)
- **New seeders**, one `DatabaseSeeder` line each, named in each handover's "Registry lines
  to request". This includes 42's `AdvancedQuestionSeeder`.
