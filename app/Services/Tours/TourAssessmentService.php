<?php

declare(strict_types=1);

namespace App\Services\Tours;

use App\Enums\AssessmentMode;
use App\Enums\AssessmentScope;
use App\Enums\AssessmentStatus;
use App\Exceptions\Assessment\NoQuestionsAvailableException;
use App\Models\AssessmentSession;
use App\Models\Tour;
use App\Models\TourProgress;
use App\Models\User;
use App\Services\Assessment\AssessmentSessionService;
use App\Services\Assessment\SessionOptions;
use App\Support\I18n\Locale;
use App\Support\I18n\TranslationCatalog;

/**
 * A tour's closing check (handover 31): a practice session over the tour's
 * fixed question set, graded server-side by the existing session engine.
 *
 * Seam for handover 26 (adaptive): the ids come from one private method,
 * questionIdsFor(). 26 may replace its body or bind a selector it publishes.
 */
final class TourAssessmentService
{
    public function __construct(
        private readonly AssessmentSessionService $sessions,
        private readonly TranslationCatalog $catalog,
        private readonly TourProgressService $progress,
        private readonly TourQuestionSet $questionSet,
    ) {}

    /**
     * The student's open tour session, or a new one; null when no question of
     * the set can be served.
     */
    public function start(User $user, Tour $tour, string $locale): ?AssessmentSession
    {
        $row = $this->progress->rowFor($user, $tour);
        $existing = $this->openSession($user, $row);

        if ($existing !== null) {
            return $existing;
        }

        $ids = $this->questionIdsFor($user, $tour);

        if ($ids === []) {
            return null;
        }

        try {
            $session = $this->sessions->startWithQuestions(
                $user,
                $ids,
                new SessionOptions(
                    mode: AssessmentMode::Practice,
                    scopeType: AssessmentScope::Organ,
                    scopeSlug: $tour->organ->slug,
                    questionCount: min(count($ids), SessionOptions::MAX_QUESTIONS),
                    title: $this->title($tour, $locale),
                ),
                $locale,
            );
        } catch (NoQuestionsAvailableException) {
            return null;
        }

        $row->forceFill(['assessment_session_id' => $session->id])->save();

        return $session;
    }

    /**
     * The tour's question ids in position order — the fixed set, servable
     * ones only. The seam handover 26 may replace.
     *
     * @return list<int>
     */
    private function questionIdsFor(User $user, Tour $tour): array
    {
        return $this->questionSet->servableIds($user, $tour);
    }

    /** The stored session when it is this student's and still open. */
    private function openSession(User $user, TourProgress $row): ?AssessmentSession
    {
        if ($row->assessment_session_id === null) {
            return null;
        }

        $session = AssessmentSession::query()
            ->forUser($user)
            ->whereKey($row->assessment_session_id)
            ->first();

        if (! $session instanceof AssessmentSession) {
            return null;
        }

        $session = $this->sessions->settleExpiry($session);

        return $session->status === AssessmentStatus::InProgress ? $session : null;
    }

    private function title(Tour $tour, string $locale): string
    {
        $resolved = Locale::fromLoose($locale) ?? Locale::default();
        $line = $this->catalog->get('tours.assessment.title', $resolved) ?? '{tour}';
        $name = $tour->translated('title', $resolved->value);

        return str_replace('{tour}', is_string($name) && $name !== '' ? $name : $tour->title, $line);
    }
}
