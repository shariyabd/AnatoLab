<?php

declare(strict_types=1);

namespace App\Http\Resources\Assessment;

use App\Enums\AssessmentMode;
use App\Enums\QuestionType;
use App\Http\Resources\Anatomy\OrganResource;
use App\Http\Resources\Concerns\TranslatesContent;
use App\Models\AssessmentSessionAnswer;
use App\Models\QuestionOption;
use App\Services\Assessment\AssessmentSessionService;
use App\Services\Assessment\SessionView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The `Session` payload of handover 18, C2 — the question paper.
 *
 * **Carries no correctness of any kind** (invariant 4). Every key is written
 * out rather than spread from a model, exactly as QuestionResource does, and
 * `answers` exposes only whether a slot was answered and whether it is
 * flagged — never `was_correct`, never the selection. Practice feedback and the
 * post-submit Result are the only places an answer is revealed, and neither is
 * built here. Tests\Feature\Exams\SessionAnswerKeyTest asserts it.
 *
 * `organs` and `answers` are JSON objects keyed by slug and question id; they
 * are cast to objects so an empty map still serialises as `{}`.
 *
 * @property-read SessionView $resource
 */
final class AssessmentSessionResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        $session = $this->resource->session;
        $locale = self::locale();
        $practice = $session->mode === AssessmentMode::Practice;

        $answers = [];

        foreach ($this->resource->slots as $slot) {
            if ($slot->answered_at !== null || $slot->flagged) {
                $answers[(string) $slot->question_id] = [
                    'answered' => $slot->answered_at !== null,
                    'flagged' => $slot->flagged,
                ];
            }
        }

        $organs = [];

        foreach ($this->resource->organs as $slug => $organ) {
            $organs[$slug] = new OrganResource($organ);
        }

        return [
            'id' => $session->uuid,
            'title' => $session->title,
            'mode' => $session->mode->value,
            'status' => $session->status->value,
            'passMark' => $session->pass_mark,
            'timeLimitSeconds' => $session->time_limit_seconds,
            'startedAt' => $session->started_at->toIso8601String(),
            'expiresAt' => $session->expires_at?->toIso8601String(),
            'remainingSeconds' => AssessmentSessionService::remainingSeconds($session),
            'proctored' => $session->proctored,
            // A proctored exam's clock waits for the consent check (begin).
            'awaitingStart' => AssessmentSessionService::awaitingStart($session),
            'notice' => $this->resource->notice,
            'questions' => $this->resource->slots->map(
                static fn (AssessmentSessionAnswer $slot): array => [
                    'id' => (string) $slot->question->id,
                    'type' => $slot->question->type->value,
                    'question' => $slot->question->translated('question'),
                    'difficulty' => $slot->question->difficulty,
                    'organSlug' => $slot->question->organ->slug ?? null,
                    // Practice only: an exam offers no help.
                    'hint' => $practice ? QuestionResource::hintFor($slot->question->metadata, $locale) : null,
                    'options' => $slot->question->type === QuestionType::Mcq
                        // Stable hash order, not authored order, which often puts the key first.
                        ? $slot->question->options
                            ->sortBy(static fn (QuestionOption $option): int => crc32($slot->question_id.':'.$option->id))
                            ->map(static fn (QuestionOption $option): array => [
                                'id' => (string) $option->id,
                                'label' => $option->translated('label'),
                                'value' => $option->value,
                            ])->values()->all()
                        : [],
                ],
            )->values()->all(),
            'organs' => (object) $organs,
            'answers' => (object) $answers,
        ];
    }
}
