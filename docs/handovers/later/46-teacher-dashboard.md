# Handover 46 — Teacher Dashboard & Class Insights

**PRD:** `AnatoLab_Final_PRD.md` §10 (teacher dashboard, student progress, weak-topic detection,
class misconception map) · **Stage:** S5 · **Mode:** Parallel with 29, 30, 39
**Branch:** `feat/f46-teacher-dashboard`
**Depends on:** 25, 26, 44, 45 · **Consumed by:** 49 (it reads weak topics to suggest live questions)

> Read first: `docs/handovers/final-prd-program.md` (binding) · handover 44 privacy rules ·
> handover 25 (misconceptions) · handover 26 (skill scores) · handover 10 delivery (mastery)

## Objective

Give a teacher a single insight view per class:

- progress per body system
- **weak topics**: the structures with the lowest class accuracy, over a minimum attempt threshold
- a **class misconception map**
- assignment completion
- a per-student drill-down
- CSV export

All of it is privacy-preserving and built from Eloquent aggregates.

## Already exists — do not rebuild

- `learning_mastery` (`topic_type` structure|organ|system, `mastery_score`, `attempts`, `correct_attempts`).
- `attempts` (`is_correct`, `selected_structure_id`, `question_id`).
- The `questions.correct_structure_id` and `organ_id` columns.
- `AnalyticsOverview` and the admin analytics (`AnalyticsAdminController`). This handover does **not** extend the admin analytics.
- From 25: `user_misconceptions` (`detections`, `status`) and `misconceptions` (`concept`, `statement`, `intervention_type`).
- From 26: `learner_skill_scores` and `SkillDimension`.
- From 45: `assignment_submissions`.
- From 44: `RosterService`, the `view-student-learning` gate and `ClassroomPolicy`.

## Out of scope

| Item | Owner |
|---|---|
| Changing how mastery is calculated | 10/26 |
| Misconception detection | 25 |
| Assignments CRUD | 45 |
| Live sessions | 49 |

## Ownership (exclusive)

- `app/Services/Classroom/Insights/**` (`ClassAnalyticsService`, `WeakTopicDetector`,
  `ClassMisconceptionMap`, `StudentDrilldown`, `ClassInsightsCsv`, DTOs)
- `app/Http/Controllers/Teach/InsightsController.php`, `app/Http/Controllers/Teach/StudentInsightsController.php`,
  `app/Http/Resources/Classroom/Insights/**`, `app/Http/Requests/Classroom/InsightsFilterRequest.php`
- `routes/features/class-insights.php`, `config/class-insights.php`
- `resources/js/Pages/Teach/Insights/**`, `resources/js/Components/Insights/**`, `resources/js/types/insights.ts`
- `lang/{en,bn}/ui/insights.json`

## Additive edits to foreign files

- `resources/js/Pages/Teach/Classes/Show.vue` (44): add one link card to `teach.insights.show`.
- `resources/js/Pages/Teach/Index.vue` (44): add one `<ClassInsightSummary/>` per class card.

## Registry lines to request

- None. The routes live in their own feature file; there is no provider (plain DI) and no nav entry (the dashboard is reached from the class page).

## Contract published

**Config** (`config/class-insights.php`): `weak_topic_min_attempts` = 5 (class-wide),
`weak_topic_min_students` = 3, `weak_topic_limit` = 10, `small_class_threshold` = 3.
The small-class threshold suppresses class-level percentages for classes under 3 students,
so no aggregate can identify an individual.

**Service**

```php
ClassAnalyticsService::overview(Classroom $c, string $locale): ClassOverview
// ClassOverview {studentCount, activeLast7Days, systems:[{slug,name,color,avgMastery,studentsAtOrAbove70}],
//                assignments:[{id,title,dueAt,completed,late,notStarted,avgScore}]}
WeakTopicDetector::detect(Classroom $c, string $locale): Collection<WeakTopic>
// WeakTopic {structureId, structureName, organSlug, attempts, students, accuracyPercent, topConfusedWith?:{id,name}}
ClassMisconceptionMap::build(Classroom $c, string $locale): Collection<ClassMisconception>
// ClassMisconception {slug, concept, statement, activeStudents, totalDetections, resolvedStudents, interventionType, interventionHref}
StudentDrilldown::for(User $teacher, Classroom $c, User $student, string $locale): StudentInsight
// StudentInsight {displayName, systems[], skills:[{dimension, score}], weakStructures[], activeMisconceptions[], submissions[], lastActiveAt}
ClassInsightsCsv::stream(Classroom $c): StreamedResponse   // per student: displayName, per-system mastery, assignments completed, active misconceptions count
```

- **Weak topic:** the class-wide accuracy on attempts whose question targets a structure
  (`questions.correct_structure_id`). Only structures with at least `weak_topic_min_attempts`
  attempts by at least `weak_topic_min_students` distinct students count, sorted by ascending accuracy.
  `topConfusedWith` is the most frequent wrong `selected_structure_id`. This is shown to the **teacher**;
  it is not an answer key reaching students.
- **Aggregation:** Eloquent only (`withCount`, `withAvg`, `groupBy` on the query builder through models,
  `whereIn` on member ids), and no `DB::raw` (invariant 6). Where a computed accuracy cannot be
  expressed as an aggregate, compute it in PHP over a bounded, chunked collection.

**HTTP** (`auth` + `teacher`, policy `ClassroomPolicy@view`, gate `view-student-learning` for drill-down)

| Method | Path | Name |
|---|---|---|
| GET | `/teach/classes/{classroom:uuid}/insights` | `teach.insights.show` (Inertia `Teach/Insights/Show`) |
| GET | `/teach/classes/{classroom:uuid}/insights/students/{user}` | `teach.insights.student` |
| GET | `/teach/classes/{classroom:uuid}/insights.csv` | `teach.insights.csv` |
| GET | `/api/v1/teach/classes/{classroom:uuid}/weak-topics` | `api.v1.teach.weak-topics` (consumed by 49) |

## Phases

### Phase 1 — DTOs, config and contract
**Tasks:**
1. Write the DTOs, `config/class-insights.php`, `types/insights.ts` and empty service skeletons with signatures.
2. Write the route file with the policies.
**Acceptance criteria:**
1. The routes authorize correctly; a matrix test passes (student 403, other teacher 403, owner 200).
**Commit:** `feat(insights): class insights contract and routes`

### Phase 2 — Overview and system progress
**Tasks:**
1. Write `ClassAnalyticsService::overview` (system mastery averages, activity, assignment completion).
2. Write `Pages/Teach/Insights/Show.vue` (system bars, assignments table).
3. Apply small-class suppression.
**Acceptance criteria:**
1. The query count is bounded and does not grow with student count: assert ≤ N queries with 5 and 50 students.
2. Classes under the threshold show "not enough students to show class averages".
**Tests:** Pest aggregation tests with factories; a query-count test; Vitest for the bars.
**Commit:** `feat(insights): class overview and system progress`

### Phase 3 — Weak-topic detection
**Tasks:**
1. Write `WeakTopicDetector` with both thresholds and `topConfusedWith`.
2. Write the `WeakTopicsTable.vue` component, with a "show in 3D" link to `explore.show` with the structure focused.
3. Add the API endpoint for 49.
**Acceptance criteria:**
1. Structures below the attempt or student thresholds are excluded.
2. Ordering is by accuracy, then attempts.
3. Deterministic tie-break by structure id.
**Tests:** Pest table-driven tests covering threshold edges.
**Commit:** `feat(insights): weak-topic detection`

### Phase 4 — Class misconception map
**Tasks:**
1. Write `ClassMisconceptionMap::build` from 25's tables, scoped to member ids.
2. Write `MisconceptionMap.vue`: concepts sized by active students, each with its intervention link.
3. The list view is the accessible equivalent.
**Acceptance criteria:**
1. Only the class's members' misconceptions are counted.
2. Resolved misconceptions are counted separately.
3. The map is empty when there are no data.
**Commit:** `feat(insights): class misconception map`

### Phase 5 — Student drill-down and CSV
**Tasks:**
1. Write `StudentDrilldown` (it passes through the `view-student-learning` gate) and `StudentInsightsController`.
2. Write `Pages/Teach/Insights/Student.vue`.
3. Write `ClassInsightsCsv`, streamed. It contains display names only and no emails.
**Acceptance criteria:**
1. A non-member student gives 403.
2. Resource key assertions confirm no email, conversation or integrity camera data appears.
3. The CSV header matches the contract.
**Tests:** a Pest privacy test; a CSV content test.
**Commit:** `feat(insights): student drill-down and csv export`

### Phase 6 — Integration
**Tasks:**
1. Insert `ClassInsightSummary` and the link card.
2. Add bn strings.
3. Playwright: a teacher opens insights, sees a weak topic, drills into a student and downloads the CSV.
**Commit:** `test(insights): teacher insights journey`

## Handover acceptance criteria

1. Every insight is scoped to the class's members and authorized by policy or gate.
2. Small-class suppression is enforced.
3. Weak topics respect both thresholds.
4. No `DB::raw` and no queries in templates (`/boundary-audit` is clean).
5. The CSV contains no contact data.

## Constraints

- Read-only over other lanes' tables. No new columns on `attempts`, `learning_mastery` or `user_misconceptions`.
- No cross-class or school-level analytics.
