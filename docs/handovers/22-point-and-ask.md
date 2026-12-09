# Handover 22 — Point-and-Ask & Relationship Graph

**PRD:** Final PRD 5.3 (Point-and-Ask), 5.16 (Body Relationship Graph — UI)
· **Stage:** S2 · **Mode:** Parallel with 24, 25, 47 · **Branch:** `feat/f22-point-and-ask`

**Depends on:** 20 (graph/pathway API), 21 (actions, hooks, fragment registry), 36 (approved health statements)
**Consumed by:** 23 (voice uses the enriched context), 30 (Show Me trigger from intents), 37 (intent field)

> Read first: `docs/handovers/final-prd-program.md` (§4.3, §6) · `CLAUDE.md` invariants 1, 2, 8 ·
> handover 08 delivery (tutor) · handover 21 · handover 20 · handover 36 contract (HealthContentService)

## Objective

Click any structure and ask one of six questions with one tap. The tutor automatically
receives body system, organ, structure, current lesson, camera view and learner level.
"What is it connected to?" opens a **relationship graph** of the structure that drives the
viewer. Fix the lesson-context seam left by handover 08.

## Already exists — do not rebuild

- `AIContextBuilder::build(user, organ, structure, lessonTitle, locale)`; `AITutorService::respond`
  passes `lessonTitle: null` with comment `SEAM — Handover 06` — **this handover fixes it**.
- `LearningContext` (frozen, `app/Contracts`) — do **not** change it.
- `TutorRequestData {task, question, organSlug, structureId, conversationId, questionId}`;
  `TutorTask` ask|explain|hint; routes `api.v1.ai.tutor.*`.
- `OfflineTutorComposer` + `Offline/QuestionIntent` (string-matched intents), body stories, conditions.
- Explore: `StructurePanel.vue`, `StructureCallout.vue`, `PanelTabs.vue`, `TutorPanel.vue`.
- Handover 21: `useViewerCommands` hooks `onRelate`, `onSimulate`; `PathwayResolver` (null-bound).
- Handover 20: `AnatomyGraphService`, `/api/v1/structures/{id}/graph`, `/api/v1/pathways/*`.
- Handover 36: `HealthContentService::approvedStatements(...)`.

## Out of scope

- Voice input/output → **23**. Health safety rules/emergency → **37**. Show Me demonstrations → **30**.
- Compare two structures → **35**. Learning-mode wording → **24** (fragment).

## Ownership (exclusive)

- `app/Enums/TutorIntent.php`
- `app/Services/AI/Context/**` — `PointContext`, `ViewContext`, `PointContextBuilder`
- `app/Services/AI/Prompt/Fragments/PointContextFragment.php`, `IntentFragment.php`
- `app/Services/AI/Actions/GraphPathwayResolver.php` (implements 21's `PathwayResolver` via `AnatomyGraphService`)
- `app/Services/AI/Offline/IntentAnswerer.php` (offline answers per intent)
- `resources/js/Components/Explore/PointAskChips.vue`
- `resources/js/Components/Anatomy/RelationshipGraph.vue`, `resources/js/Components/Anatomy/relationshipLayout.ts`
- `resources/js/composables/useRelationshipGraph.ts`, `resources/js/composables/usePointAsk.ts`
- `lang/{en,bn}/ui/point-ask.json`
- Tests: `tests/Feature/AI/PointAskTest.php`, `tests/Unit/AI/Context/**`,
  `resources/js/Components/Anatomy/RelationshipGraph.test.ts`, `PointAskChips.test.ts`, `tests/e2e/point-and-ask.spec.ts`

## Additive edits to foreign files (§6 permits 22 in S2)

- `app/Services/AI/TutorRequestData.php` — add `?TutorIntent $intent = null`, `?string $lessonSlug = null`, `?ViewContext $view = null`.
- Tutor FormRequests (`app/Http/Requests/AI/Tutor*Request.php`) — validate `intent` (enum), `lesson_slug` (exists, published), `view.*`.
- `app/Services/AI/AIContextBuilder.php` — resolve lesson title + body system; build `PointContext` alongside the frozen `LearningContext`.
- `app/Services/AI/AITutorService.php` — pass lesson (remove the SEAM), pass `intent` into `PromptContext`.
- `app/Services/AI/OfflineTutorComposer.php` — delegate to `IntentAnswerer` when `intent` is set.
- `app/Providers/AiServiceProvider.php` — rebind `PathwayResolver` → `GraphPathwayResolver`; tag the two fragments.
- `resources/js/Components/Tutor/TutorPanel.vue` — accept `pendingQuestion {intent, text}` prop/ask method; send `intent`, `lessonSlug`, `view`.
- `resources/js/Pages/Explore.vue` — mount `PointAskChips` in the structure callout/panel; implement `onRelate` hook; mount `RelationshipGraph` as a panel tab.
- `resources/js/Pages/Lessons/Show.vue` — pass `lessonSlug` to the tutor panel (one prop).

## Registry lines to request

- `LearningEventType`: `point_ask` (pre-allocated). No seeder/provider/nav/dependency lines.

## Contract published

### Enum

`App\Enums\TutorIntent`: what_is | function | importance | connections | failure | keep_healthy | free.
Each case has `label()` (EN/BN via `point-ask.json`) and `defaultQuestion(string $locale): string`.

### DTOs

```php
final readonly class ViewContext { public function __construct(public ?string $nearestPreset, public bool $isolated, public string $layer, public bool $crossSection) {} }
final readonly class PointContext {
  public function __construct(public ?string $bodySystem, public ?string $organName, public ?string $structureName,
    public ?string $lessonTitle, public ?ViewContext $view, public string $learnerLevel, public ?TutorIntent $intent) {}
}
```

### HTTP (additive request fields on `api.v1.ai.tutor.ask|explain`)

`intent?: what_is|function|importance|connections|failure|keep_healthy|free`,
`lesson_slug?: string`, `view?: {nearest_preset?, isolated, layer, cross_section}`.
Response shape unchanged (handover 21's `actions` included).

### Intent → grounding

| intent | offline grounding | typical actions |
|---|---|---|
| what_is | structure name, description, location | focus, highlight |
| function | `function` column | highlight |
| importance | organ story `how_it_works` | focus |
| connections | `AnatomyGraphService::neighbourhood` | relate |
| failure | organ conditions (educational, non-diagnostic) | highlight |
| keep_healthy | **approved** `health_statements` (healthy_habits, prevention) for structure → organ; fallback `organ_stories.needs` | — |
| free | existing composer | as 21 |

### Frontend

`PointAskChips` props `{structureId, organSlug}`; emits `ask({intent, text})`.
`RelationshipGraph` props `{structureId}`; fetches `api.v1.graph.structure` via `useRelationshipGraph`;
renders an accessible SVG tree (root → typed edges), keyboard navigable (`role="tree"`);
emits `select(structureId)` → Explore focuses + highlights; hovering a node calls `highlightStructures([id],'secondary')`.

---

## Phases

### Phase 1 — Contract: intent enum, DTOs, request fields

**Tasks:** `TutorIntent`, `ViewContext`, `PointContext`; additive `TutorRequestData` fields; FormRequest rules; `point-ask.json` EN/BN.
**Depends on:** 21 merged.
**Acceptance criteria:** 1. Old requests (no intent) behave identically. 2. Invalid intent ⇒ 422. 3. `lesson_slug` of unpublished lesson ⇒ 422.
**Tests:** Pest request validation tests.
**Commit:** `feat(tutor): point-and-ask intents and request context`

### Phase 2 — Context enrichment + lesson seam fix

**Tasks:** `PointContextBuilder`; `AIContextBuilder` resolves lesson + body system; `AITutorService` passes lesson (delete SEAM comment); `PointContextFragment` (renders system/organ/structure/lesson/view/level) and `IntentFragment` (intent-specific instruction, e.g. failure ⇒ "educational, no diagnosis").
**Depends on:** Phase 1.
**Acceptance criteria:** 1. With `lesson_slug`, the system prompt contains the lesson title. 2. `LearningContext` class unchanged (diff empty). 3. No `request()`/`auth()` in services.
**Tests:** Pest prompt snapshot (fake provider captures messages), en + bn.
**Commit:** `feat(tutor): pass lesson, system and view context to the tutor`

### Phase 3 — Offline intent answers + graph pathway resolver

**Tasks:** `IntentAnswerer` per table above (Bangla via `BanglaText`/`Phrasebook`); keep_healthy reads only `review_status=approved` statements (empty ⇒ story `needs`, labelled "general guidance"); `GraphPathwayResolver` bound so `trace{pathwaySlug}` now works.
**Depends on:** Phase 2; 20, 36 merged.
**Acceptance criteria:** 1. Each intent answers offline for heart LV in en and bn. 2. keep_healthy never quotes a draft statement. 3. `trace{pathwaySlug:"pulmonary-circulation"}` validates to ordered ids.
**Tests:** Pest offline feature tests per intent; resolver test.
**Commit:** `feat(tutor): offline intent answers and pathway resolution`

### Phase 4 — Point-ask chips

**Tasks:** `PointAskChips.vue`, `usePointAsk.ts` (builds `view` from `viewState`, emits `point_ask` event); TutorPanel accepts asks; Explore mounts chips in callout/panel; Lessons/Show passes `lessonSlug`.
**Depends on:** Phase 3.
**Acceptance criteria:** 1. Selecting a structure shows six chips; tapping one sends `intent` and opens the tutor tab. 2. Chips reachable by keyboard; touch targets ≥ 44px. 3. No chip shown with no selection.
**Tests:** Vitest chips/TutorPanel; Pest none.
**Commit:** `feat(explore): point-and-ask quick questions`

### Phase 5 — Relationship graph panel + `onRelate`

**Tasks:** `relationshipLayout.ts` (pure tree layout, unit-tested), `RelationshipGraph.vue`, `useRelationshipGraph.ts`; Explore tab "Connections"; implement `onRelate` (highlight neighbours `secondary`, root `primary`, open tab); `connections` intent answer also opens the panel.
**Depends on:** Phase 4.
**Acceptance criteria:** 1. "What is it connected to?" on the heart shows atria, ventricles, aorta, pulmonary trunk. 2. Clicking a node focuses it in 3D. 3. Screen-reader announces edge types.
**Tests:** Vitest layout + component; Playwright `point-and-ask.spec.ts`: select LV → tap "What is it connected to?" → graph visible → click aorta → selected structure is aorta.
**Commit:** `feat(explore): relationship graph panel`

## Handover acceptance criteria

1. All six PRD questions are one tap away for any selected structure, online and offline, en + bn.
2. The tutor receives system, organ, structure, lesson, camera view and level.
3. Relationship graph renders from the API and drives the viewer.
4. `LearningContext`, `PromptBuilder.php`, `types.ts` unchanged by this handover.

## Constraints

- Health intents are educational only; never surface unapproved statements.
- Graph UI is presentation only — no queries in components (invariant 8); data via the API.
- Services take `User`, `string $locale`; no `request()`/`auth()`.
- Do not edit `AIResponseValidator` (handover 37).
