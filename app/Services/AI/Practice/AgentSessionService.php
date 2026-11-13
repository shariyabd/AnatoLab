<?php

declare(strict_types=1);

namespace App\Services\AI\Practice;

use App\Enums\AssessmentMode;
use App\Enums\AssessmentScope;
use App\Exceptions\Assessment\NoQuestionsAvailableException;
use App\Exceptions\Assessment\ResultNotReadyException;
use App\Models\AnatomicalStructure;
use App\Models\AssessmentSession;
use App\Models\Organ;
use App\Models\User;
use App\Services\AI\Agents\Debrief;
use App\Services\AI\Agents\ExamDebriefAgent;
use App\Services\AI\Agents\QuizmasterAgent;
use App\Services\AI\Phrasebook;
use App\Services\Assessment\AssessmentService;
use App\Services\Assessment\AssessmentSessionService;
use App\Services\Assessment\OrganScore;
use App\Services\Assessment\SessionOptions;
use App\Services\Assessment\SessionResult;
use App\Services\Assessment\WeakStructure;
use App\Support\I18n\Phrase;
use Illuminate\Database\Eloquent\Builder;

/**
 * Glue between the AI agents and assessment sessions (handover 18 C3).
 *
 *  - startPractice(): the Quizmaster writes questions for this student, the
 *    published bank tops the paper up if it came back short, and the result is
 *    an ordinary practice-mode AssessmentSession (scope `ai`) the exam player
 *    can run. Answer keys stay where they always are; nothing here returns one.
 *  - debrief(): the Examiner reads a finished session's aggregates. Only the
 *    scores, per-organ rows, weak structures and integrity summary are passed —
 *    never the per-question review list.
 *
 * Takes the User and typed input (invariant 1); Eloquent only (invariant 6).
 */
final class AgentSessionService
{
    public function __construct(
        private readonly QuizmasterAgent $quizmaster,
        private readonly ExamDebriefAgent $examiner,
        private readonly AssessmentSessionService $sessions,
        private readonly AssessmentService $assessment,
    ) {}

    /**
     * @throws NoQuestionsAvailableException when neither the Quizmaster nor the bank has anything to ask
     */
    public function startPractice(User $user, PracticeRequestData $data, string $locale = 'en'): PracticeSession
    {
        /** @var Organ $organ */
        $organ = Organ::query()->published()->where('slug', $data->organSlug)->firstOrFail();

        $structure = $data->structureId === null
            ? null
            : $organ->publishedStructures()->whereKey($data->structureId)->first();

        $count = max(PracticeRequestData::MIN_COUNT, min($data->count, PracticeRequestData::MAX_COUNT));

        $batch = $this->quizmaster->generateBatch(
            $user,
            $organ,
            $structure instanceof AnatomicalStructure ? $structure : null,
            $count,
            locale: $locale,
        );
        $generatedIds = array_slice($batch->questionIds, 0, $count);

        $ids = [...$generatedIds, ...$this->topUp($organ, $structure instanceof AnatomicalStructure ? $structure : null, $generatedIds, $count - count($generatedIds))];

        if ($ids === []) {
            throw new NoQuestionsAvailableException(Phrasebook::text('practice.none', $locale));
        }

        // Titled in the student's language, like every generated session title
        // (AssessmentSessionService::defaultTitle): a Bangla reader should not
        // see an English heading over Bangla questions.
        $focus = $structure instanceof AnatomicalStructure ? $structure : $organ;
        $focusName = $focus->translated('name', $locale);

        $session = $this->sessions->startWithQuestions($user, $ids, new SessionOptions(
            mode: AssessmentMode::Practice,
            scopeType: AssessmentScope::Ai,
            scopeSlug: $organ->slug,
            questionCount: min(count($ids), SessionOptions::MAX_QUESTIONS),
            title: Phrase::get('exams.title.ai', ['scope' => is_string($focusName) ? $focusName : $focus->name], $locale),
        ));

        $inPaper = $session->answers()->pluck('question_id')->map(static fn (mixed $id): int => (int) $id)->all();

        return new PracticeSession(
            session: $session,
            generated: count(array_intersect($generatedIds, $inPaper)),
            source: $batch->source,
        );
    }

    /**
     * The Examiner's debrief of the student's own finished session.
     *
     * @throws ResultNotReadyException while the session is still in progress
     */
    public function debrief(User $user, AssessmentSession $session, string $locale = 'en'): Debrief
    {
        return $this->examiner->debrief(
            $user,
            $this->aggregates($this->sessions->result($user, $session, $locale)),
            $locale,
        );
    }

    /**
     * Published bank questions for the organ, the focused structure's first.
     *
     * @param  list<int>  $exclude
     * @return list<int>
     */
    private function topUp(Organ $organ, ?AnatomicalStructure $structure, array $exclude, int $needed): array
    {
        if ($needed < 1) {
            return [];
        }

        $pool = $this->assessment->answerableQuestionsQuery()
            ->where('organ_id', $organ->getKey())
            ->when($exclude !== [], static fn (Builder $query): Builder => $query->whereNotIn('id', $exclude))
            ->get(['id', 'correct_structure_id'])
            ->shuffle();

        if ($structure instanceof AnatomicalStructure) {
            $pool = $pool->sortByDesc(
                static fn ($question): int => (int) $question->correct_structure_id === (int) $structure->getKey() ? 1 : 0,
            );
        }

        return $pool->take($needed)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
    }

    /**
     * The C2 `Result` aggregates, camelCase, without the per-question review.
     *
     * @return array<string, mixed>
     */
    private function aggregates(SessionResult $result): array
    {
        return [
            'title' => $result->session->title,
            'score' => $result->score,
            'maxScore' => $result->maxScore,
            'percent' => $result->percent,
            'passed' => $result->passed,
            'passMark' => $result->session->pass_mark,
            'byOrgan' => array_map(static fn (OrganScore $organ): array => [
                'slug' => $organ->slug,
                'name' => $organ->name,
                'correct' => $organ->correct,
                'total' => $organ->total,
                'percent' => $organ->percent(),
            ], $result->byOrgan),
            'weakStructures' => array_map(static fn (WeakStructure $structure): array => [
                'id' => $structure->id,
                'name' => $structure->name,
                'organSlug' => $structure->organSlug,
                'missed' => $structure->missed,
            ], $result->weakStructures),
            'integrity' => [
                'eventCount' => $result->integrity->eventCount,
                'flagged' => $result->integrity->flagged,
            ],
        ];
    }
}
