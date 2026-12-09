# Handover 49 — Live Classroom

**PRD:** `AnatoLab_Final_PRD.md` §10 (live classroom anatomy, shared 3D scene, teacher annotations,
live questions, class quizzes), §11 (teacher controls) · **Stage:** S7 · **Mode:** Parallel with 34, 35
**Branch:** `feat/f49-live-classroom`
**Depends on:** 44, 45, 48 (and 46's weak-topics API, read-only) · **Consumed by:** 50 (it reuses the annotation components)

> Read first: `docs/handovers/final-prd-program.md` (binding) · handover 48 (sessions, `SceneState`, authority)
> · handover 47 (channels, whispers) · handover 44 privacy rules · `CLAUDE.md` invariant 4

## Objective

A teacher runs a **live anatomy lesson**:

- Everyone in the class sees the teacher's scene. The teacher controls **follow-me** (lock or release
  students' cameras) and can **spotlight** a student's view.
- The teacher points and pins **annotations** on structures.
- The teacher pushes **live questions**. Answers are graded server-side, and the tally updates live
  without revealing the key until the teacher reveals it.
- The teacher can run a whole **class quiz** live.

## Already exists — do not rebuild

- From 48: `shared_sessions` (kind classroom), `SharedSessionService`, `SharedSceneSync`, `useSharedScene`,
  `SceneState`, leader authority and the presence channel `shared-session.{uuid}`.
- From 44: classrooms, members, `teacher` middleware, `ClassroomPolicy` and `view-student-learning`.
- From 45: assignments, and class quiz question sets (`settings.questionIds`).
- From 46: `GET /api/v1/teach/classes/{classroom}/weak-topics`, used to suggest questions.
- From F07: `questions`, `question_options`, `AssessmentService` grading per type, and `ShortAnswerGrader`.
- `AnatomyViewer.getStructureScreenPosition`, which places pins.

## Out of scope

| Item | Owner |
|---|---|
| Peer sessions, co-op challenges and voice | 50 |
| New question types | 42 (live questions support whatever `QuestionType`s exist) |
| Changing assessment grading | 42 |

## Ownership (exclusive)

- Migrations `*_create_live_classroom_tables`
- `app/Models/{SessionAnnotation,LiveQuestion,LiveAnswer}.php`, `app/Enums/{AnnotationKind,LiveQuestionStatus}.php`
- `app/Services/Live/**` (`LiveClassroomService`, `AnnotationService`, `LiveQuestionService`, `LiveTally` DTO)
- `app/Events/Live/**` (`FollowModeChanged`, `SpotlightChanged`, `AnnotationAdded`, `AnnotationRemoved`,
  `LiveQuestionOpened`, `LiveTallyUpdated`, `LiveQuestionRevealed`, `LiveQuestionClosed`)
- `app/Http/Controllers/Teach/LiveController.php`, `app/Http/Controllers/Web/LiveJoinController.php`,
  `app/Http/Controllers/Api/V1/Live/**`, `app/Http/Requests/Live/**`, `app/Http/Resources/Live/**`
- `app/Providers/LiveClassroomServiceProvider.php`, `routes/features/live.php`
- `resources/js/Pages/Teach/Live/**`, `resources/js/Pages/Live/**`
- `resources/js/Components/Live/**` (incl. **reusable** `Annotations/AnnotationLayer.vue`, `Annotations/PointerCursor.vue`,
  `Annotations/PinEditor.vue`, which 50 imports without editing)
- `resources/js/composables/{useLiveClassroom,useAnnotations,useLiveQuestion}.ts`, `resources/js/types/live.ts`
- `lang/{en,bn}/ui/live.json`

## Additive edits to foreign files

- `resources/js/Pages/Teach/Classes/Show.vue` (44): one "Start live session" button.
- `resources/js/Pages/Assignments/Index.vue` (45): one "Join live session" banner, shown when the student's class has an open session.

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\LiveClassroomServiceProvider::class`
- `config/navigation.php`: none. Entry is through the class page and the student banner.

## Contract published

**Tables**

- `session_annotations`: `id, shared_session_id, author_id, kind (AnnotationKind: pin|note), structure_id (null),
  anchor (json [x,y,z] in FIT space, null), text (≤ 280), color, created_at, deleted_at`. Pointers are **not** persisted.
- `live_questions`: `id, shared_session_id, question_id (FK questions), status (LiveQuestionStatus: open|closed|revealed),
  opened_at, closed_at, revealed_at`.
- `live_answers`: `id, live_question_id, user_id, selected_option_id, selected_structure_id, answer_text,
  is_correct (server-only), answered_at`; unique on `(live_question_id, user_id)`.

Each live answer also writes a normal `attempts` row through the existing attempt-recording path, so
mastery, XP and misconceptions keep working.

**Follow mode and spotlight** live in the session state extension `state.live = {followMode: 'locked'|'free',
spotlightUserId: number|null}`. It is stored alongside `SceneState` in `shared_sessions.state`, under its own key, with
validation in `LiveClassroomService`.

- `locked`: student clients call `SharedSceneSync.setFollowCamera(true)` and disable orbit input.
- `free`: students orbit freely, and a "Return to teacher" button is shown.
- `spotlight`: the teacher temporarily makes the spotlit student the leader, through 48's `transferLeader`.
  Leadership returns to the teacher on `release`.

**Annotation transport**

| Data | Path |
|---|---|
| Pointer | whisper `pointer` `{x,y}` (normalised viewport coordinates), ≤ 15 Hz, teacher only (or a spotlit student) |
| Pin or note | `POST` → validated (structure id published in the current organ, text sanitised as plain text, never `v-html`) → broadcast `Live.AnnotationAdded {annotation}` |
| Removal | `DELETE` → `Live.AnnotationRemoved {id}` |

**Live question flow (invariant 4)**

1. The teacher opens a published question. Broadcast `Live.QuestionOpened {liveQuestionId, question: {id,type,question,options:[{id,label,value}]}}`. It carries **no** correctness fields; the existing question Resource shape is reused.
2. A student answers with `POST`. The server grades it through the existing `AssessmentService` path and stores the result. The response is `{recorded:true}` only.
3. Broadcast `Live.TallyUpdated {liveQuestionId, answered, total, distribution:{[optionIdOrStructureId]: count}}` to the **teacher only**, on the private channel `classroom.{uuid}.teacher`.
   - The distribution is counts per choice; it has no correctness flags.
   - Students see only `answered/total`.
4. The teacher reveals. Broadcast `Live.QuestionRevealed {liveQuestionId, correctLabel, correctStructureId?, explanation, percentCorrect}`, using the names `correctLabel` and `correctStructureId` per program §2.4.

**Class quiz live mode:** the teacher steps through an assignment's `settings.questionIds` as consecutive live questions.
The session summary gives per-question `percentCorrect` (teacher only).

**Service**

```php
LiveClassroomService::start(User $teacher, Classroom $c): SharedSession       // kind=classroom, leader=teacher
LiveClassroomService::setFollowMode(User $teacher, SharedSession $s, string $mode): void
LiveClassroomService::spotlight(User $teacher, SharedSession $s, ?User $student): void
AnnotationService::add(User $author, SharedSession $s, AnnotationData $d): SessionAnnotation
AnnotationService::remove(User $actor, SessionAnnotation $a): void
LiveQuestionService::open(User $teacher, SharedSession $s, Question $q): LiveQuestion   // published only
LiveQuestionService::answer(User $student, LiveQuestion $lq, AttemptData $d): void       // 409 if not open
LiveQuestionService::close / reveal(User $teacher, LiveQuestion $lq): void
LiveQuestionService::summary(SharedSession $s): Collection
```

**HTTP** (auth; teacher routes `teacher` + `ClassroomPolicy`; student routes require session membership)

| Method | Path | Name |
|---|---|---|
| POST | `/teach/classes/{classroom:uuid}/live` | `teach.live.start` → redirect |
| GET | `/teach/live/{session:uuid}` | `teach.live.show` (Inertia `Teach/Live/Show`) |
| GET | `/live/{session:uuid}` | `live.show` (Inertia `Live/Show`) |
| POST | `/api/v1/live/{session:uuid}/follow` · `/spotlight` | `api.v1.live.follow`, `api.v1.live.spotlight` |
| POST/DELETE | `/api/v1/live/{session:uuid}/annotations[/{annotation}]` | `api.v1.live.annotations.*` |
| POST | `/api/v1/live/{session:uuid}/questions` | `api.v1.live.questions.open` `{question_id}` |
| POST | `/api/v1/live/questions/{liveQuestion}/answer` · `/close` · `/reveal` | `api.v1.live.questions.*` |
| GET | `/api/v1/live/{session:uuid}/summary` | `api.v1.live.summary` (teacher) |

The channel `classroom.{uuid}.teacher` is private and authorized for the class owner and co-teachers.
It is added to `routes/channels.php` as an additive line, mirroring 48's.

## Phases

### Phase 1 — Contract: schema, events and types
**Tasks:**
1. Write the migrations, models, enums and event classes (payloads exactly as above), and `types/live.ts`.
2. Add the teacher channel line.
**Acceptance criteria:**
1. The event payload key tests pass.
2. No event other than `QuestionRevealed` contains `correct*` keys (a reflection test over every event class).
**Commit:** `feat(live): live classroom contract and events`

### Phase 2 — Session start, follow mode and spotlight
**Tasks:**
1. Write `LiveClassroomService` start, setFollowMode and spotlight (through 48's `transferLeader`).
2. Write the controllers and routes.
3. Write `useLiveClassroom.ts`.
4. Write `Pages/Teach/Live/Show.vue` (viewer, roster with presence, follow toggle, spotlight picker) and `Pages/Live/Show.vue` (viewer, a "following teacher" badge, Return-to-teacher).
**Acceptance criteria:**
1. Students' orbit input is disabled while the session is locked.
2. Spotlight hands over leadership, and release returns it to the teacher.
3. A non-member gets 403.
**Tests:** Pest service and policy tests; Vitest with `FakeEcho` (follow lock behaviour).
**Commit:** `feat(live): live session, follow mode and spotlight`

### Phase 3 — Annotations (reusable components)
**Tasks:**
1. Write `AnnotationService`.
2. Write `AnnotationLayer.vue` (pins projected with `getStructureScreenPosition`, repositioned on `view:changed` without Vue re-render storms, per the F17 rule), `PointerCursor.vue` and `PinEditor.vue`.
3. Write `useAnnotations.ts` (pointer whisper ≤ 15 Hz).
4. The components take `{sessionUuid, canAnnotate}` props, so 50 can reuse them.
**Acceptance criteria:**
1. Text is rendered as plain text.
2. A pin on an unknown structure gets 422.
3. The pointer is not persisted.
4. Panning the camera causes no Vue re-render per frame (spy test).
**Tests:** a Pest validation test; Vitest for the projection and the throttling.
**Commit:** `feat(live): reusable annotation layer and pointer`

### Phase 4 — Live questions
**Tasks:**
1. Write `LiveQuestionService` (open, answer → `AssessmentService` grading plus an `attempts` row, close, reveal).
2. Write the teacher tally panel (live bars) and the student question card (reusing the existing quiz question components read-only).
3. Add a "suggest from weak topics" picker that calls 46's API.
**Acceptance criteria:**
1. A student payload never contains correctness before reveal, as checked by a payload-snapshot test.
2. A double answer gets 409.
3. Answers create attempts, so mastery updates.
4. The tally is sent only on the teacher channel.
**Tests:** a Pest answer-key leak test over every endpoint and event; a Vitest tally test.
**Commit:** `feat(live): live questions with server-side grading`

### Phase 5 — Class quiz live mode and summary
**Tasks:**
1. Step through an assignment's question ids.
2. Write `LiveQuestionService::summary` and the session-end summary view for the teacher.
3. Ending the session calls 48's `end`.
**Acceptance criteria:**
1. The quiz advances only on teacher action.
2. The summary shows a `percentCorrect` for every question.
3. Students see their own results only after reveal.
**Commit:** `feat(live): live class quiz mode`

### Phase 6 — Integration and e2e
**Tasks:**
1. Insert the class-page button and the assignments banner.
2. Add bn strings.
3. Write an opt-in Playwright `@realtime` test with a teacher and two students: lock follow, pin an annotation, run one live question, reveal.
4. Verify the real-time-disabled state: the pages render "live sessions unavailable" with no errors.
**Acceptance criteria:** the e2e test passes locally with Reverb, with output in the PR; CI is green with it skipped.
**Commit:** `test(live): live classroom journey`

## Handover acceptance criteria

1. Follow-me, spotlight, annotations and live questions all work over 48's sync without new viewer methods.
2. No correctness data reaches a student before an explicit teacher reveal (tested on every event and endpoint).
3. Live answers flow into the normal attempts pipeline.
4. The annotation components are reusable without modification.
5. Everything degrades cleanly with real time disabled.

## Constraints

- No audio or video in this handover. Voice is 50, and it is peer-only.
- No recording of sessions. Annotations are kept only until the session ends, plus 30 days, then pruned
  by a scheduled command `live:prune-annotations` owned here.
