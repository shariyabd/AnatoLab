# Handover 44 — Teacher Role & Classrooms

**PRD:** `AnatoLab_Final_PRD.md` §10 (teacher dashboard foundation, lesson management) · **Stage:** S1
**Mode:** Parallel with 20, 21, 36 · **Branch:** `feat/f44-teacher-classrooms`
**Depends on:** — · **Consumed by:** 45, 46, 48, 49, 50

> Read first: `docs/handovers/final-prd-program.md` (binding) · `CLAUDE.md` invariants ·
> `docs/architecture.md` §14 (one users table, role column) · handover 13 delivery (admin lesson editor)

## Objective

Introduce the **teacher** role and **classrooms**:

- Only an admin can promote a user to teacher.
- Students join a class with a code.
- A teacher can see only their own enrolled students, and only the minimum data needed to teach.
- Teachers can author lessons scoped to their own class, using the existing admin lesson
  editor components.

## Already exists — do not rebuild

- The `UserRole` enum (student, admin) and the `users.role` column. `EnsureUserIsAdmin` middleware.
- The `admin.*` routes, `AdminServiceProvider` (policies) and the `LessonAdminController`
  plus Store/Update Lesson Requests.
- `Pages/Admin/**` and `Components/Admin/**`, including the lesson editor components.
- The `lessons` table (`organ_id, slug, title, …, content json, status`) and `LessonStatus`.
- `AnalyticsOverview.php`, which notes teacher functionality as deferred. This handover lifts that deferral for roles only.

## Out of scope

| Item | Owner |
|---|---|
| Assignments and class quizzes | 45 |
| Class progress analytics | 46 |
| Live sessions | 49 |
| Real time | 47 |

## Ownership (exclusive)

- Migrations: `*_create_classrooms_tables`, `*_add_classroom_columns_to_lessons`
- `app/Models/{Classroom,ClassroomMember}.php`, `app/Enums/ClassroomMemberRole.php`
- Appending the `teacher` case to `app/Enums/UserRole.php` (sole editor in S1)
- `app/Http/Middleware/EnsureUserIsTeacher.php`, `app/Policies/{ClassroomPolicy,TeacherLessonPolicy}.php`
- `app/Services/Classroom/**` (`ClassroomService`, `JoinCodeGenerator`, `RosterService`, `TeacherLessonService`)
- `app/Http/Controllers/Teach/**`, `app/Http/Controllers/Web/ClassJoinController.php`,
  `app/Http/Controllers/Admin/TeacherRoleAdminController.php`
- `app/Http/Requests/Classroom/**`, `app/Http/Resources/Classroom/**`
- `app/Providers/ClassroomServiceProvider.php`, `routes/features/classrooms.php`
- `resources/js/Pages/Teach/**`, `resources/js/Pages/Classes/Join.vue`, `resources/js/Pages/Admin/Teachers/**`,
  `resources/js/Components/Classroom/**`, `resources/js/types/classroom.ts`
- `database/seeders/ClassroomDemoSeeder.php`, `lang/{en,bn}/ui/classroom.json`

## Additive edits to foreign files

- `app/Models/User.php`: add the relations `classroomsTaught(): HasMany`, `classroomMemberships(): HasMany`
  and `classrooms(): BelongsToMany`, and the helper `isTeacher(): bool`. No other change.
- `app/Models/Lesson.php`: add `classroom(): BelongsTo`, `author(): BelongsTo` and
  `scopeVisibleTo(Builder $q, User $u)`. Public lesson queries keep their current behaviour,
  because class-scoped lessons are excluded by `whereNull('classroom_id')` in the new scope.
  `LessonController` applies that scope through one added line, and that line is listed in this handover's PR.
- `app/Http/Middleware/HandleInertiaRequests.php`: share `auth.user.isTeacher` (additive key).

## Registry lines to request

- `bootstrap/providers.php`: `App\Providers\ClassroomServiceProvider::class`
- `config/navigation.php`: `main` entries `classes-join` → `classes.join` (role student). A new group `teach`
  with `teach` → `teach.index` (role teacher, admin)
- `bootstrap/app.php` middleware alias `teacher` → `EnsureUserIsTeacher`. The orchestrator applies it, or
  the alias is registered by `ClassroomServiceProvider` through `Router::aliasMiddleware`. **Use the latter.**
- `DatabaseSeeder`: `ClassroomDemoSeeder::class` (after `DemoSeeder`)

## Contract published

**Enum:** `UserRole` gains `teacher`. Teachers are also learners: they can use every student page.
Admins pass every teacher gate.

**Tables**

- `classrooms`: `id, uuid (unique), teacher_id (FK users), name, description (null), join_code (unique, 8 chars,
  [A-HJ-NP-Z2-9]), join_enabled (bool, default true), archived_at (null), timestamps`
- `classroom_members`: `id, classroom_id, user_id, role (ClassroomMemberRole: student|co_teacher), joined_at`;
  unique on `(classroom_id, user_id)`
- `lessons` gains `classroom_id` (FK, null) and `author_id` (FK users, null). A null `classroom_id` means a public curriculum lesson.

**Services**

```php
ClassroomService::create(User $teacher, ClassroomData $d): Classroom
ClassroomService::update(Classroom $c, ClassroomData $d): Classroom
ClassroomService::archive(Classroom $c): void
ClassroomService::rotateJoinCode(Classroom $c): string
ClassroomService::join(User $student, string $code): Classroom      // throws InvalidJoinCode, ClassroomFull (max 60), AlreadyMember
ClassroomService::removeMember(Classroom $c, User $member): void
ClassroomService::leave(User $student, Classroom $c): void
RosterService::roster(Classroom $c): Collection<RosterEntry>        // RosterEntry {userId, displayName, joinedAt, lastActiveAt?}
TeacherLessonService::create(User $teacher, Classroom $c, LessonData $d): Lesson
TeacherLessonService::update(User $teacher, Lesson $l, LessonData $d): Lesson
```

**Privacy (binding for 45, 46, 49 and 50).** A teacher sees a student's display name, class
membership, and learning data produced **inside this product**: mastery, attempts,
assignments, misconceptions and learning events. A teacher **never** sees email, password
state, locale history, IP, proctoring camera data, AI conversation transcripts or another
class's data. `RosterEntry` intentionally has no email field. Students see the teacher's
display name only.

**Policies:** `ClassroomPolicy` (view, update, archive, manageMembers: owner teacher, a `co_teacher` member, or admin).
`TeacherLessonPolicy` (update and delete only by the author or class owner; view by class members).
`Gate::define('view-student-learning', fn (User $t, User $s, Classroom $c) => …)` checks
that the teacher teaches class `$c` and that `$s` is a student member of it. **Handovers 45, 46 and 49 must use this gate.**

**HTTP**

| Method | Path | Name | Notes |
|---|---|---|---|
| GET | `/teach` | `teach.index` | Teacher home: class cards |
| GET/POST | `/teach/classes`, `/teach/classes/create` | `teach.classes.store`, `teach.classes.create` | |
| GET/PUT/DELETE | `/teach/classes/{classroom:uuid}` | `teach.classes.show/update/destroy` | destroy = archive |
| POST | `/teach/classes/{classroom:uuid}/join-code` | `teach.classes.join-code` | rotate |
| DELETE | `/teach/classes/{classroom:uuid}/members/{user}` | `teach.classes.members.destroy` | |
| GET/POST | `/teach/classes/{classroom:uuid}/lessons…` | `teach.lessons.*` | Reuses the admin lesson editor components |
| GET/POST | `/classes/join` | `classes.join`, `classes.join.store` | Student |
| DELETE | `/classes/{classroom:uuid}/membership` | `classes.leave` | Student |
| GET | `/api/v1/classes` | `api.v1.classes.index` | The student's classes `[{id,name,teacherName}]` |
| PUT | `/admin/users/{user}/role` | `admin.users.role` | Admin promotes or demotes a teacher: `{role}` |

The join endpoint is rate-limited (`classroom-join`, 10 per minute per user) to stop guessing of codes.

## Phases

### Phase 1 — Role, schema and contract
**Tasks:**
1. Append `teacher` to `UserRole`.
2. Write the migrations, models and enums.
3. Add the `User` and `Lesson` relations.
4. Write `JoinCodeGenerator` (unambiguous alphabet, collision retry).
5. Write `types/classroom.ts`.
**Acceptance criteria:**
1. Existing role tests pass.
2. `UserRole::teacher` appears nowhere in the registration request; registration cannot set it.
3. Join codes are unique over 10k generations in a test.
**Tests:** Pest unit tests for the code generator; a migration test; a test that `RegisterRequest` rejects `role`.
**Commit:** `feat(classroom): teacher role and classroom schema`

### Phase 2 — Middleware, policies and admin promotion
**Tasks:**
1. Write `EnsureUserIsTeacher` and register its alias in `ClassroomServiceProvider`.
2. Write `ClassroomPolicy`, `TeacherLessonPolicy` and the `view-student-learning` gate.
3. Write `TeacherRoleAdminController` and `Pages/Admin/Teachers/Index.vue`, which lists users with a promote or demote action and is admin-only.
**Acceptance criteria:**
1. A student gets 403 on `/teach`.
2. A teacher gets 403 on another teacher's class.
3. Only an admin can change a role.
4. Demoting a teacher keeps their classes but blocks access to them, and an admin can reassign them.
**Tests:** a Pest authorization matrix over role × action.
**Commit:** `feat(classroom): teacher middleware, policies and admin promotion`

### Phase 3 — Classroom management and joining
**Tasks:**
1. Write `ClassroomService` and `RosterService`, with thin controllers and FormRequests.
2. Write `Pages/Teach/Index.vue`, `Teach/Classes/{Create,Show}.vue` (roster, join code with copy, rotate) and `Classes/Join.vue`.
3. Add the join rate limiter.
**Acceptance criteria:**
1. A wrong code shows a generic error with no class name leaked.
2. Joining an archived or join-disabled class fails.
3. The roster payload has no email (a Resource test asserts the keys).
4. bn strings exist.
**Tests:** Pest feature tests for create, join, leave, remove and rotate; Vitest for `Join.vue` and the roster.
**Commit:** `feat(classroom): classroom management and student joining`

### Phase 4 — Teacher lesson management
**Tasks:**
1. Write `TeacherLessonService` and `Teach/LessonController`, reusing the Store/Update Lesson Request rules through composition and adding an authorship check.
2. Write `Pages/Teach/Lessons/{Index,Edit}.vue`, importing the existing `Components/Admin` lesson editor components unchanged.
3. Add `Lesson::scopeVisibleTo` and the one-line application in `LessonController`.
**Acceptance criteria:**
1. A class lesson is visible to class members only.
2. The public lesson list is unchanged for non-members (snapshot test against the existing lesson index).
3. A teacher cannot edit a curriculum lesson where `classroom_id` is null.
**Tests:** Pest visibility matrix; the existing lesson tests stay green.
**Commit:** `feat(classroom): class-scoped teacher lessons`

### Phase 5 — Demo seed and e2e
**Tasks:**
1. `ClassroomDemoSeeder`: `teacher@anatolab.test` / `password`, one class, with the demo student enrolled.
2. Playwright: admin promotes a user; the teacher creates a class; the student joins by code; the student sees the class lesson.
**Acceptance criteria:** the e2e test passes; the seeder is idempotent.
**Commit:** `test(classroom): teacher and classroom journey`

## Handover acceptance criteria

1. Only an admin can create a teacher.
2. A teacher reaches only their own classes' students, enforced by the policy and gate, not by the UI.
3. The privacy list above is enforced by Resource key assertions.
4. Public lessons behave exactly as before.
5. Invariants hold (`/boundary-audit` is clean).

## Constraints

- No separate teachers table or guard (architecture §14).
- No parent or guardian accounts or school SSO. These are out of PRD scope.
- Join codes never appear in logs or analytics events.
