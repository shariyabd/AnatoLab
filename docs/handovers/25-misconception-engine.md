# Handover 25 — Misconception Engine

**PRD:** Final PRD 5.9 (Misconception Detection), §14 (Misconceptions in learner profile), §12 (misconception correction)
· **Stage:** S2 · **Mode:** Parallel with 22, 24, 47 · **Branch:** `feat/f25-misconception-engine`

**Depends on:** — (builds on F07 assessment, F10 progress)
**Consumed by:** 26 (profile + recommendation source registration), 27/28/29 (record via matcher),
34 (escape room), 46 (class misconception map), 41 (journey)

> Read first: `docs/handovers/final-prd-program.md` (§2 rule 10, §4.6) · `CLAUDE.md` invariants 4, 6, 7 ·
> handover 07 delivery (attempts) · handover 10 delivery (mastery, recommendations)

## Objective

Maintain a structured **misconception profile** per learner: a curated catalogue of real
anatomy/physiology misconceptions, detected deterministically (distractor choice, free-text
patterns), counted, and resolved; each misconception points at a targeted intervention
("Pulmonary artery comparison"). Other handovers record detections through one service.

## Already exists — do not rebuild

- `question_options` (`label`, `value`, `is_correct`); `attempts` (`selected_option_id`, `is_correct`, `assessment_session_id`, …).
- `AttemptObserver` (F10, progress) — **do not edit**; register a second observer.
- `AIContextBuilder` `recentMistakes` (confused structures) — unrelated; keep.
- `RecommendationService` (F10) — registry refactor is handover 26 (S3).
- Admin question CRUD: `QuestionAdminController`, `StoreQuestionRequest`, `UpdateQuestionRequest`, `AdminQuestionResource`.

## Out of scope

- Recommendation registry and its tag → **26** (this handover only ships the source class).
- Socratic / prediction / teach-back free-text detection call sites → **27/28/29**.
- Class aggregate map → **46**. Profile page → **26**.

## Ownership (exclusive)

- Migrations: `*_create_misconceptions_table.php`, `*_create_user_misconceptions_table.php`, `*_add_misconception_id_to_question_options_table.php`
- `app/Models/Misconception.php`, `app/Models/UserMisconception.php`
- `app/Enums/MisconceptionSource.php`, `MisconceptionIntervention.php`, `MisconceptionStatus.php`
- `app/Services/Learning/MisconceptionService.php`, `MisconceptionMatcher.php`, `MisconceptionInterventionLinker.php`
- `app/Services/Learning/Recommendations/MisconceptionRecommendationSource.php` (registered by 26 — see below)
- `app/Observers/MisconceptionAttemptObserver.php`
- `app/Providers/MisconceptionServiceProvider.php`
- `app/Http/Controllers/Api/V1/MisconceptionController.php`, `app/Http/Resources/Learning/MisconceptionResource.php`
- `routes/features/misconceptions.php`
- `database/seeders/MisconceptionSeeder.php`, `database/seeders/data/misconceptions/*.php`
- `resources/js/types/misconceptions.ts`, `resources/js/Components/Learning/MisconceptionCard.vue`
- `lang/{en,bn}/ui/misconceptions.json`
- Tests: `tests/Feature/Learning/Misconception*Test.php`, `tests/Unit/Learning/MisconceptionMatcherTest.php`, `resources/js/Components/Learning/MisconceptionCard.test.ts`

## Additive edits to foreign files

- `app/Models/QuestionOption.php` — `misconception()` BelongsTo, `$fillable`.
- `app/Http/Requests/Admin/StoreQuestionRequest.php`, `UpdateQuestionRequest.php` — optional `options.*.misconception_id` (exists).
- `app/Http/Resources/Admin/AdminQuestionResource.php` — `misconceptionId` per option (**admin only**).
- Admin question form (`resources/js/Pages/Admin/Questions/*` option row) — misconception select (one field).

Nothing student-facing exposes `misconception_id` per option — it would leak which distractor is wrong.

## Registry lines to request

- `DatabaseSeeder`: `MisconceptionSeeder::class` after `QuestionBankSeeder` (tags options by question slug/option value).
- `bootstrap/providers.php`: `App\Providers\MisconceptionServiceProvider::class` (registers the observer).
- `LearningEventType`: `misconception_detected` (pre-allocated).
- **Deferred to stage 3:** registering `MisconceptionRecommendationSource` under `progress.recommendation-sources`
  is done by **handover 26** (which creates the interface and the tag). Until then the class exists, is unit-tested, and is unused.

## Contract published

### Tables

`misconceptions`: `id`, `slug` string unique, `concept` string (translatable), `statement` text (translatable — the wrong belief),
`explanation` text (translatable — the correction), `patterns` json (`{en:[regex-safe phrases], bn:[...]}`),
`organ_id` fk null, `structure_id` fk null, `intervention_type` string(20), `intervention_ref` string null
(lesson slug | `a,b` structure ids | pathway slug | tour/story slug), `is_published` bool, timestamps. Index (`organ_id`).

`user_misconceptions`: `id`, `user_id` fk cascade, `misconception_id` fk cascade, `detections` unsigned int,
`last_detected_at` timestamp, `status` string(10) (`active|resolved`), `resolved_at` null, `correct_streak` unsigned tinyint default 0,
`evidence` json (last 5 `{source, at, ref}`), timestamps. Unique (`user_id`,`misconception_id`).

`question_options.misconception_id` fk null, nullOnDelete.

### Enums

`MisconceptionSource`: option_choice | socratic | teach_back | prediction | voice | escape_room.
`MisconceptionIntervention`: lesson | compare | pathway | flashcards | tour | story.
`MisconceptionStatus`: active | resolved.

### Services

```php
final class MisconceptionService {
    public function record(User $u, Misconception $m, MisconceptionSource $source, array $evidence = []): void;
    public function activeFor(User $u, int $limit = 5): Collection;   // ordered by detections desc, last_detected_at desc
    public function resolve(User $u, Misconception $m): void;
    public function catalogFor(Organ $o): Collection;
    public function noteCorrect(User $u, Misconception $m): void;    // increments correct_streak; resolves at 3
}
final class MisconceptionMatcher { public function match(string $text, ?Organ $o, string $locale): array; } // list<Misconception>, deterministic, no AI
final class MisconceptionInterventionLinker { public function hrefFor(Misconception $m, string $locale): ?string; } // route() for existing targets; null for not-yet-built (compare/tour/story)
```

Resolution rule: `resolved` when (a) 3 consecutive correct answers on questions whose options are tagged with
the misconception, or (b) the intervention reports completion (`resolve()`), whichever first. A new detection reactivates it.

### HTTP

| Method | Path | Name | Response |
|---|---|---|---|
| GET | `/api/v1/misconceptions` | `api.v1.misconceptions.index` | `{data:[{slug, concept, statement, explanation, detections, lastDetectedAt, status, intervention:{type, href\|null}}]}` (own only) |

---

## Phases

### Phase 1 — Contract: schema, enums, models

**Tasks:** three migrations, enums, models (`HasTranslations`), factories, `resources/js/types/misconceptions.ts`.
**Depends on:** —
**Acceptance criteria:** 1. Unique (`user_id`,`misconception_id`). 2. Deleting a misconception nulls option links. 3. Migrations reversible.
**Tests:** Pest model/relationship tests.
**Commit:** `feat(learning): misconception schema`

### Phase 2 — Catalogue seed (EN + BN) and option tagging

**Tasks:** ~15 curated misconceptions in `data/misconceptions/*.php`, e.g.:
`all-arteries-oxygenated` (intervention compare: pulmonary artery vs aorta), `veins-carry-blue-blood`,
`heart-on-left-side` (heart is central, apex tilted left), `lungs-are-muscles`, `left-heart-pumps-to-lungs`,
`atria-pump-to-body`, `valves-pump-blood`, `we-breathe-in-only-oxygen`, `digestion-starts-in-stomach`,
`brain-uses-ten-percent`, `kidneys-filter-air`, `blood-flows-both-ways-through-valves`,
`trachea-and-oesophagus-same-tube`, `stomach-in-lower-abdomen`, `bones-are-dead-tissue`.
Each: concept, statement, explanation, EN/BN patterns, organ, intervention. Tag existing distractor options in the question bank where a distractor embodies the belief.
**Depends on:** Phase 1.
**Acceptance criteria:** 1. ≥ 15 published, all bilingual. 2. ≥ 10 options tagged. 3. Seeder idempotent; skips missing questions with a log line.
**Tests:** Pest seeder idempotency + bilingual completeness.
**Commit:** `feat(learning): seed misconception catalogue`

### Phase 3 — Service, matcher, detection observer

**Tasks:** `MisconceptionService`, `MisconceptionMatcher` (normalised case/diacritics, Bangla-safe), `MisconceptionAttemptObserver` on `Attempt::created` — wrong answer with tagged option ⇒ `record(option_choice)`; correct answer on a tagged question ⇒ `noteCorrect`; emit `misconception_detected` learning event; `MisconceptionServiceProvider`.
**Depends on:** Phase 2.
**Acceptance criteria:** 1. Choosing a tagged distractor 3× ⇒ `detections = 3`, `active`. 2. Then 3 correct ⇒ `resolved`. 3. `AttemptObserver` behaviour unchanged (existing tests green). 4. Matcher finds `all-arteries-oxygenated` in "all arteries carry oxygen rich blood" and its BN equivalent.
**Tests:** Pest feature (attempt flows via `AssessmentService`), unit matcher table (en/bn, negatives).
**Commit:** `feat(learning): detect misconceptions from answers and text`

### Phase 4 — API, interventions, recommendation source class

**Tasks:** controller/resource/route; `MisconceptionInterventionLinker`; `MisconceptionRecommendationSource` as a
**plain class** (no `implements` — 26's interface does not exist yet) exposing
`candidates(User $u, string $locale): list<MisconceptionCandidate>` where
`MisconceptionCandidate {misconceptionSlug, title, reason, href, score}`; `MisconceptionCard.vue` (statement → correction → intervention button).
**Depends on:** Phase 3.
**Acceptance criteria:** 1. API returns only the caller's misconceptions. 2. Intervention href null for unbuilt types (no broken links). 3. Card readable in en/bn.
**Tests:** Pest API (ownership isolation); Vitest card.
**Commit:** `feat(learning): misconception API and intervention links`

### Phase 5 — Admin tagging

**Tasks:** admin request/resource/form additions for `misconception_id` on options.
**Depends on:** Phase 4.
**Acceptance criteria:** 1. Admin can tag/untag an option. 2. Student quiz/session payloads contain **no** `misconceptionId` (asserted).
**Tests:** Pest admin feature + leakage assertion on `api.v1.quiz.show` and `api.v1.assessments.show`.
**Commit:** `feat(admin): tag answer options with misconceptions`

## Handover acceptance criteria

1. Catalogue of ≥ 15 bilingual misconceptions with interventions.
2. Detection from distractor choices, counting and resolution work end to end.
3. `MisconceptionService::record` and `MisconceptionMatcher::match` ready for 27/28/29.
4. No answer-key leak: student payloads never reveal option→misconception tags.

## Constraints

- Recommendation registration is split across stages: the `RecommendationSource` interface and the
  `progress.recommendation-sources` tag are created by **26 (stage 3)**. This handover (stage 2) ships
  `MisconceptionRecommendationSource` with `candidates()` only. Handover 26 then makes one additive edit to
  that file — adds `implements RecommendationSource` and a `recommend()` that maps candidates to
  `Recommendation` — and tags it. 25 does not register it anywhere.
- Detection is deterministic; AI may *suggest* matches only in 27/29 and must be confirmed by the matcher or catalogue slug.
- Services take `User`; no `request()`/`auth()`. Eloquent only.
