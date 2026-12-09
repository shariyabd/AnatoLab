# Handover 31 — AI Guided Anatomy Tours

**PRD:** Final PRD 5.5 (AI guided anatomy tours)
· **Stage:** S5 (re-planned 2026-12-09, program §7.1) · **Mode:** Solo. It starts only after 30 is merged · **Branch:** `feat/f31-guided-tours`

**Depends on:**
- 20: pathways and the graph.
- 21: validator and runner.
- 22: tutor context, so a mid-tour question carries the stop's structure.
- 30: the player, overlay, composable, script builder and offer registry.

All of them must be merged first.

It also uses existing code from handovers 07 and 18 (assessment sessions), 10 (learning events), 24 (`LearningModeResolver`) and 36 (`HealthContentService`).

**No longer depends on 26** (adaptive learner profile), which is parked; program §7.1 records the change. The closing assessment uses a **fixed question set per tour**. Adaptive selection and recommendation are a documented seam for 26 (see "Seams").

**Consumed by:**
- 43: XP for `tour_completed`.
- 25 and 26: `MisconceptionIntervention::tour` and a recommendation source, both later.

> Read first: `docs/handovers/final-prd-program.md` (§2, §4.9, §5, §6, §7.1) · `CLAUDE.md` invariants 1, 4, 6, 7, 8 ·
> `docs/handovers/30-show-me-mode.md` (the whole "Contract published" section) · `docs/handovers/36-health-knowledge-foundation.md`

## Objective

The student says "Let's explore the heart in five minutes", or opens `/tours/heart-in-five-minutes`.
A guided tour then walks through seven stops in order:

1. Chambers
2. Valves
3. Major vessels
4. Blood flow
5. Heart function
6. Common health concepts
7. A short assessment

Each stop shows an estimated time. The student can pause the tour, ask the tutor a question in the
middle, and resume from the stop they were on. Progress is saved per stop. Completing the tour
records `tour_completed`.

Tours are **seeded content**. The tour's 3D choreography is not written by an LLM: it is built by
30's `DemonstrationScriptBuilder` from structures and pathways. Health statements are shown only if
a human has approved them.

## Already exists — do not rebuild (verify each against `main` when this handover starts)

- **From 30** (merged before 31 starts). Re-read `docs/handovers/30-show-me-mode.md` "Contract published" and check that each name exists on `main`.
  - PHP:
    - `App\Services\Demo\DemonstrationScriptBuilder`, with `fromPathway(slug, Organ $stage, locale)` and `fromStructures(title, ?intro, list<AnatomicalStructure>, Organ $stage, locale, LearningMode)`;
    - `DemonstrationScript`, `DemonstrationStep` and `App\Enums\DemonstrationStepKind`;
    - `App\Http\Resources\Demo\DemonstrationScriptResource`;
    - `Offers\ShowMeOfferSource` (tag `demo.offer-sources`), `ShowMeOffer` (`kind: 'link'` and `href`) and `ShowMeQuery`.
  - Frontend:
    - `resources/js/anatomy/commands/DemonstrationPlayer.ts` and `demonstration.ts`;
    - `resources/js/composables/useDemonstration.ts`;
    - `resources/js/Components/Demo/DemonstrationOverlay.vue`, with slots `predict` and `controls-extra`;
    - `resources/js/Components/Demo/stageCommandViewer.ts`;
    - `ShowMeOfferChip.vue`, which renders `link` offers in `TutorPanel` when `showMeOffers` is on.
  - **31 never edits any of these files.**
- **Heart content (stage-1 drift):**
  - Heart structures, by slug: right-atrium, right-ventricle, left-atrium, left-ventricle, aorta, pulmonary-trunk, superior-vena-cava, mitral-valve and apex.
  - **Only one valve is a structure: `mitral-valve`.** The tricuspid, pulmonary and aortic valves exist only as pathway `edge_label` text.
  - Pathways that cross the heart: pulmonary-circulation, systemic-circulation and oxygen-pathway.
- **Health:**
  - `App\Services\Health\HealthContentService::approvedStatements(Model $subject, HealthTopicType $t, HealthAudience $a, string $locale): Collection<HealthStatementView>`.
    - It returns only `review_status = approved` statements.
    - `HealthStatementView` has `body`, `source` (`HealthSourceView`) and `evidenceReference`.
  - `App\Services\Health\HealthAudience::fromUser(User, string $locale)`.
  - **No health statement is approved yet.** `database/seeders/data/health/heart/en.php` has topic skeletons with empty statement lists, so today the health stop must render as unavailable.
- **Story:** `App\Services\Anatomy\BodyStoryService::forOrgan(Organ, string $locale): BodyStory` gives `->story?->translated('how_it_works', $locale)`. The value may be null.
- **Assessment (07/18):**
  - There is **no `quizzes` table**; a "quiz" is an organ's published question set.
  - `App\Services\Assessment\AssessmentSessionService::startWithQuestions(User, array $questionIds, SessionOptions, string $locale): AssessmentSession`:
    - it filters out questions that are not servable;
    - it throws `NoQuestionsAvailableException` when no id survives.
  - `SessionOptions(mode: AssessmentMode::Practice, scopeType: AssessmentScope::Organ, scopeSlug, questionCount, title)`.
  - Session API `api.v1.assessments.{show,answer,submit,result}`, keyed by the session uuid. Practice sessions are untimed and need no `begin`.
  - `AssessmentSessionResource` wraps `AssessmentSessionService::view(...)`. Its payload carries **no answer key**; the practice verdict comes back from `answer` as `wasCorrect`, `correctLabel` or `correctStructureId`, only after submission.
  - `AssessmentStatus`: in_progress | submitted | expired.
  - Frontend:
    - `useExamSession(session: ExamSession)` (practice mode commits once per question and shows feedback);
    - `examApi` (`answer`, `submit`; it has **no `show`**);
    - `Components/Exam/ExamQuestionCard.vue` (MCQ and spatial, through a structure list) and `PracticeFeedbackCard.vue`.
  - Questions have **no slug**. Seeders identify them by `(organ, question text)`, as `QuestionBankSeeder` does.
- **Events:** `LearningEventType::TourCompleted` (`tour_completed`) is pre-allocated and server-recorded, through `AnalyticsService::record`.
- **Viewer and tutor:**
  - `Components/Anatomy/ViewerStage.vue` (props `organ` and `reduced-motion`; exposes `canInteract`, `getCameraState` and the 21 primitives).
  - `useViewerCommands`.
  - `Components/Tutor/TutorPanel.vue` (used as-is: props `organSlug`, `structureId`, `viewerActions`; emits `actions`).
  - `App\Services\Anatomy\AnatomyService::findPublishedOrganBySlug` and `OrganResource`, which `ExploreController` uses to render the viewer organ.
- **Naming hazard:** `GUIDED_TOUR_ID = 'tour'` (`resources/js/anatomy/animation.ts`) is the viewer's existing *camera* animation, and Explore's `playGuidedTour()` runs it. It is unrelated to this handover's tours. Do not rename it and do not reuse it.
- **i18n and routes:** the same conventions as 30. Nav labels resolve from `shell.nav.<key>` in `lang/{en,bn}/ui/shell.json`, and `TranslationCatalogTest` requires a Bangla nav label for every configured nav entry.
- **Browser tests:** Playwright specs live in `tests/Browser/*.spec.ts`.

## Out of scope

- Adaptive question selection, the learner profile, and tour recommendations → **26** (seam below).
- Misconception-triggered tours → **25**.
- Predict checkpoints inside tours → **28**, through 30's `predict` slot.
- Story mode → **32**.
- XP and badges for tours → **43**.
- Admin authoring of tours → a later admin handover. Tours are seed-only here.
- Writing or approving any health statement: that is human-only (program §2 rule 8).
- Tours for organs other than the heart. The schema supports them; content is a later data task.
- Any edit to 30's files, to `TutorPanel.vue`, or to the assessment services.

## Ownership (exclusive)

- `app/Enums/TourStopKind.php` (structures | pathway | story | health | assessment)
- `app/Enums/TourProgressStatus.php` (in_progress | completed)
- Models:
  - `app/Models/Tour.php`, `TourStop.php`, `TourProgress.php`
  - factories `database/factories/TourFactory.php`, `TourStopFactory.php`
- Migrations:
  - `2026_12_09_310000_create_tours_table.php`
  - `2026_12_09_310010_create_tour_stops_table.php`
  - `2026_12_09_310020_create_tour_questions_table.php`
  - `2026_12_09_310030_create_tour_progress_table.php`
- `app/Services/Tours/**`:
  - `TourService.php`, `TourStopComposer.php`, `TourProgressService.php`, `TourAssessmentService.php`
  - `TourOfferSource.php`
  - `TourView.php`, `TourStopView.php`, `TourProgressView.php`
- `app/Providers/TourServiceProvider.php`
- Controllers:
  - `app/Http/Controllers/Api/V1/TourController.php`
  - `app/Http/Controllers/Web/TourController.php`
- `app/Http/Requests/Tours/**`, `app/Http/Resources/Tours/**`
- `routes/features/tours.php`
- `database/seeders/TourSeeder.php` and `database/seeders/data/tours/heart-in-five-minutes.php`
- Frontend:
  - `resources/js/Pages/Tours/Index.vue`, `resources/js/Pages/Tours/Show.vue`
  - `resources/js/Components/Tours/**`: `TourStopRail.vue`, `TourHealthStop.vue`, `TourAssessment.vue`, `TourResumeBanner.vue`, `TourEntryLink.vue`
  - `resources/js/composables/useTour.ts`, `resources/js/types/tours.ts`
- `lang/{en,bn}/ui/tours.json`
- Tests:
  - `tests/Feature/Tours/**`, `tests/Unit/Tours/**`
  - `resources/js/Pages/Tours/*.test.ts`, `resources/js/Components/Tours/*.test.ts`, `resources/js/composables/useTour.test.ts`
  - `tests/Browser/guided-tour.spec.ts`

## Additive edits to foreign files (§6 and §7.1 permit 31 in S5)

- **`resources/js/Pages/Explore.vue`:** mount `<TourEntryLink :organ-slug="organ?.slug ?? null" />` in the overview tab, after the existing calls to action. That is one import and one element. It fetches `api.v1.tours.index?organ=` and renders nothing when the list is empty.
- **`lang/en/ui/shell.json` and `lang/bn/ui/shell.json`:** add `nav.tours`, with "Tours" in English and "ট্যুর" in Bangla. This is needed by the nav registry line.
- Nothing else. 31 registers its offer source in its **own** provider, so 30's provider is not edited.

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\TourServiceProvider::class`, appended after `DemoServiceProvider`.
- `DatabaseSeeder`: `TourSeeder::class`.
  - Place it after `StructureModeTextSeeder::class` and before `DemoSeeder::class`.
  - It needs organs, structures, pathways (`AnatomyPathwaySeeder`) and questions (`AssessmentSeeder` and `QuestionBankSeeder`), all of which run earlier.
- `config/navigation.php`: a `main` entry:
  - `['key' => 'tours', 'label' => 'Tours', 'route' => 'tours.index', 'icon' => 'compass', 'roles' => ['student','teacher','admin'], 'order' => 25]`.
  - `compass` is already in the icon set (`resources/js/Components/Atelier/iconPaths.ts`).
- `LearningEventType`: `tour_completed` is pre-allocated. Nothing to add.
- No package, `.env` or composer lines.

## Contract published

### Tables

```text
tours           id, slug string(100) unique, organ_id fk organs cascadeOnDelete, title string (translatable),
                summary text null (translatable), aliases json null ({en: string[], bn: string[]}),
                is_published bool default false, position unsigned smallint default 0, timestamps
tour_stops      id, tour_id fk cascadeOnDelete, position unsigned smallint, key string(50),
                kind string(20) (TourStopKind), title string (translatable), intro text null (translatable),
                pathway_id fk anatomy_pathways null nullOnDelete      -- kind=pathway
                structure_slugs json null                            -- kind=structures; slugs on the tour's organ
                health_topics json null                              -- kind=health; HealthTopicType values
                estimated_seconds unsigned smallint, timestamps
                unique(tour_id, position), unique(tour_id, key)
tour_questions  id, tour_id fk cascadeOnDelete, question_id fk questions cascadeOnDelete, position unsigned smallint,
                unique(tour_id, question_id)                        -- the fixed closing set (no 26)
tour_progress   id, user_id fk cascadeOnDelete, tour_id fk cascadeOnDelete, status string(20) (TourProgressStatus),
                current_stop_key string(50) null, completed_stop_keys json (list, default []),
                assessment_session_id fk assessment_sessions null nullOnDelete,
                started_at timestamp, completed_at timestamp null, timestamps, unique(user_id, tour_id)
```

- `tour_questions` is a 31-owned addition to program §4.9, which named only three tables. Questions have no stable slug, so they need a real foreign key.
- Translatable columns use `HasTranslations` (`content_translations`).

### Services (namespace `App\Services\Tours`; every one takes `User` and `string $locale` as arguments)

- **`TourService`:**
  - `published(?Organ $organ, string $locale): Collection<TourView>`
  - `find(string $slug): ?Tour`
  - `view(User $u, Tour $t, string $locale): TourView`
- **`TourStopComposer::compose(User $u, TourStop $s, Organ $organ, string $locale): TourStopView`.** It is deterministic:
  - `structures` → `DemonstrationScriptBuilder::fromStructures(title, intro, structures resolved from structure_slugs on the organ, organ, locale, LearningModeResolver::for($u))`.
  - `pathway` → `fromPathway(pathway slug, organ, locale)`. When the stop has an `intro`, an `explain` intro step is prepended, building a new `DemonstrationScript`.
  - `story` → one `explain` step whose text is `BodyStoryService::forOrgan(...)->story?->translated('how_it_works', locale)`. When that is null or empty, the stop is unavailable.
  - `health` → `approvedStatements(organ, topic, HealthAudience::fromUser($u, $locale), $locale)` for each topic in `health_topics`, merged and de-duplicated by id, keeping at most 3. **There is no script**: `statements` are rendered by `TourHealthStop.vue` with their source. When zero statements come back, the stop is unavailable.
  - `assessment` → no script. `questionCount` = the number of `tour_questions` rows that `startWithQuestions` would accept. When it is zero, the stop is unavailable.
  - A null script from the builder also makes the stop unavailable.
  - **An unavailable stop is skipped silently.** It never shows placeholder or fallback health text.
- **`TourProgressService`:**
  - `start(User, Tour): TourProgress`. It is idempotent: it creates the row, or returns the existing one. A completed row is reopened as `in_progress` with `current_stop_key = first`, and `completed_at` is kept.
  - `reachStop(User, Tour, string $stopKey): TourProgress`, which sets `current_stop_key`.
  - `completeStop(User, Tour, string $stopKey): TourProgress`, which appends the key to `completed_stop_keys`, de-duplicated.
  - `complete(User, Tour, string $locale): TourProgress`. It succeeds only when:
    - every stop that is **available now** is in `completed_stop_keys`; and
    - the assessment is unavailable, **or** `assessment_session_id` points at the user's session with status `submitted`.

    On the **first** completion it sets `status = completed` and `completed_at`, and records `tour_completed` with `contextType 'tour'`, `contextId` the tour id, and `payload {assessed: bool}`. A repeated completion records nothing new. If the conditions are not met, it throws `TourNotFinishedException` (HTTP 409).
- **`TourAssessmentService::start(User, Tour, string $locale): ?AssessmentSession`:**
  - It reuses `assessment_session_id` if that session is the user's and is still `in_progress`.
  - Otherwise it calls `startWithQuestions($user, $ids in position order, new SessionOptions(mode: Practice, scopeType: Organ, scopeSlug: $organ->slug, questionCount: count($ids), title: tours.assessment.title in $locale), $locale)` and stores the session id.
  - It returns null when it catches `NoQuestionsAvailableException`.
- **`TourOfferSource implements ShowMeOfferSource`:**
  - `priority()` is 10, so tours win over pathways.
  - It is tagged `demo.offer-sources` in `TourServiceProvider`.
  - It is deterministic and makes **no LLM call**.
  - A request matches when either:
    - the text contains a tour trigger: en `\btour\b`, `explore (the )?\w+ in (five|5|\d+) minutes?`, `guide me (through|around)`; bn `ট্যুর`, `ঘুরে দেখ`, `পাঁচ মিনিটে`. In this case it picks a published tour whose organ is the query's stage organ, or whose organ name (en or bn) appears in the text; or
    - the text contains one of a tour's `aliases` phrases.
  - On a match it returns `ShowMeOffer{kind:'link', title, pathwaySlug:null, href: route('tours.show', slug), matchedBy:'tour'}`.

### HTTP (`routes/features/tours.php`; middleware `auth`; API routes also `throttle:api`)

| Method | Path | Name | Body / query → Response |
|---|---|---|---|
| GET | `/tours` | `tours.index` | Inertia `Tours/Index`, prop `tours: TourSummary[]` |
| GET | `/tours/{slug}` | `tours.show` | Inertia `Tours/Show`, props `tour: TourDto`, `organ: OrganDto`. 404 when the tour is unpublished or unknown |
| GET | `/api/v1/tours` | `api.v1.tours.index` | `?organ=` → `{data: TourSummary[]}` |
| GET | `/api/v1/tours/{slug}` | `api.v1.tours.show` | → `{data: TourDto}` |
| PUT | `/api/v1/tours/{slug}/progress` | `api.v1.tours.progress` | `{stop_key, event: 'reached' \| 'completed'}` (or `{event:'start'}`) → `{data: TourProgressDto}`. 422 for an unknown stop key |
| POST | `/api/v1/tours/{slug}/assessment` | `api.v1.tours.assessment` | → `{data: ExamSession}` (`AssessmentSessionResource`), or 204 when no questions are available |
| POST | `/api/v1/tours/{slug}/complete` | `api.v1.tours.complete` | → `{data: TourProgressDto}`, or 409 `tours.errors.not_finished` |

The shapes below are in `resources/js/types/tours.ts`. All keys are camelCase, and there are **no answer keys anywhere**.

```ts
interface TourSummary { slug: string; title: string; summary: string | null; organSlug: string; estimatedSeconds: number; stopCount: number }
interface TourStopDto { key: string; kind: 'structures'|'pathway'|'story'|'health'|'assessment'; title: string; estimatedSeconds: number;
  available: boolean; script: DemonstrationScript | null;                         // structures | pathway | story
  statements?: { id: number; body: string; source: { title: string; publisher: string; url: string } }[];   // health
  questionCount?: number }                                                         // assessment
interface TourProgressDto { status: 'in_progress'|'completed'|null; currentStopKey: string|null; completedStopKeys: string[];
  assessmentSessionId: string|null; completedAt: string|null }
interface TourDto extends TourSummary { stops: TourStopDto[]; progress: TourProgressDto }
```

`estimatedSeconds` on a tour is the sum over its **available** stops.

### Seeded content: `database/seeders/data/tours/heart-in-five-minutes.php`

- Organ: `heart`.
- Title: en "The heart in five minutes" / bn "পাঁচ মিনিটে হৃৎপিণ্ড".
- Aliases:
  - en `heart tour`, `explore the heart in five minutes`, `tour of the heart`;
  - bn `হৃৎপিণ্ডের ট্যুর`, `পাঁচ মিনিটে হৃৎপিণ্ড`.
- Published.

| # | key | kind | Source of content | Title (en / bn) | Seconds |
|---|---|---|---|---|---|
| 1 | `chambers` | structures | right-atrium, right-ventricle, left-atrium, left-ventricle | Chambers / প্রকোষ্ঠ | 55 |
| 2 | `valves` | structures | mitral-valve, plus an intro (below) | Valves / কপাটিকা | 30 |
| 3 | `vessels` | structures | aorta, pulmonary-trunk, superior-vena-cava | Major vessels / প্রধান রক্তনালি | 40 |
| 4 | `blood-flow` | pathway | `systemic-circulation` | Blood flow / রক্তপ্রবাহ | 70 |
| 5 | `function` | story | organ story `how_it_works` | Heart function / হৃৎপিণ্ডের কাজ | 35 |
| 6 | `health` | health | topics `healthy_habits`, `prevention` (approved statements only) | Common health concepts / স্বাস্থ্য বিষয়ক ধারণা | 25 |
| 7 | `check` | assessment | `tour_questions` (below) | Short check / ছোট যাচাই | 45 |

**Valves intro.** This is anatomy, not a health claim. Use exactly this text:

- en: "The heart has four valves. This model marks one of them, the mitral valve. You will pass the other three on the blood-flow route."
- bn: "হৃৎপিণ্ডে চারটি কপাটিকা আছে। এই মডেলে চিহ্নিত আছে একটি — মাইট্রাল কপাটিকা। বাকি তিনটি রক্তপ্রবাহের পথে দেখা যাবে।"

**Closing questions.** They are resolved by the exact English question text on the heart, in this order:

1. "How many chambers does the human heart have?"
2. "Find the valve between the left atrium and the left ventricle."
3. "Which vessel carries oxygenated blood from the heart to the rest of the body?"
4. "Which chamber receives oxygenated blood returning from the lungs?"

Seeder rules:

- A question, structure or pathway that does not resolve is **skipped with a console warning, never invented**.
- The seeder is idempotent by tour slug, and by `(tour, key)` for stops.

### Seams

- **26 (adaptive):** `TourAssessmentService` reads its ids through one private method, `questionIdsFor(User, Tour): list<int>`. Today it returns the `tour_questions` rows in position order. When 26 lands, it may replace that method's body, which is a sanctioned future edit to this file, or bind a selector interface it publishes. 26 also registers a tour `RecommendationSource`. 31 registers none.
- **28 (predict):** a tour host may fill `DemonstrationOverlay`'s `predict` slot. 31 leaves the default slot in place.
- **Health:** once humans approve heart statements in `/admin/health/statements`, stop 6 appears with no code change.

---

## Phases

### Phase 1 — Schema, models, enums

**Goal:** the four tables and their models.
**Tasks:**
- Write the migrations above (`migrate:fresh` on the **test** database only).
- Write the models with `$fillable`, `casts()`, typed relations and PHPDoc:
  - `Tour`: `stops()`, `questions()` (belongsToMany through `tour_questions`, ordered by `position`), `organ()`, `scopePublished`, and `translatable(): ['title', 'summary']`.
  - `TourStop`: `tour()`, `pathway()`, and `translatable(): ['title', 'intro']`.
  - `TourProgress`: `user()`, `tour()`, `assessmentSession()`.
- Write the enums `TourStopKind` and `TourProgressStatus`, and the factories.
- Add `lang/{en,bn}/ui/tours.json` with every key the later phases need:
  - `index.*`, `show.*` (`estimate`, `stop_of`, `resume`, `start_over`, `next_stop`, `ask_tutor`, `back_to_tour`, `finished`);
  - `health.*` (`disclaimer`, `source`);
  - `assessment.*` (`title`, `start`, `submit`, `unavailable`);
  - `errors.*` (`not_finished`, `load_failed`);
  - `entry.*`.

  Under `health.*`, `disclaimer` means "Educational information, not medical advice."
**Depends on:** 30 merged.
**Acceptance criteria:**
1. Migrations run up and down cleanly in the test database. The unique indexes reject duplicate positions and keys.
2. Every model and enum file declares `strict_types` and passes PHPStan.
3. EN and BN `tours.json` have the same keys.
**Tests:** Pest model and relation tests.
**Commit:** `feat(tours): tour tables, models and enums`

### Phase 2 — Seeded heart tour

**Goal:** `TourSeeder` and the heart data file, exactly as specified.
**Tasks:**
- Write `TourSeeder`, which reads `database/seeders/data/tours/*.php`.
- Resolve the organ by slug, structure slugs against that organ, `pathway` against `AnatomyPathway` by slug, and questions by `(organ_id, question text)`.
- Write the translations through `setTranslations('bn', …)`.
**Depends on:** Phase 1.
**Acceptance criteria:**
1. After the full seed, `heart-in-five-minutes` has 7 stops in the table's order and 4 `tour_questions` in order.
2. Running the seeder twice changes no row count.
3. Removing a question from the bank (in the test) makes the seeder skip it with a warning, not fail.
4. **No health statement or red flag is created** by this seeder: the `health_statements` count is unchanged.
**Tests:** Pest seeder test (`tests/Feature/Tours/TourSeederTest.php`).
**Commit:** `feat(tours): seed the five-minute heart tour`

### Phase 3 — Composition and the read API

**Goal:** turn a stored tour into a `TourDto` for one student.
**Tasks:**
- Write `TourStopComposer`, `TourService`, the views, the Resources (reuse `DemonstrationScriptResource` for `script`), the `api.v1.tours.index` and `api.v1.tours.show` endpoints, and `Web\TourController` (`index`, `show`).
- `show` renders `organ` through `AnatomyService::findPublishedOrganBySlug` + `OrganResource`, the way `ExploreController` does.
**Depends on:** Phase 2.
**Acceptance criteria:**
1. `GET api.v1.tours.show/heart-in-five-minutes` (en):
   - `chambers` has a script whose action steps focus the four chambers in order;
   - `blood-flow` has 30's systemic-circulation script with the intro prepended;
   - `health.available` is **false** with today's data, with no `statements` key and no fallback text;
   - `check.questionCount` is 4.
2. In a test that approves a seeded health statement on the heart (a test fixture, never seed data), `health.available` is true, and the statement carries its source title and URL. A `draft` statement is never returned.
3. When an explorer-mode student views the chambers stop, the texts come from `explorer_description` where it is set.
4. The JSON contains none of `is_correct`, `correct_option_id`, `correct_structure_id` or `correct_sequence` (asserted on the raw response).
5. `estimatedSeconds` excludes unavailable stops.
6. An unknown or unpublished slug returns 404. In bn, every title and script text is Bangla.
**Tests:** Pest feature tests in en and bn; a unit test of `TourStopComposer` for each kind.
**Commit:** `feat(tours): compose tour stops from demonstrations, story and approved health content`

### Phase 4 — Progress, assessment, completion, tutor offer

**Goal:** the student's state, the closing check, `tour_completed`, and "Let's explore the heart in five minutes" in the tutor.
**Tasks:**
- Write `TourProgressService` and `TourAssessmentService`.
- Write the `progress`, `assessment` and `complete` endpoints with their FormRequests.
- Write `TourOfferSource`, and `TourServiceProvider` (tag the source; bind nothing else).
**Depends on:** Phase 3.
**Acceptance criteria:**
1. `{event:'start'}` and then `reached` and `completed` for each stop persist `current_stop_key` and `completed_stop_keys`. An unknown key returns 422.
2. `POST …/assessment`:
   - returns an `ExamSession` in practice mode with 4 questions and no answer keys;
   - a second call returns the **same** session while it is in progress;
   - with every tour question unpublished, it returns 204.
3. `complete`:
   - before the session is submitted, it returns 409;
   - after the stops are done and the session is submitted through `api.v1.assessments.submit`, it returns 200 and `status: completed`, with exactly one `tour_completed` event;
   - calling it again records no second event;
   - with today's data, the unavailable `health` stop is not required.
4. Another user's `assessment_session_id` is never reused or accepted.
5. With 30's registry, `match("Let's explore the heart in five minutes", heart)` returns `{kind:'link', href:'/tours/heart-in-five-minutes', matchedBy:'tour'}` with no AI call. "Show me how oxygenated blood travels" still returns 30's pathway offer.
6. No service reads `request()`, `auth()` or `session()`.
**Tests:** Pest feature tests (`Queue::fake()`), and a registry ordering test.
**Commit:** `feat(tours): tour progress, closing assessment and completion`

### Phase 5 — Tour pages

**Goal:** `/tours` and `/tours/{slug}`, playable, interruptible and resumable.
**Tasks:**
- Write `Pages/Tours/Index.vue` (cards: title, summary, "About {n} min").
- Write `Pages/Tours/Show.vue`:
  - `ViewerStage` + `useViewerCommands(stageCommandViewer(...))` + `useDemonstration({executor, camera, locale})` + `DemonstrationOverlay`.
  - `TourStopRail` shows each stop with its estimate, its done state, and the current stop. Unavailable stops are hidden.
  - `TourResumeBanner` offers Resume / Start over when progress is `in_progress`.
  - `TourHealthStop` shows the statements, the source link and `tours.health.disclaimer`.
  - `TourAssessment` takes the `ExamSession` from `POST …/assessment` and renders it with `useExamSession` + `ExamQuestionCard` + `PracticeFeedbackCard`, then submits through `examApi.submit`.
  - `useTour.ts` holds the fetch, progress and complete calls.
- **Stop flow:**
  - Load the stop's script, then `start()`.
  - PUT `reached` when a stop starts and `completed` on `onEnded`.
  - The rail shows "Next: {title} · ~{s}" and the student presses Continue. There is no auto-jump between stops.
  - The health stop completes on Continue. The assessment stop completes on submit, then the page calls `complete`.
- **Interrupt:**
  - "Ask the tutor" in the overlay's `controls-extra` slot calls `demo.pause()` and opens a drawer containing `TutorPanel` (`organ-slug`, `structure-id` = the structure focused by the current step, `viewer-actions` true, `@actions` → the same `useViewerCommands.run`).
  - "Back to the tour" closes the drawer and calls `demo.goTo(demo.index)` then `demo.play()`. The current step re-applies its view and resumes **from the stop the student was on**.
**Depends on:** Phase 4.
**Acceptance criteria:**
1. Playing the heart tour visits chambers → valves → vessels → blood flow → function → check. Health is absent with today's data.
2. Reloading mid-tour shows Resume and continues at the saved stop.
3. The tutor drawer pauses the demonstration. A tutor reply's actions run. Back to the tour restores the stop's view.
4. Everything works from the keyboard: the overlay shortcuts from 30, Tab order through the rail, and the drawer traps focus and closes on Esc.
5. Captions are always visible. With reduced motion, the rail and drawer have no transitions.
6. There is no correctness logic in the components: the verdict comes only from the `answer` response.
**Tests:** Vitest for `Pages/Tours/Show.test.ts` (fake fetch and a fake executor), `TourAssessment.test.ts` and `TourStopRail.test.ts`.
**Commit:** `feat(tours): interruptible guided tour pages`

### Phase 6 — Entry points and end-to-end

**Goal:** students can find tours.
**Tasks:**
- Write `TourEntryLink.vue` and its Explore mount (the additive edit).
- Make the `shell.json` `nav.tours` additive edit.
- Report the registry lines.
- Write the Playwright spec `tests/Browser/guided-tour.spec.ts`.
**Depends on:** Phase 5.
**Acceptance criteria:**
1. The heart's Explore overview shows "Take the 5-minute tour", and the lungs' does not.
2. In the Explore tutor, "Let's explore the heart in five minutes" shows an "Open: The heart in five minutes" chip, which navigates only when clicked.
3. Playwright: open `/tours/heart-in-five-minutes` → play the chambers stop → Continue through to the check → answer 4 questions → finish, with a "Tour complete" state.
**Tests:** Vitest `TourEntryLink.test.ts`; Playwright, reported as written-but-not-run if there is no seeded DB or running server.
**Commit:** `feat(tours): tour entry points from Explore and the tutor`

## Handover acceptance criteria

1. The heart tour runs end to end, offline (`AI_PROVIDER=null`), in en and bn. Its choreography comes from 30's deterministic builder, never from an LLM.
2. The student can pause the tour, ask the tutor, and resume from the same stop. Progress survives a reload. A time estimate shows for each stop and for the whole tour.
3. The tour ends with a short assessment, graded server-side through the existing engine, with no answer key in any tour payload. `tour_completed` is recorded once.
4. Health concepts appear only from **approved** statements, with sources. Today the stop is skipped, and no agent-written health text exists anywhere in the diff.
5. No 30 file, no `TutorPanel.vue` and no assessment service appears in the diff. The only foreign edits are `Explore.vue` (one element) and `shell.json` (one key per locale).
6. `/boundary-audit` is clean, and Pint, PHPStan, targeted Pest and targeted Vitest pass. Show the output.

## Constraints

- Invariant 4: the client never receives `is_correct`, `correct_option_id`, `correct_structure_id` or `correct_sequence`. A reveal comes only after submission, through the existing session API.
- Invariant 1: every service takes `User` and the locale as arguments.
- Invariant 7: controllers validate through a FormRequest, delegate, and return a Resource.
- Invariant 6: Eloquent only. Resolve questions through relations and `whereIn`, with no raw SQL.
- Invariant 8: pages display; fetches live in `useTour.ts`.
- Program §2 rule 8: never write, paraphrase or approve health content. The health stop renders only what `approvedStatements` returns.
- Practice sessions created by tours appear in the student's `/exams` history. That is accepted behaviour, not a bug.
- No new npm or composer packages. `FIT_SIZE` is untouched. Never commit: the human commits.
