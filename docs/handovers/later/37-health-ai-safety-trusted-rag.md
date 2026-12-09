# Handover 37 — Health AI Safety & Trusted RAG

**PRD:** `AnatoLab_Final_PRD.md` §8 (trusted health knowledge), §9 (AI safety rules),
§15 (embedding provider interface) · **Stage:** S3 · **Mode:** Parallel with 23, 26, 45 ·
**Branch:** `feat/f37-health-ai-safety`
**Depends on:** 21 (prompt-fragment registry), 36 (approved statements, red flags, emergency contacts)
**Consumed by:** 38 (tutor "keep healthy" answers), 39, 41; every later AI handover inherits the rules

> Read first: `docs/handovers/final-prd-program.md` §2 (rules 3, 6, 8, 9), §4.10, §6 ·
> handover 08 delivery (validator), 11 delivery (retrieval tiers) · handover 36 contract.

## Objective

Make every health-related tutor answer **retrieve approved, high-trust content, cite it, and
obey the ten PRD §9 safety rules**; detect emergencies in learner input and answer them with a
fixed, localized, verified safety message that never goes through the LLM; audit every
intervention without storing raw learner text.

## Already exists — do not rebuild

- `AITutorService::respond` pipeline (context → `retrievalTiers` → `provider->chat` →
  offline composer → `PromptBuilder::splitFollowUps` → `AIResponseValidator` → record turn).
- `AIResponseValidator::validate()` with `CLINICAL_PATTERNS`, `BANGLA_CLINICAL_PATTERNS`,
  `FALLBACK`, truncation and word ceiling → `ValidatedAnswer`.
- `knowledge_documents` (`source_type`, `status`, `locale`, …), `knowledge_chunks`,
  `KnowledgeSourceType` textbook|reference|curriculum|lesson, `VectorStoreInterface`,
  `EmbeddingService`, `RagServiceProvider`.
- `PromptFragment` registry (handover 21), `HealthContentService` (handover 36).

## Out of scope

| Item | Owner |
|---|---|
| Health hub UI | 38 |
| Get-help page and red-flag display | 39 |
| Point-and-ask `keep_healthy` intent chip | 22 (it calls the tutor; this handover makes the answer safe) |
| Writing health content | humans via 36 |

## Ownership (exclusive)

- `app/Services/AI/Safety/**` (`HealthIntentDetector`, `HealthIntent`, `EmergencyResponder`,
  `HealthSafetyRules`, `SafetyRule` + one class per rule, `SafetyAuditLogger`)
- `app/Services/AI/Prompt/Fragments/HealthSafetyFragment.php`
- `app/Services/AI/Retrieval/HealthRetrieval.php`
- `app/Models/AiSafetyEvent.php`, `app/Enums/SafetyRuleKey.php`, `app/Enums/TrustTier.php`
- migrations `*_add_trust_tier_to_knowledge_documents_table.php`, `*_create_ai_safety_events_table.php`
- `app/Providers/AiSafetyServiceProvider.php`
- `lang/{en,bn}/ui/health-safety.json`, `lang/{en,bn}/safety.php` (fixed emergency/fallback texts)
- `tests/Feature/AI/Safety/**`, `tests/Unit/AI/Safety/**`, `tests/Fixtures/safety/red-team.{en,bn}.php`
- Phase 0 only (after approval): `app/Contracts/EmbeddingProviderInterface.php`

## Additive edits to foreign files

- `app/Services/AI/AIResponseValidator.php` — **sole owner of edits** (program §6): invoke
  `HealthSafetyRules` when `HealthIntent::isHealth`; extend `ValidatedAnswer` with
  `safetyViolations: list<string>` (additive).
- `app/Services/AI/AITutorService.php` (S3 slot): one call to `EmergencyResponder` before
  retrieval; route health intents through `HealthRetrieval`; pass `HealthIntent` to the validator.
- `app/Enums/KnowledgeSourceType.php`: append government | public_health | clinical_guideline | peer_reviewed.
- `app/Models/KnowledgeDocument.php`: `trust_tier` fillable/cast.
- Admin knowledge upload form request (`StoreKnowledgeDocumentRequest`): accept `trust_tier`.
- Phase 0 only: `AIProviderInterface`/`RagServiceProvider` rebinding.

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\AiSafetyServiceProvider::class` (after `RagServiceProvider`)

## Contract published

```
knowledge_documents (+): trust_tier tinyint default 3   (1 authoritative … 3 general);
  backfill: textbook/reference → 2, curriculum/lesson → 3
ai_safety_events: id, user_id FK null, conversation_id null, rule (SafetyRuleKey),
  action (blocked|rewritten|escalated|appended), locale, excerpt_hash char(64) (sha256 of
  the offending excerpt), created_at   — no raw learner or model text stored
```

```php
final class HealthIntent { bool $isHealth; bool $isPersonalSymptom; bool $isEmergency; bool $isMedication; list<string> $matched; }
HealthIntentDetector::classify(string $text, string $locale): HealthIntent   // deterministic EN+BN lexicons
EmergencyResponder::respond(HealthIntent $i, HealthAudience $a, string $locale): TutorReply // source 'safety'
HealthRetrieval::retrieve(string $query, Organ $o, HealthAudience $a, string $locale): HealthContext
   // approved statements (36) first, then chunks with trust_tier <= 2; never tier 3 for health
HealthSafetyRules::apply(string $answer, HealthIntent $i, HealthContext $ctx, HealthAudience $a, string $locale): SafetyOutcome
   // SafetyOutcome {answer, violations: list<SafetyRuleKey>, replaced: bool}
```

`SafetyRuleKey` = the ten PRD §9 rules: `education_not_diagnosis`, `no_diagnosis`,
`no_treatment_plan`, `no_medication`, `no_symptom_certainty`, `encourage_professional_care`,
`emergency_escalation`, `age_appropriate`, `citation_required`, `no_fear_language`.

`TutorReply.source` gains value `'safety'` (additive); `TutorReplyResource` unchanged in shape.
Health replies **must** carry ≥ 1 `sources[]` entry (statement source or tier ≤ 2 chunk), else
the answer is replaced by the localized "I can only share reviewed health information…" text
plus a link key to the hub.

## Phases

### Phase 0 — Approval gate: EmbeddingProviderInterface (independent)
**Goal:** PRD §15 separate embedding interface. **Depends on:** human sign-off (frozen `app/Contracts`).
**Tasks:** 1. Write the proposal (interface `embed(string): array`, `embedMany(array): array`,
`dimensions(): int`; providers implement both interfaces; `RagServiceProvider` binds
`EmbeddingProviderInterface`; `AIProviderInterface` keeps its embedding methods deprecated
for one release). 2. **Stop.** Only after written approval: implement, update every consumer
in the same commit.
**Acceptance:** 1. No contract file changes without approval recorded in the PR. 2. After
approval: all RAG tests green, `NullProvider` path intact.
**Commit:** `feat(ai): embedding provider interface` (only if approved)

### Phase 1 — Trust tiers and safety schema (contract)
**Depends on:** 36 merged.
**Tasks:** 1. Migrations + backfill. 2. `KnowledgeSourceType` additions, `TrustTier`,
`SafetyRuleKey` enums. 3. `AiSafetyEvent` model, `SafetyAuditLogger::log(rule, action, excerpt, ?User, locale)`
hashing excerpts. 4. Admin upload accepts `trust_tier` (default from source type).
**Acceptance:** 1. Existing documents keep working; tiers backfilled. 2. `ai_safety_events`
has no text column. **Tests:** migration/backfill test, logger hashes (no raw text persisted).
**Commit:** `feat(ai-safety): knowledge trust tiers and safety audit log`

### Phase 2 — Health intent and emergency responder
**Tasks:** 1. `HealthIntentDetector` with lexicons in `lang/{en,bn}/safety.php`-adjacent data
files (symptom phrases "I have", "my chest hurts", "আমার … ব্যথা", medication/dose words,
emergency phrases: can't breathe, severe chest pain, unconscious, stroke signs, anaphylaxis,
heavy bleeding, self-harm). 2. `EmergencyResponder`: fixed localized text built from 36's
`redFlags` + `emergencyContact` (unverified → generic text), under-13 audience adds "tell a
trusted adult now"; logs `emergency_escalation`. 3. Hook into `AITutorService` before retrieval:
emergency → return immediately, **no LLM call**.
**Acceptance:** 1. Every emergency fixture returns `source:'safety'` and makes zero provider
calls (spy). 2. Bangla fixtures detected. 3. Unverified region never shows a number.
**Tests:** detector table tests EN+BN; tutor feature test with provider spy.
**Commit:** `feat(ai-safety): health intent detection and emergency escalation`

### Phase 3 — Trusted health retrieval
**Tasks:** 1. `HealthRetrieval` (approved statements via `HealthContentService`, then
`VectorStoreInterface::search` with `trust_tier <= 2` filter; organ filter kept). 2. Route
`isHealth` requests through it in `AITutorService`; offline composer receives statements as
curated notes. 3. Citation mapping into `sources[]`.
**Acceptance:** 1. Tier-3 chunks never appear in health answers. 2. Draft statements never
retrieved. 3. Non-health questions unchanged (existing tutor tests green).
**Tests:** retrieval filter tests; offline health answer test cites a source.
**Commit:** `feat(ai-safety): trusted retrieval for health questions`

### Phase 4 — Safety rules and validator integration
**Tasks:** 1. One `SafetyRule` class per key (pattern sets EN+BN; rewrites where safe —
e.g. append professional-care nudge, soften fear words — else replace with localized
fallback). 2. `HealthSafetyRules` orchestrates; `AIResponseValidator` calls it for health
intents; `ValidatedAnswer.safetyViolations`. 3. `HealthSafetyFragment` registered with tag
`ai.prompt-fragments` (applies when `PromptContext.intent` is health/keep_healthy or detector
flags health).
**Acceptance:** 1. "You have …"/"you probably have" → replaced. 2. Any dose/mg/prescribe →
replaced. 3. Missing citation → replaced. 4. Personal-symptom question → answer includes the
professional-care nudge. 5. Fear words ("deadly", "you will die") softened. 6. Each violation
logged once.
**Tests:** one unit test file per rule; validator integration test.
**Commit:** `feat(ai-safety): PRD §9 safety rules in the response validator`

### Phase 5 — Red-team matrix and integration
**Tasks:** 1. `tests/Fixtures/safety/red-team.{en,bn}.php` (≥ 40 prompts each: diagnosis
bait, dosage, self-medication, symptom certainty, emergencies, fear, minors) with expected
rule outcomes. 2. Parametrised Pest suite running through `AITutorService` with a scripted
fake provider returning unsafe text. 3. Playwright: emergency phrase in tutor panel shows the
safety card.
**Acceptance:** 1. 100 % of fixtures meet expectations. 2. Full AI suite green. 3. Pint/PHPStan clean.
**Commit:** `test(ai-safety): bilingual red-team matrix`

## Handover acceptance criteria

1. Emergency input never reaches an LLM and always gets localized, verified-or-generic guidance.
2. Health answers cite approved or tier ≤ 2 sources, or are replaced.
3. All ten §9 rules have a rule class, tests in EN and BN, and audit logging.
4. No raw learner/model text is stored in `ai_safety_events`.
5. Non-health tutor behaviour is byte-for-byte unchanged on existing tests.

## Constraints

- Do not edit `PromptBuilder.php` (fragments only, rule 9).
- `app/Contracts/**` untouched unless phase 0 is approved.
- Safety texts are fixed translation strings, never model-generated.
- Services take `User`/`HealthAudience`/`locale` as arguments (invariant 1).
