<?php

declare(strict_types=1);

namespace App\Services\Assessment;

use App\Enums\AssessmentScope;
use App\Enums\AssessmentStatus;
use App\Models\AssessmentSession;
use App\Models\Attempt;
use App\Models\Organ;
use App\Models\User;

/**
 * Per-organ quiz statistics for one student (handover 18, W2-PAGES-B).
 *
 * Read-only, and deliberately separate from AssessmentService, which grades:
 * this only counts verdicts that are already recorded. The student arrives as
 * a typed User (invariant 1); nothing is cached because every row is
 * personalised (docs/architecture.md §11).
 *
 * Two queries for attempts plus one for sessions, whatever the number of
 * organs — the picker must not issue a query per card.
 */
final class QuizStatsService
{
    /**
     * @return array<string, QuizStat> keyed by organ slug; organs with no activity are absent
     */
    public function forUser(User $user): array
    {
        /** @var array<string, array{answered: int, correct: int}> $tallies */
        $tallies = [];

        $attempts = Attempt::query()
            ->forUser($user)
            ->whereNotNull('question_id')
            ->with('question:id,organ_id')
            ->get(['id', 'question_id', 'is_correct']);

        $organIds = $attempts
            ->map(static fn (Attempt $attempt): ?int => $attempt->question?->organ_id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        /** @var array<int, string> $slugs */
        $slugs = $organIds === []
            ? []
            : Organ::query()->whereIn('id', $organIds)->pluck('slug', 'id')->all();

        foreach ($attempts as $attempt) {
            $slug = $slugs[$attempt->question->organ_id ?? 0] ?? null;

            if ($slug === null) {
                continue;
            }

            $tallies[$slug] ??= ['answered' => 0, 'correct' => 0];
            $tallies[$slug]['answered']++;

            if ($attempt->is_correct) {
                $tallies[$slug]['correct']++;
            }
        }

        /** @var array<string, int> $bestExam */
        $bestExam = [];

        $sessions = AssessmentSession::query()
            ->where('user_id', $user->getKey())
            ->where('scope_type', AssessmentScope::Organ)
            ->where('status', AssessmentStatus::Submitted)
            ->whereNotNull('scope_slug')
            ->whereNotNull('percent')
            ->get(['id', 'scope_slug', 'percent']);

        foreach ($sessions as $session) {
            $slug = (string) $session->scope_slug;
            $percent = (int) round((float) $session->percent);
            $bestExam[$slug] = max($bestExam[$slug] ?? 0, $percent);
        }

        $stats = [];

        foreach (array_unique([...array_keys($tallies), ...array_keys($bestExam)]) as $slug) {
            $tally = $tallies[$slug] ?? ['answered' => 0, 'correct' => 0];

            $stats[$slug] = new QuizStat(
                organSlug: $slug,
                answered: $tally['answered'],
                correct: $tally['correct'],
                accuracy: $tally['answered'] === 0 ? null : (int) round($tally['correct'] / $tally['answered'] * 100),
                bestExamPercent: $bestExam[$slug] ?? null,
            );
        }

        return $stats;
    }
}
