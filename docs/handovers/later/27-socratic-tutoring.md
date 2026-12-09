# Handover 27 — Socratic Tutoring

**PRD:** Final PRD 5.6 (Socratic Questioning)
· **Stage:** S4 · **Mode:** Parallel with 28, 38, 48 · **Branch:** `feat/f27-socratic-tutoring`

**Depends on:** 20 (pathways/relations for offline questions), 21 (fragments, actions), 24 (mode), 25 (misconception recording)
**Consumed by:** 41 (journey "understand" evidence), 46 (class analytics via learning events)

> Read first: `docs/handovers/final-prd-program.md` (§4.8, §6) · `CLAUDE.md` invariants 1, 4, 7 ·
> handover 08 delivery (tutor, conversations) · handovers 20, 21, 25

## Objective

The tutor **sometimes** answers with a question ("What do you think happens after the
blood leaves the right ventricle?"), evaluates the learner's reply, and continues teaching:
up to **3 guiding questions**, then a reveal with explanation. Works fully offline from the
anatomy graph; with an LLM it phrases questions and evaluates free text, but outcomes are
always checked against server-held expectations.

## Already exists — do not rebuild

- `AITutorService::respond`, `TutorTask` ask|explain|hint, `conversations` / `conversation_messages`
  (`ConversationHistory`), `TutorPanel.vue` with conversation id.
- `structure_relations` `flows_into` (heart flow, airway) and handover 20 pathways.
- 21: `PromptFragment` registry, `TutorAction` (Socratic turns may focus/highlight).
- 25: `MisconceptionMatcher::match`, `MisconceptionService::record`.
- 24: `LearningModeResolver` (explorer gets gentler, fewer questions).

## Out of scope

- Prediction before animations/simulations → **28**. Explain-it-back evaluation → **29**.
- Health questions are never Socratic (safety) — routed normally (37 owns safety).

## Ownership (exclusive)

- Migration `*_create_socratic_threads_table.php`; `app/Models/SocraticThread.php`
- `app/Enums/SocraticTurnKind.php`, `SocraticOutcome.php`, `SocraticStatus.php`
- `app/Services/AI/Socratic/**` — `SocraticTutorService`, `SocraticPolicy`, `SocraticQuestionPlanner`,
  `OfflineSocraticPlanner`, `SocraticAnswerEvaluator` (deterministic), `AiSocraticEvaluator`, `SocraticTurn`, `SocraticStep`
- `app/Services/AI/Prompt/Fragments/SocraticFragment.php`
- `app/Providers/SocraticServiceProvider.php`
- `app/Http/Controllers/Api/V1/SocraticController.php`, `app/Http/Requests/AI/{StartSocraticRequest,SocraticReplyRequest}.php`, `app/Http/Resources/AI/SocraticTurnResource.php`
- `routes/features/socratic.php`
- `resources/js/Components/Tutor/SocraticTurn.vue`, `resources/js/composables/useSocratic.ts`, `resources/js/types/socratic.ts`
- `lang/{en,bn}/ui/socratic.json`
- Tests: `tests/Feature/AI/Socratic*Test.php`, `tests/Unit/AI/Socratic/**`, `resources/js/Components/Tutor/SocraticTurn.test.ts`, `tests/e2e/socratic.spec.ts`

## Additive edits to foreign files (§6 permits 27 in S4)

- `resources/js/Components/Tutor/TutorPanel.vue` — "Socratic mode" toggle (persisted in localStorage), render `SocraticTurn` messages, route replies to `useSocratic` while a thread is open, "Just tell me" escape button.

No edits to `AITutorService.php` (S1–S3 only); Socratic is its own service and endpoints.

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\SocraticServiceProvider::class` (tags `SocraticFragment`).
- `LearningEventType`: `socratic_answered` (pre-allocated).
- No seeder/nav/dependency lines.

## Contract published

### Table

`socratic_threads`: `id`, `uuid` unique, `user_id` fk cascade, `conversation_id` fk null, `organ_id` fk,
`structure_id` fk null, `topic` string (pathway slug or `relation:<structureId>` or free topic),
`state` json (**server-only**: planned steps with `expected` keys, step index, attempts), `status` string(12)
(`open|revealed|abandoned`), `questions_asked` tinyint, timestamps. Index (`user_id`,`status`).

### Enums

`SocraticTurnKind`: question | feedback | reveal. `SocraticOutcome`: correct | partial | incorrect.

### Services

```php
final class SocraticPolicy { public function shouldAsk(User $u, TutorTask $task, ?string $intent, string $question, string $locale): bool; }
// sometimes: explain/ask with intents function|connections|free about flow/sequence; never for hints, health intents, what_is,
// or when the user disabled it; explorer max 2 questions; at most one Socratic thread per 3 tutor turns.
final class SocraticTutorService {
    public function start(User $u, Organ $o, ?AnatomicalStructure $s, string $topic, string $locale): SocraticTurn;
    public function reply(User $u, SocraticThread $t, string $answer, string $locale): SocraticTurn;
    public function reveal(User $u, SocraticThread $t, string $locale): SocraticTurn;
}
final readonly class SocraticTurn { public function __construct(public string $threadId, public SocraticTurnKind $kind, public string $text,
    public ?SocraticOutcome $outcome, public array $actions /* list<TutorAction> */, public bool $done) {} }
```

Planning: `OfflineSocraticPlanner` builds steps from pathway steps / `flows_into` chains
("Blood leaves the right ventricle. Where does it go next?" expected = next structure + aliases);
`SocraticQuestionPlanner` (LLM) may only **rephrase** planned steps — expectations stay server-side.
Evaluation: `SocraticAnswerEvaluator` matches expected names/aliases (EN + BN, fuzzy ≤ 1 edit per 6 chars);
`AiSocraticEvaluator` may upgrade `incorrect`→`partial` only with a quoted span that contains an expected alias.
Every incorrect answer runs `MisconceptionMatcher`; matches are recorded with source `socratic`.

### HTTP

| Method | Path | Name | Body → Response |
|---|---|---|---|
| POST | `/api/v1/ai/socratic` | `api.v1.ai.socratic.start` | `{organ_slug, structure_id?, topic?, question?}` → `{data:{threadId, kind:"question", text, actions:[], done:false}}`, or `409 {data:{socratic:false}}` when `SocraticPolicy` declines |
| POST | `/api/v1/ai/socratic/{thread}/reply` | `api.v1.ai.socratic.reply` | `{answer ≤ 500}` → `{data:{threadId, kind, text, outcome, actions, done}}` |
| POST | `/api/v1/ai/socratic/{thread}/reveal` | `api.v1.ai.socratic.reveal` | `{}` → `{data:{…kind:"reveal", done:true}}` |

`{thread}` = uuid, owner-only (policy). Responses never include `expected` values before the reveal.
Rate limited with the existing `ai-tutor` limiter.

---

## Phases

### Phase 1 — Contract: schema, enums, DTOs, policy

**Tasks:** migration/model/enums, `SocraticTurn`, `SocraticPolicy` (pure, unit-tested), `resources/js/types/socratic.ts`.
**Depends on:** 20, 21, 24, 25 merged.
**Acceptance criteria:** 1. Policy table test covers every rule above. 2. Thread state cast to array; hidden from serialisation.
**Tests:** Pest unit policy; model test asserting `state` hidden.
**Commit:** `feat(tutor): socratic thread schema and policy`

### Phase 2 — Offline planner + deterministic evaluator

**Tasks:** `OfflineSocraticPlanner` (pathway / flows_into, max 3 steps), `SocraticAnswerEvaluator` (EN/BN aliases from structure names, `ta_term`, translations), `SocraticTutorService` start/reply/reveal with offline path; actions: focus current step's structure, highlight expected only **after** answering.
**Depends on:** Phase 1.
**Acceptance criteria:** 1. Heart RV thread: "pulmonary artery"/"pulmonary trunk"/BN equivalent ⇒ correct. 2. After 3 questions or 2 consecutive incorrect ⇒ reveal with explanation. 3. Incorrect "aorta" ⇒ feedback, not reveal, on first miss.
**Tests:** Pest unit planner/evaluator tables; feature with `AI_PROVIDER=null`.
**Commit:** `feat(tutor): offline socratic questions and evaluation`

### Phase 3 — LLM rephrasing, AI evaluation, misconceptions

**Tasks:** `SocraticQuestionPlanner` (rephrase only, length-limited, validated by existing `AIResponseValidator` via service call), `AiSocraticEvaluator` (JSON verdict, cross-checked), misconception recording, `SocraticFragment` (registry), `socratic_answered` event.
**Depends on:** Phase 2.
**Acceptance criteria:** 1. A provider verdict "correct" without an expected alias is downgraded. 2. "all arteries carry oxygenated blood" in a reply records `all-arteries-oxygenated`. 3. Provider failure falls back to offline.
**Tests:** Pest with fake provider (hostile verdicts), misconception recording.
**Commit:** `feat(tutor): ai-phrased socratic turns with server-checked answers`

### Phase 4 — API

**Tasks:** requests, controller, resource, policy (owner-only), routes, rate limiting.
**Depends on:** Phase 3.
**Acceptance criteria:** 1. Other users' threads ⇒ 404. 2. Reply to a revealed thread ⇒ 409. 3. No `expected` key in any pre-reveal payload (asserted recursively).
**Tests:** Pest feature.
**Commit:** `feat(tutor): socratic API`

### Phase 5 — Tutor panel integration

**Tasks:** `useSocratic.ts`, `SocraticTurn.vue` (question bubble, answer box, outcome badge, "Just tell me"), TutorPanel toggle + routing. Trigger: when the toggle is on, the panel sends the question to `api.v1.ai.socratic.start` with `question`; the server runs `SocraticPolicy::shouldAsk` and either opens a thread or answers `409 {data:{socratic:false}}`, in which case the panel falls back to the normal `tutor.ask` call. The policy stays server-side only. Returned actions run via 21's runner.
**Depends on:** Phase 4.
**Acceptance criteria:** 1. With Socratic mode on, "how does blood travel through the heart?" starts a thread. 2. "Just tell me" reveals immediately. 3. Works en + bn; keyboard accessible.
**Tests:** Vitest component + composable; Playwright `socratic.spec.ts` (offline provider): three-turn thread to reveal.
**Commit:** `feat(tutor): socratic mode in the tutor panel`

## Handover acceptance criteria

1. Tutor can teach by questioning: ≤ 3 questions, evaluation, continuation, reveal.
2. Fully functional offline from graph data; LLM only rephrases and suggests verdicts.
3. Misconceptions surfaced during Socratic turns are recorded via 25.
4. No expected answers reach the client before reveal; `AITutorService.php` and `PromptBuilder.php` untouched.

## Constraints

- Invariant 4 applies to expected answers exactly like answer keys.
- Socratic never applies to health, emergency or hint flows.
- Services take `User` + `string $locale`; no `request()`/`auth()`.
- Bilingual EN + BN for questions, feedback and aliases.
