# Handover 42 — Advanced Assessment Types

**PRD:** `AnatoLab_Final_PRD.md` §12 (advanced assessment) · **Stage:** S8 ·
**Mode:** Parallel with 41, 43, 50 · **Branch:** `feat/f42-advanced-assessment`
**Depends on:** 20 (pathways), 23 (voice/STT), 26 (skill dimensions), 28 (PredictionService),
29 (TeachBackEvaluator), 35 (CompareService)
**Consumed by:** 41 (exam pass signal), 45 (class quizzes can include new types)

> Read first: `docs/handovers/final-prd-program.md` §2 rule 4, §4.11, §6 (this handover is
> the sole owner of `AssessmentService` grading and S8 owner of `AssessmentSessionService`) ·
> handover 07 delivery · handover 18 C2 (sessions).

## Objective

Add seven question types — **matching, trace_path, sequence, prediction, compare_explain,
voice_answer, teach_back** — on a grader registry, with partial credit, skill-dimension
measurement, quiz/exam renderers and admin authoring, without ever sending a key to the client.

## Already exists — do not rebuild

- `QuestionType` mcq|spatial|short_answer; `questions` (`metadata` rubric/hint,
  `correct_structure_id`, `status`, `generated_by_ai`), `question_options.is_correct`,
  `attempts` (`is_correct`, `answer_text`, `selected_*`, `assessment_session_id`, + 26's `confidence`).
- `AssessmentService` (grading branches), `ShortAnswerGrader`, `AssessmentSessionService`
  (start/answer/submit), practice feedback keys `wasCorrect`/`correctLabel`/`correctStructureId`.
- `questions.skill_dimension`, `SkillScoreService` (26); `PredictionService` (28);
  `TeachBackEvaluator` (29); `CompareService` (35); `AnatomyGraphService::pathway` (20);
  `useVoice` + `POST /api/v1/voice/transcribe` (23).
- Mission (§12 "mission") and simulation outcome (covered by `prediction`) — no new mission type here.

## Out of scope

| Item | Owner |
|---|---|
| Misconception recording rules | 25 (called, not changed) |
| Skill score maths | 26 |
| Teach-back/prediction evaluation logic | 29 / 28 (wrapped, not reimplemented) |
| Class-quiz assignment | 45 |

## Ownership (exclusive)

- `app/Services/Assessment/Graders/**` (`QuestionGrader`, `GraderRegistry`, `GradeResult`,
  `McqGrader`, `SpatialGrader`, `ShortAnswerQuestionGrader`, `MatchingGrader`, `SequenceGrader`,
  `TracePathGrader`, `PredictionGrader`, `CompareExplainGrader`, `VoiceAnswerGrader`, `TeachBackGrader`)
- `app/Services/Assessment/Payloads/**` (key-free client payload builders per type)
- migration `*_add_score_to_attempts_table.php`
- `app/Providers/AssessmentGradersServiceProvider.php`
- `resources/js/Components/Quiz/Types/**` (one renderer per new type), `resources/js/types/questionTypes.ts`
- `resources/js/Components/Admin/Questions/Types/**`
- `lang/{en,bn}/ui/assessment-types.json`
- tests: `tests/Feature/Assessment/Types/**`, `tests/Unit/Assessment/Graders/**`, `tests/Feature/Assessment/AnswerKeyLeakTest.php`, Vitest beside renderers, `tests/e2e/advanced-assessment.spec.ts`

## Additive edits to foreign files

- `app/Enums/QuestionType.php`: append the seven cases.
- `app/Services/Assessment/AssessmentService.php` — sole owner of grading: replace the type
  branches with `GraderRegistry::for($type)->grade(...)` (behaviour-preserving).
- `app/Services/Assessment/AssessmentSessionService.php` (S8 slot): accept new types in
  selection; store `attempts.score`; percent uses score.
- `RecordAttemptRequest`, `AnswerSessionRequest`: add `answer_payload` (array, validated per type).
- `StoreQuestionRequest`/`UpdateQuestionRequest`, `QuestionAdminController`, `AdminQuestionResource`: type-specific metadata.
- `Components/Quiz/QuestionCard.vue` and `Components/Exam/*` question host: dispatch to
  `Components/Quiz/Types/<Type>.vue` via a type → component map (additive).
- `app/Models/Attempt.php`: `score` fillable/cast.

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\AssessmentGradersServiceProvider::class`

## Contract published

```php
interface QuestionGrader {
    public function type(): QuestionType;
    public function grade(Question $q, AttemptData $d, User $u, string $locale): GradeResult;
    public function clientPayload(Question $q, string $locale): array;   // key-free
    public function reveal(Question $q, string $locale): array;           // post-answer only
}
final class GradeResult { bool $wasCorrect; float $score /*0..1*/; ?string $feedback; array $detail; list<int> $misconceptionIds; }
```

`attempts.score` decimal(4,3) null (null for legacy rows; legacy percent unchanged).
`is_correct` = `score >= 1.0` for full-credit types, `score >= config('assessment.pass_partial', 0.7)` for rubric types.

| Type | Server metadata (never sent) | Client payload | Answer payload | Skill dimension |
|---|---|---|---|---|
| matching | `pairs:[{left,right}]` | `left:[{id,label}]`, `right:[{id,label}]` both shuffled, ids opaque | `{matches:[{leftId,rightId}]}` | relational |
| sequence | `order:[itemKey]` | `items:[{id,label}]` shuffled | `{order:[id]}` | relational |
| trace_path | `pathway_slug` (steps from 20) | `organ`, `stepCount`, prompt | `{structureIds:[…]}` (clicked in viewer) | spatial |
| prediction | `prediction_slug` (28) | 28's key-free prompt | `{optionKey}` or `{text}` | application |
| compare_explain | `a_id`,`b_id`, `rubric{accepted[],required[]}` | two structure names + prompt | `{text}` | functional |
| voice_answer | short-answer rubric | prompt, `maxSeconds` | `{transcript, audioUsed: bool}` | vocabulary |
| teach_back | `teach_back_slug` (29) | prompt | `{text, inputMode}` | functional |

Partial credit: matching/sequence = correct positions ÷ total (sequence uses longest common
subsequence); trace_path = LCS with the pathway ÷ steps; rubric types = required concepts met ÷
required. Reveal (practice feedback / post-submit review only): correct pairs/order/path,
`correctLabel`, explanation — never in the question payload.

Misconceptions: graders return ids from 28/29 results or option links; the session service
forwards them to `MisconceptionService::record(..., MisconceptionSource::…)`.

## Phases

### Phase 1 — Grader registry refactor (behaviour-preserving, contract)
**Depends on:** —
**Tasks:** 1. `QuestionGrader`, `GraderRegistry` (tag `assessment.graders`), `GradeResult`.
2. Move mcq/spatial/short_answer branches into `McqGrader`, `SpatialGrader`,
`ShortAnswerQuestionGrader` verbatim. 3. `AssessmentService` delegates. 4. `attempts.score`
migration; existing graders set 1/0.
**Acceptance:** 1. **Every existing assessment/quiz/exam/mission test green, unmodified.**
2. No public method signature of `AssessmentService` changed. 3. Unknown type → explicit exception.
**Tests:** existing suite + registry unit test.
**Commit:** `refactor(assessment): grader registry with partial-credit score`

### Phase 2 — Matching and sequence
**Depends on:** P1.
**Tasks:** 1. Enum cases, graders, payload builders (opaque per-attempt ids, seeded shuffle).
2. `Types/Matching.vue` (click-to-pair + keyboard, drag optional), `Types/Sequence.vue`
(reorder with buttons + drag). 3. Admin authoring components.
**Acceptance:** 1. Payload contains no pair/order information (leak test). 2. Partial credit correct.
3. Keyboard-only completion possible.
**Tests:** grader unit tests, leak test, Vitest renderers.
**Commit:** `feat(assessment): matching and sequence questions`

### Phase 3 — Trace the path
**Depends on:** P1, 20.
**Tasks:** 1. `TracePathGrader` (resolves pathway steps server-side). 2. `Types/TracePath.vue`
mounting the organ viewer (`useAnatomyViewer`), collecting clicked structures, undo; after
reveal, uses `tracePath` (21 primitive) to animate the correct route.
**Acceptance:** 1. Steps never in payload. 2. LCS scoring verified. 3. Works on single-mesh organs via dots.
**Tests:** grader tests, Vitest with viewer mock.
**Commit:** `feat(assessment): trace-the-path questions`

### Phase 4 — Prediction and compare-and-explain
**Depends on:** P1, 28, 35.
**Tasks:** 1. `PredictionGrader` wraps `PredictionService::submit` (no duplicate key storage).
2. `CompareExplainGrader`: rubric via `ShortAnswerGrader` style matching (EN/BN), shows
`CompareService` summary in reveal. 3. Renderers.
**Acceptance:** 1. Prediction answer keys only in 28's tables. 2. Compare rubric partial credit. 3. Bangla rubric honoured.
**Tests:** grader tests incl. bn.
**Commit:** `feat(assessment): prediction and compare-and-explain questions`

### Phase 5 — Voice answer and teach-back
**Depends on:** P1, 23, 29.
**Tasks:** 1. `VoiceAnswerGrader` (transcript → short-answer rubric; empty transcript = 0 with
retry feedback). 2. `TeachBackGrader` wraps `TeachBackEvaluator` (offline deterministic path in
tests). 3. `Types/VoiceAnswer.vue` (hold-to-talk via `useVoice`, editable transcript,
typed fallback when recognition unsupported), `Types/TeachBack.vue`.
**Acceptance:** 1. No audio stored by default. 2. Typed fallback always available. 3. Teach-back
level maps to score (level/4).
**Tests:** grader tests with fake evaluator/STT; Vitest unsupported-browser path.
**Commit:** `feat(assessment): voice answer and teach-back questions`

### Phase 6 — Sessions, exams, measurement, admin
**Depends on:** P2–P5.
**Tasks:** 1. `AssessmentSessionService`: new types eligible in practice/exam selection,
score-weighted percent, per-type exam reveal in `Result.review`. 2. Default `skill_dimension`
per table above when null. 3. Admin question editor type picker + validation. 4. Seed ≥ 2
questions per new type for heart/lungs (`QuestionBankSeeder` is foreign — add
`AdvancedQuestionSeeder` and request its registry line).
**Acceptance:** 1. Exam with mixed types submits and certificates still issue. 2. Skill scores
update per dimension. 3. Admin can create each type; invalid metadata rejected.
**Tests:** session feature tests, admin feature tests.
**Commit:** `feat(assessment): advanced types in sessions, exams and admin`

### Phase 7 — Answer-key leak guard and e2e
**Tasks:** 1. `AnswerKeyLeakTest`: for every type, serialise quiz/session/exam payloads and
assert no metadata key, order, pair, pathway step or rubric term appears. 2. Playwright: exam
with one question of each type end to end; Bangla pass.
**Acceptance:** leak test covers all 10 types; e2e green.
**Commit:** `test(assessment): advanced type coverage and key-leak guard`

## Handover acceptance criteria

1. Seven new types gradeable server-side with partial credit.
2. Existing three types behave exactly as before.
3. No answer key reaches `resources/js/` payloads (automated guard).
4. Each type maps to a skill dimension; misconceptions forwarded.
5. Types usable in practice, exam and admin authoring, in both locales.

## Constraints

- Wrap 28/29/35/20 services; never duplicate their keys or logic.
- Invariant 4 naming: reveal uses `wasCorrect`, `correctLabel`, `correctStructureId`.
- Do not edit `GamificationService` (43) or `MisconceptionService` (25).
- Request `AdvancedQuestionSeeder` in `DatabaseSeeder` via the orchestrator.
