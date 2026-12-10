<?php

declare(strict_types=1);

namespace App\Services\Tours;

use App\Enums\OrganStatus;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * A tour's fixed closing question set, as one student could be served it
 * (handover 31).
 *
 * Mirrors AssessmentSessionService::startWithQuestions' filter: a question is
 * kept when its organ is published, it is published (or in review and
 * generated for this student), and — for a spatial question — its answer
 * structure is published. That service's filter is private, and 31 may not
 * edit it, so the rule is restated here; the session service still applies
 * its own when the session is created.
 */
final class TourQuestionSet
{
    /**
     * @return list<int> in position order
     */
    public function servableIds(User $user, Tour $tour): array
    {
        $questions = $tour->questions()
            ->whereHas('organ', static fn (Builder $organ): Builder => $organ->where('status', OrganStatus::Published))
            ->with('correctStructure')
            ->get();

        $ids = [];

        foreach ($questions as $question) {
            if (self::servable($user, $question)) {
                $ids[] = (int) $question->id;
            }
        }

        return $ids;
    }

    public function count(User $user, Tour $tour): int
    {
        return count($this->servableIds($user, $tour));
    }

    private static function servable(User $user, Question $question): bool
    {
        if ($question->type === QuestionType::Spatial
            && ($question->correctStructure === null || ! $question->correctStructure->is_published)
        ) {
            return false;
        }

        if ($question->status === QuestionStatus::Published) {
            return true;
        }

        $owner = $question->metadata['generated_for_user_id'] ?? null;

        return $question->status === QuestionStatus::Review
            && is_numeric($owner)
            && (int) $owner === (int) $user->getKey();
    }
}
