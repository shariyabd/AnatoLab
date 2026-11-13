# Handover 18 — Showcase Program

**Wave:** 10 (post F14–F17) · **Execution:** coordinated multi-agent run, three waves
**Goal:** take AnatoLab from "every lane works in isolation" to one coherent, showcase-ready
3D anatomy learning platform.

This document is the contract every agent in the run codes against. Where it disagrees
with an older handover, this one wins for the files it assigns. The invariants in
`CLAUDE.md` are unchanged and still binding.

---

## 1. Audit summary (2026-09-25, verified against code)

Baseline gates on a clean install: Pest 777 passed, Vitest 380 passed, PHPStan clean,
vue-tsc clean, `vite build` OK. The repo shipped without `vendor/`, `.env`, or a
macOS-compatible `node_modules`; those were restored locally (SQLite, `AI_PROVIDER=null`).

| Area | State found |
|---|---|
| 3D viewer | Solid, render-on-demand, ACES + PMREM + clearcoat. Rotate/zoom/pan/select/hover-chip/reset/auto-rotate/tweens work. Isolate, wireframe, cross-section, animation are *degraded* (single-mesh). No hide/show, no labels mode, no cross-section controls. P1 bugs: section/isolation/fade state leaks across organ switch; degraded notes never clear. |
| Models | 9 Tripo single-mesh GLBs (licence pending). Per-structure code path (F17 C) exists but no model uses it. |
| Explore | Three-column Atelier layout exists, but Key facts / tagline / Did-you-know / Medical importance never render (no data, prop never passed). No thumbnails. Mobile puts the model below long lists. |
| Learning | 7 lessons (heart/lungs/brain only). Knowledge-check step is a placeholder. |
| Assessment | Per-question attempts only. 17 questions, 3 organs. No session, no exam mode, timer, pass mark, results, history, certificates. Quiz auto-advances with no Next. |
| Missions / Simulations | Working, 2 each. |
| Progress | Mastery, recommendations, XP/levels/streaks, 6 achievements. No spaced repetition, no charts, locked badges hidden. |
| AI | Structure-aware tutor (ask/explain/hint) with RAG seam. Default provider `null` returns a placeholder string — the demo has no AI without a key. Personalisation stubs return `[]`. No AI quiz generation, no agents, no voice, no markdown, history wiped on selection change. |
| Proctoring | None. |
| UI | Atelier language stops at Explore; all other pages use cool legacy tokens. ~10 accent-button contrast failures. No shared Button/Card primitives. No mobile nav, no search. |

## 2. Architecture decisions

1. **Stay on Vue 3 + Inertia.** Nothing in the target experience is blocked by Vue; the
   viewer is framework-free by design (invariant 3). A React migration would discard 380
   passing frontend tests and a working integration layer for no capability gain.
2. **Real organ-level mesh interaction via a Body Atlas.** Every GLB *is* one organ's
   mesh. Loading all published organs into one scene, placed anatomically inside a
   translucent body shell, gives genuine mesh hover, select, hide/show, isolate-system and
   X-ray — honestly, with no fake per-structure claims. The organ viewer keeps dots for
   structures (single-mesh), gains labels mode, hide/show and cross-section controls.
3. **Assessment sessions** become a first-class entity (practice + exam modes) on top of
   the existing per-question `attempts` pipeline, so mastery, XP and achievements keep
   working unchanged.
4. **AI works offline.** When `AI_PROVIDER=null`, the tutor and agents answer from the
   curated database content (grounded composer), so the showcase never depends on a key.
   With `anthropic`/`openai` configured, the same agents use the real model.
5. **Agents are task-specialised services**, not a chat loop: Tutor (existing),
   Quizmaster (generates practice questions → review queue + a practice session),
   Study Coach (plan from mastery/weak areas), Examiner (post-exam debrief).
6. **Proctoring is client-side and consent-based**: fullscreen, visibility/blur, copy/paste,
   optional camera presence preview (never recorded, never uploaded). Events are logged
   server-side against the session and shown on the result.
7. **Sound is synthesised** with WebAudio (no audio assets, no licence exposure), muted
   by default under `prefers-reduced-motion`, global mute toggle.
8. **`types.ts` may grow additively** (new optional methods/events). No existing member
   changes shape. `FIT_SIZE` stays 3.8.

## 3. Shared registries — orchestrator only

No lane agent edits these; lanes report the lines they need and the orchestrator adds
them between waves:
`database/seeders/DatabaseSeeder.php`, `config/navigation.php`, `bootstrap/providers.php`,
`routes/web.php`, `routes/api.php`, `routes/features.php`, `.env`, `package.json`,
`composer.json`. Route files go in `routes/features/<lane>.php` (auto-loaded).

Lanes must not run `vite build`, `npm install`, `composer require`, or `migrate:fresh` on
the shared dev database. Tests (Pest on in-memory SQLite, Vitest) are safe to run.

## 4. Contracts

### C1 — Organ editorial + atlas placement (lane W1-CONTENT)

Migration adds to `organs`: `tagline` string null, `key_facts` json null
(`[{icon,label,value}]`), `did_you_know` text null, `medical_importance` text null,
`atlas_placement` json null. `thumbnail_path` already exists.

`atlas_placement` = `{ "position": [x,y,z], "size": number, "rotation": [x,y,z] }` in
**atlas space**: y up, body height 10 units, soles at y = −5, crown at y = +5; +x is the
patient's **left**; +z is anterior. `size` = the organ's largest dimension in atlas units
(the viewer scales the FIT_SIZE-normalised model by `size / 3.8`). `rotation` in radians.

`ExploreOrganResource` (the selected organ payload on the Explore page) gains
`editorial: OrganEditorial | null` exactly matching `resources/js/types/explore.ts`.
Library cards carry `thumbnailUrl` (already typed).

### C2 — Assessment sessions (W2-EXAM-BE ↔ W2-EXAM-FE ↔ W2-AI-BE)

Tables (lane W2-EXAM-BE): `assessment_sessions`, `exam_integrity_events`, `certificates`,
plus nullable `attempts.assessment_session_id`.

Service `App\Services\Assessment\AssessmentSessionService`:

```php
start(User $user, SessionOptions $options): AssessmentSession
startWithQuestions(User $user, array $questionIds, SessionOptions $options): AssessmentSession
answer(User $user, AssessmentSession $s, Question $q, AttemptData $d, bool $flagged = false): SessionAnswerResult
submit(User $user, AssessmentSession $s): SessionResult
recordIntegrityEvent(User $user, AssessmentSession $s, string $type, array $detail = []): void
history(User $user, int $limit = 20): Collection
```

`SessionOptions` (readonly DTO): `mode` (practice|exam), `scopeType`
(organ|system|mixed|ai), `scopeSlug` (?string), `questionCount` (5–40),
`difficulty` (?int 1–3), `timed` (bool), `proctored` (bool), `title` (?string).
Defaults: pass mark 70 %, exam mode 60 s per question, practice untimed.
Selection is server-side random, weighted toward the user's weak structures when
`scopeType=mixed`. Sessions may include `review`-status questions **only** when
`metadata.generated_for_user_id` equals the session's user (AI practice).

HTTP (all `auth`, JSON, camelCase keys, `{data: ...}` envelopes):

| Method | Path | Body → Response |
|---|---|---|
| GET | `/api/v1/assessments` | → history list `[{id,title,mode,status,percent,passed,submittedAt,questionCount}]` |
| POST | `/api/v1/assessments` | `{scope_type, scope_slug?, mode, question_count, difficulty?, timed, proctored}` → 201 `Session` |
| GET | `/api/v1/assessments/{id}` | → `Session` |
| POST | `/api/v1/assessments/{id}/answers` | `{question_id, selected_option_id?, selected_structure_id?, answer_text?, time_spent_ms, hint_used, flagged?}` → practice: `{recorded:true, feedback:{wasCorrect, correctLabel, correctStructureId?, explanation}}`; exam: `{recorded:true}` |
| POST | `/api/v1/assessments/{id}/submit` | → `Result` |
| GET | `/api/v1/assessments/{id}/result` | → `Result` (403 before submit) |
| POST | `/api/v1/assessments/{id}/integrity` | `{type, detail?}` → 204 |

`{id}` is the session's public UUID. Integrity `type` ∈ `tab_hidden, window_blur,
fullscreen_exit, copy_attempt, paste_attempt, context_menu, camera_denied, camera_lost,
devtools_suspected`.

`Session` = `{id, title, mode, status (in_progress|submitted|expired), passMark,
timeLimitSeconds|null, startedAt, expiresAt|null, remainingSeconds|null, proctored,
questions:[{id, type, question, difficulty, organSlug, options:[{id,label,value}]}],
organs:{[slug]: OrganDto}, answers:{[questionId]: {answered:true, flagged:bool}}}` —
**no correctness keys** (invariant 4). Practice feedback and the post-submit `Result`
reveal answers using the names `wasCorrect`, `correctLabel`, `correctStructureId`
(never `is_correct`, `correct_structure_id`, `correct_option_id`).

`Result` = `{id, title, mode, score, maxScore, percent, passed, passMark,
durationSeconds, byOrgan:[{slug,name,correct,total,percent}],
weakStructures:[{id,name,organSlug,missed}], integrity:{eventCount, byType:{}, flagged},
review:[{questionId, question, type, yourAnswer, correctLabel, wasCorrect, explanation}],
certificate:{code,url}|null}`.

Web pages: `/exams` (Exams/Index), `/exams/{id}` (Exams/Take), `/exams/{id}/result`
(Exams/Result), `/certificates/{code}` (Certificates/Show, public verification).
Passing an exam-mode session of ≥ 10 questions issues a certificate.

### C3 — AI agents (W2-AI-BE ↔ W2-AI-FE)

| Method | Path | Body → Response |
|---|---|---|
| POST | `/api/v1/ai/practice` | `{organ_slug, structure_id?, count?}` → `{data:{sessionId, generated, source: "ai"\|"offline"}}` |
| POST | `/api/v1/ai/study-plan` | `{}` → `{data:{summary, focusAreas:[{organSlug, structureId?, name, reason, masteryPercent}], steps:[{kind, title, detail, href}]}}` |
| POST | `/api/v1/assessments/{id}/debrief` | `{}` → `{data:{summary, strengths:[], focus:[], nextSteps:[{title,href}]}}` |
| GET | `/api/v1/ai/agents` | → `[{key, name, role, description}]` |

Existing tutor endpoints keep their shape; `hint` gains optional `question_id`
(stem only reaches the prompt — never the key). Tutor replies may contain light Markdown
(`**bold**`, lists, line breaks); the frontend renders it safely without `v-html` of raw
model output.

### C4 — Flashcards / spaced repetition (W2-PROGRESS)

Table `flashcard_cards` (user, structure, ease, interval_days, repetitions, lapses,
due_at, last_reviewed_at; unique user+structure). SM-2 scheduling.
`GET /api/v1/flashcards/due?limit=` → `[{id, dueAt, structure:{id,name,taTerm,description,function}, organ:OrganDto}]`
(organ once per organ is fine), `POST /api/v1/flashcards` `{structure_id}`,
`POST /api/v1/flashcards/{id}/review` `{grade: again|hard|good|easy}`,
`POST /api/v1/flashcards/from-weak-areas` → adds up to 10 weakest structures.
`GET /api/v1/flashcards/stats` → `{due, total, reviewedToday}`. Page `/review`.

### C5 — Viewer additions (W1-VIEWER), additive to `types.ts`

`setLabelsVisible(visible: boolean)`, `setStructureVisible(id, visible)`,
`getHiddenStructures()`, `setCrossSection(enabled, {axis:'x'|'y'|'z', offset:-1..1})`
(normalised offset), `focusStructure` returns `Promise<void>`. Dots behind the section
plane hide. New event `'view:changed'` optional. All existing members unchanged.

### C6 — Body Atlas (W1-ATLAS-LIB ↔ W2-ATLAS-PAGE)

`resources/js/anatomy/atlas/BodyAtlasViewer.ts`, framework-free, own `index.ts`:

```ts
new BodyAtlasViewer(container: HTMLElement, options?: {reducedMotion?, lowPower?})
loadAtlas(organs: AtlasOrganDto[]): Promise<void>   // AtlasOrganDto = {id, slug, name, system:{slug,name,color}, modelUrl, accentColor, placement:{position,size,rotation}}
selectOrgan(slug|null), hoverOrgan(slug|null), setOrganVisible(slug, bool),
isolateSystem(systemSlug|null), setBodyOpacity(0..1), setXray(bool),
focusOrgan(slug): Promise<void>, resetView(), setAutoRotate(bool),
on('organ:selected'|'organ:hovered'|'load:progress'|'load:failed'|'ready', fn): Unsubscribe
dispose()
```

Mesh raycast picking per organ, hover emissive lift + cursor chip, render-on-demand,
procedural translucent body shell (no external asset). Bridge composable
`resources/js/composables/useBodyAtlas.ts` (W2-ATLAS-PAGE).

### C7 — Frontend foundation (W1-UI)

`resources/js/Components/Ui/*`: `UiButton` (variant primary|secondary|ghost|danger|soft,
size sm|md|lg, `href` renders an Inertia Link, `loading`, `icon`), `UiCard`, `UiBadge`
(tone neutral|accent|success|warning|danger|info), `UiInput`, `UiSelect`, `UiTextarea`,
`UiSwitch`, `UiSegmented`, `UiTabs`, `UiModal`, `UiSkeleton`, `UiEmptyState`,
`UiProgressRing`, `UiStat`, `UiPageHeader`, `UiTooltip`. All token-driven, AA contrast.
`resources/js/lib/sound.ts` (`playCue(name)`, `setMuted`, `isMuted`) + `useSound`.
`Atelier/Icon.vue` gains a broad icon set up front (lanes in wave 2 do not edit it —
use an existing name or inline an SVG).

## 5. Waves and lanes

```
WAVE 1 (parallel)  W1-UI · W1-VIEWER · W1-ATLAS-LIB · W1-CONTENT · W1-THUMBS · W1-BANK-A · W1-BANK-B
        ↓ orchestrator: registries, seed, gates
WAVE 2 (parallel)  W2-EXAM-BE · W2-EXAM-FE · W2-AI-BE · W2-AI-FE · W2-PROGRESS · W2-EXPLORE
                   · W2-ATLAS-PAGE · W2-PAGES-A · W2-PAGES-B
                   then W2-AI-GLUE (after EXAM-BE + AI-BE) and W2-EXAM-INTEGRATE (after BE + FE)
        ↓ orchestrator: registries, nav, seed, full gates
WAVE 3             route-by-route verification (Playwright) · review lenses · fix loop · final gates
```

| Lane | Owns (exclusive) | Depends on |
|---|---|---|
| W1-UI | `Components/Ui/**`, `Components/Shell/**`, `Components/Atelier/**`, `Layouts/**`, `resources/css/**`, `resources/js/lib/**`, `composables/useSound.ts`, `app.ts`, `routes/features/search.php`, `app/**/Search*` | — |
| W1-VIEWER | `resources/js/anatomy/**` except `atlas/`, `composables/useAnatomyViewer*` | — |
| W1-ATLAS-LIB | `resources/js/anatomy/atlas/**` | — |
| W1-CONTENT | new organ migration, `OrganEditorialSeeder`, Explore/Anatomy Resources, `Organ` model | — |
| W1-THUMBS | `scripts/render-thumbnails.mjs`, `public/images/organs/**` | — |
| W1-BANK-A | `QuestionBankSeeder`, `OrganMissionSeeder` (+ data files under `database/seeders/data/assessment/`) | — |
| W1-BANK-B | `OrganLessonSeeder`, `KnowledgeCorpusSeeder`, `database/seeders/data/{lessons,knowledge}/` | — |
| W2-EXAM-BE | assessment session backend, `routes/features/exams.php` | W1 |
| W2-EXAM-FE | `Pages/Exams/**`, `Pages/Certificates/**`, `Components/Exam/**`, `composables/useExam*`, `useProctoring*`, `types/exams.ts` | W1, C2 |
| W2-AI-BE | `app/Services/AI/**`, AI controllers/requests/resources, `app/Infrastructure/AI/**`, `routes/features/ai.php` | W1 |
| W2-AI-FE | `Pages/Tutor/**`, `Components/Tutor/**`, `Components/Coach/**`, `composables/useTutor*`, `useVoice*`, `useStudyPlan*`, `types/tutor.ts` | W1, C3 |
| W2-PROGRESS | flashcards backend + `Pages/Review/**`, `Components/Flashcards/**`, `Pages/Dashboard.vue`, `Components/Progress/**`, `app/Services/Progress/**`, new achievements seeder | W1 |
| W2-EXPLORE | `Pages/Explore.vue`, `Components/Explore/**`, `Components/Anatomy/**` | W1 |
| W2-ATLAS-PAGE | `Pages/Atlas.vue`, `Components/Atlas/**`, `composables/useBodyAtlas.ts`, Atlas controller/service/resource, `routes/features/atlas.php` | W1, C6 |
| W2-PAGES-A | `Pages/Home.vue`, `Pages/Auth/**`, `Pages/Error.vue`, `Pages/Simulations/**`, `Components/Simulations/**`, `Pages/Attribution.vue`, `Pages/Admin/**`, `Components/Admin/**` | W1 |
| W2-PAGES-B | `Pages/Lessons/**`, `Components/Lessons/**`, `Pages/Quiz/**`, `Components/Quiz/**`, `Pages/Missions/**`, `Components/Missions/**`, `composables/useQuiz*`, `useMission*`, `useLessonProgress*` | W1 |

Every lane: targeted tests for what it touched (Pest `--filter`, Vitest by path), then
report files changed, tests run with results, registry lines needed, and known gaps.
