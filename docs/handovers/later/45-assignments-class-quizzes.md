# Handover 45 — Assignments & Class Quizzes

**PRD:** `AnatoLab_Final_PRD.md` §10 (assignment creation, class quizzes) · **Stage:** S3
**Mode:** Parallel with 23, 26, 37 · **Branch:** `feat/f45-assignments-class-quizzes`
**Depends on:** 44 · **Consumed by:** 46, 49

> Read first: `docs/handovers/final-prd-program.md` (binding) · handover 44 (privacy rules and
> the `view-student-learning` gate) · handover 18 §C2 (assessment sessions)

## Objective

Teachers assign work to a class, students see their assignments, and completion is detected
automatically from the activity's real events.

A **class quiz** is a teacher-picked fixed question set. Each student runs it as their own
`AssessmentSession`, created with `AssessmentSessionService::startWithQuestions`.

## Already exists — do not rebuild

- `AssessmentSessionService::startWithQuestions(User, array $questionIds, SessionOptions)`,
  plus `submit` and `SessionResult`. The tables `assessment_sessions` (uuid, status, percent, passed).
- Lessons and `lesson_progress` (`LessonProgressStatus`, `completed_at`), and `LessonProgressObserver`.
- Missions and `mission_attempts` (`completed`, `score`). The `questions` table (`status = published`).
- From 44: classrooms, `classroom_members`, the `teacher` middleware, `ClassroomPolicy`, `view-student-learning`.

## Out of scope

| Item | Owner |
|---|---|
| Class analytics and weak topics | 46 |
| Live class quizzes | 49 |
| Grading of any activity | the existing services (45 only reads outcomes) |

## Ownership (exclusive)

- Migrations `*_create_assignments_tables`
- `app/Models/{Assignment,AssignmentSubmission}.php`, `app/Enums/{AssignmentStatus,SubmissionStatus}.php`
- `app/Services/Assignments/**` (`AssignmentService`, `ClassQuizService`, `AssignableTypeRegistry`,
  `Contracts/AssignableType.php`, `Types/{LessonAssignable,MissionAssignable,ExamAssignable,TourAssignable,StoryAssignable,TeachBackAssignable,EscapeRoomAssignable}.php`)
- `app/Listeners/Assignments/**`, `app/Providers/AssignmentServiceProvider.php`
- `app/Http/Controllers/Teach/AssignmentController.php`, `app/Http/Controllers/Web/MyAssignmentsController.php`,
  `app/Http/Controllers/Api/V1/AssignmentController.php`, `app/Http/Requests/Assignments/**`,
  `app/Http/Resources/Assignments/**`
- `routes/features/assignments.php`
- `resources/js/Pages/Teach/Assignments/**`, `resources/js/Pages/Assignments/**`,
  `resources/js/Components/Assignments/**`, `resources/js/types/assignments.ts`
- `lang/{en,bn}/ui/assignments.json`

## Additive edits to foreign files

- `resources/js/Pages/Teach/Classes/Show.vue` (owned by 44): insert one `<ClassAssignmentsPanel :classroom="…"/>`.

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\AssignmentServiceProvider::class`
- `config/navigation.php`: `main` entry `assignments` → `assignments.index` (role student)

## Contract published

**Assignable type registry.** Later handovers can extend it.

```php
interface AssignableType {
    public function key(): string;                                   // 'lesson' | 'mission' | 'exam' | 'tour' | 'story' | 'teach_back' | 'escape_room'
    public function isAvailable(): bool;                             // false when the target feature is not installed
    public function resolve(string $ref): ?AssignableTarget;         // AssignableTarget {key, ref, title, href, organSlug?}
    public function options(Classroom $c, string $locale): Collection; // picker list for teachers
}
```

`AssignableTypeRegistry` collects services tagged `assignments.types`.

**Decision on later types.** Tours (31), stories (32), teach-back (29) and escape rooms (34) land
in later stages, and their handover files do not list an assignable adapter. 45 therefore ships
**all seven adapters**. The four later ones are guarded by `class_exists(\App\Models\Tour::class)`
(and the equivalent class per type) inside `isAvailable()`, and they detect completion from
learning events (`tour_completed`, `story_completed`, `teach_back_submitted`,
`escape_room_completed`; program §5) rather than from those lanes' services.

This keeps 45 the single owner of assignment logic. No later lane has to edit 45's files, and no
orchestrator follow-up is needed. An unavailable type is hidden from the picker and rejected by
validation.

**Tables**

- `assignments`: `id, uuid, classroom_id, created_by, type (string, a registry key), ref (string: slug or id),
  title, instructions (null), due_at (null), settings (json: for an exam,
  `{questionIds[], passMark, timed, timeLimitSeconds?}`), status (AssignmentStatus: draft|published|closed), timestamps`.
  `settings.questionIds` is visible only to the teacher.
- `assignment_submissions`: `id, assignment_id, user_id, status (SubmissionStatus: not_started|in_progress|completed|late),
  started_at, completed_at, score (decimal 0–100, null), evidence_type (string), evidence_id (string)`;
  unique on `(assignment_id, user_id)`

**Services**

```php
AssignmentService::create(User $teacher, Classroom $c, AssignmentData $d): Assignment
AssignmentService::publish(Assignment $a): void                // creates not_started submissions for every student member
AssignmentService::close(Assignment $a): void
AssignmentService::forStudent(User $s, string $locale): Collection<StudentAssignmentView>
AssignmentService::markProgress(User $s, string $type, string $ref, SubmissionStatus $st, ?float $score, string $evidenceType, string $evidenceId): void
ClassQuizService::start(User $student, Assignment $a): AssessmentSession   // startWithQuestions(mode exam|practice per settings)
```

A class quiz session is linked to its submission through `evidence_type = assessment_session` and
`evidence_id = uuid`. A completion after `due_at` gets the `late` status.

**HTTP**

| Method | Path | Name | Body → Response |
|---|---|---|---|
| GET | `/teach/classes/{classroom:uuid}/assignments` | `teach.assignments.index` | Inertia |
| POST | `/teach/classes/{classroom:uuid}/assignments` | `teach.assignments.store` | `{type, ref, title, instructions?, due_at?, settings?}` |
| PUT | `/teach/assignments/{assignment:uuid}` | `teach.assignments.update` | |
| POST | `/teach/assignments/{assignment:uuid}/publish` | `teach.assignments.publish` | |
| POST | `/teach/assignments/{assignment:uuid}/close` | `teach.assignments.close` | |
| GET | `/teach/assignments/{assignment:uuid}` | `teach.assignments.show` | per-student status table |
| GET | `/assignments` | `assignments.index` | Inertia `Assignments/Index` |
| GET | `/api/v1/assignments` | `api.v1.assignments.index` | `[{id,title,type,classroomName,dueAt,status,score,href}]` |
| POST | `/api/v1/assignments/{assignment:uuid}/start` | `api.v1.assignments.start` | exam: `{sessionId}`; other types: `{href}` |

The student-facing payloads never include `settings.questionIds` or any answer data (invariant 4).

## Phases

### Phase 1 — Schema, registry contract and core adapters
**Tasks:**
1. Write the migrations, models and enums.
2. Write the `AssignableType` interface and the registry.
3. Write `LessonAssignable`, `MissionAssignable` and `ExamAssignable`.
4. Write `types/assignments.ts`.
**Acceptance criteria:**
1. The registry lists exactly the available types.
2. An unknown type is rejected by `AssignmentData` validation.
**Tests:** Pest registry unit tests; a migration test.
**Commit:** `feat(assignments): schema and assignable type registry`

### Phase 2 — Teacher assignment authoring
**Tasks:**
1. Write `AssignmentService` create, publish and close.
2. Write `Teach/AssignmentController` and its FormRequests.
3. Write `Pages/Teach/Assignments/{Index,Create,Show}.vue`. The exam builder picks published questions, filtered by organ or system.
4. Insert `ClassAssignmentsPanel` into the class page.
**Acceptance criteria:**
1. Only the class owner or a co-teacher can author; a policy test covers it.
2. Publishing creates one submission per current student member.
3. A student who joins later gets a submission lazily when their list is first read.
**Tests:** a Pest authorization matrix; publish fan-out.
**Commit:** `feat(assignments): teacher assignment authoring`

### Phase 3 — Class quizzes
**Tasks:**
1. `ClassQuizService::start` calls `AssessmentSessionService::startWithQuestions` with the stored question ids and options.
2. Make the start idempotent: it returns the existing in-progress session.
3. A listener on session submission (watching `AssessmentSession` status changes to `submitted`) marks the submission complete, with the score taken from `percent`.
**Acceptance criteria:**
1. Two starts return the same session.
2. Submitting completes the assignment.
3. The session payload shape is unchanged from handover 18 C2.
**Tests:** Pest feature tests for start, submit and completion; an answer-key leak test on every assignment resource.
**Commit:** `feat(assignments): class quizzes via assessment sessions`

### Phase 4 — Completion listeners for the other types
**Tasks:**
1. Lessons: listen for `lesson_progress.completed_at` being set.
2. Missions: listen for a `mission_attempts.completed` attempt, taking the score from `score`.
3. The later types (tour, story, teach-back, escape room) listen to `LearningEvent` creation for their program §5 event types. Each adapter is guarded by its `class_exists` check.
4. All four later adapters ship now.
**Acceptance criteria:**
1. Completing the activity outside the assignment still counts: an assignment tracks the activity, not the entry point.
2. Late completion is marked `late`.
3. A guarded adapter whose class is missing does not register and does not error.
**Tests:** Pest, one per type. Fake events stand in for the later types.
**Commit:** `feat(assignments): automatic completion detection`

### Phase 5 — Student assignments page and e2e
**Tasks:**
1. Write `MyAssignmentsController` and `Pages/Assignments/Index.vue` (grouped by class, due-soon first, with start buttons).
2. Write the API index and start.
3. Add en and bn strings.
4. Playwright: the teacher assigns a class quiz, the student completes it, and the teacher sees it as completed with a score.
**Acceptance criteria:**
1. The e2e test passes.
2. The page is keyboard accessible.
3. There is no query in the templates.
**Commit:** `feat(assignments): student assignments page and journey test`

## Handover acceptance criteria

1. A class quiz uses `startWithQuestions` unchanged, and grading stays server-side.
2. Completion is detected for every available type, idempotently.
3. A teacher sees submissions only for their own classes (the `view-student-learning` gate).
4. No answer keys appear in any student-facing payload.
5. No other lane's service is edited.

## Constraints

- Do not alter `AssessmentSessionService`. It is owned by 26 and 42 (program §6).
- Late penalties, gradebook export and rubric grading are out of scope. A score is the activity's own score.
