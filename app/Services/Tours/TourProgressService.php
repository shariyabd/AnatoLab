<?php

declare(strict_types=1);

namespace App\Services\Tours;

use App\Enums\AssessmentStatus;
use App\Enums\LearningEventType;
use App\Enums\TourProgressStatus;
use App\Enums\TourStopKind;
use App\Models\AssessmentSession;
use App\Models\Tour;
use App\Models\TourProgress;
use App\Models\TourStop;
use App\Models\User;
use App\Services\Progress\AnalyticsService;
use App\Services\Progress\LearningEventData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * A student's place in a tour (handover 31): where they are, what they have
 * finished, and the one-time `tour_completed` record.
 *
 * Takes the student and the locale as arguments; never reads the request.
 */
final class TourProgressService
{
    public function __construct(
        private readonly TourStopComposer $composer,
        private readonly AnalyticsService $analytics,
    ) {}

    /**
     * Begin (or begin again). Idempotent: an in-progress row is returned as
     * it is; a completed row is reopened at the first stop, keeping
     * `completed_at` so the completion is never recorded twice.
     */
    public function start(User $user, Tour $tour): TourProgress
    {
        $row = $this->rowFor($user, $tour);

        if ($row->status === TourProgressStatus::Completed) {
            $row->forceFill([
                'status' => TourProgressStatus::InProgress,
                'current_stop_key' => $this->firstKey($tour),
                'completed_stop_keys' => [],
            ])->save();
        }

        return $row;
    }

    /**
     * @throws InvalidArgumentException for a key that is not one of the tour's stops
     */
    public function reachStop(User $user, Tour $tour, string $stopKey): TourProgress
    {
        $this->assertStop($tour, $stopKey);
        $row = $this->rowFor($user, $tour);
        $row->forceFill(['current_stop_key' => $stopKey])->save();

        return $row;
    }

    /**
     * @throws InvalidArgumentException for a key that is not one of the tour's stops
     */
    public function completeStop(User $user, Tour $tour, string $stopKey): TourProgress
    {
        $this->assertStop($tour, $stopKey);
        $row = $this->rowFor($user, $tour);
        $done = $row->completed_stop_keys;

        if (! in_array($stopKey, $done, true)) {
            $done[] = $stopKey;
        }

        $row->forceFill(['completed_stop_keys' => $done, 'current_stop_key' => $stopKey])->save();

        return $row;
    }

    /**
     * Finish the tour. Requires every stop that is available now to be done,
     * and — when the check is available — the student's own tour session to
     * be submitted. Records `tour_completed` on the first completion only.
     *
     * @throws TourNotFinishedException
     */
    public function complete(User $user, Tour $tour, string $locale): TourProgress
    {
        $row = $this->rowFor($user, $tour);
        $organ = $tour->organ;
        $done = $row->completed_stop_keys;
        $assessed = false;

        foreach ($this->stops($tour) as $stop) {
            $view = $this->composer->compose($user, $stop, $organ, $locale);

            if (! $view->available) {
                continue;
            }

            if ($stop->kind === TourStopKind::Assessment) {
                if (! $this->submitted($user, $row)) {
                    throw new TourNotFinishedException;
                }

                $assessed = true;

                continue;
            }

            if (! in_array($stop->key, $done, true)) {
                throw new TourNotFinishedException;
            }
        }

        return DB::transaction(function () use ($user, $tour, $row, $assessed): TourProgress {
            /** @var TourProgress $locked */
            $locked = TourProgress::query()->whereKey($row->id)->lockForUpdate()->firstOrFail();
            $first = $locked->completed_at === null;

            $locked->forceFill([
                'status' => TourProgressStatus::Completed,
                'completed_at' => $locked->completed_at ?? now(),
            ])->save();

            if ($first) {
                $this->analytics->record($user, [new LearningEventData(
                    type: LearningEventType::TourCompleted,
                    occurredAt: CarbonImmutable::now(),
                    contextType: 'tour',
                    contextId: (int) $tour->id,
                    payload: ['assessed' => $assessed],
                )]);
            }

            return $locked;
        });
    }

    /** The student's row for the tour, created in progress when missing. */
    public function rowFor(User $user, Tour $tour): TourProgress
    {
        $row = TourProgress::query()
            ->where('user_id', $user->getKey())
            ->where('tour_id', $tour->id)
            ->first();

        if ($row instanceof TourProgress) {
            return $row;
        }

        return TourProgress::query()->create([
            'user_id' => (int) $user->getKey(),
            'tour_id' => $tour->id,
            'status' => TourProgressStatus::InProgress,
            'current_stop_key' => $this->firstKey($tour),
            'completed_stop_keys' => [],
            'started_at' => now(),
        ]);
    }

    /** The student's row, or null before they start. */
    public function find(User $user, Tour $tour): ?TourProgress
    {
        return TourProgress::query()
            ->where('user_id', $user->getKey())
            ->where('tour_id', $tour->id)
            ->with('assessmentSession')
            ->first();
    }

    private function submitted(User $user, TourProgress $row): bool
    {
        if ($row->assessment_session_id === null) {
            return false;
        }

        return AssessmentSession::query()
            ->forUser($user)
            ->whereKey($row->assessment_session_id)
            ->where('status', AssessmentStatus::Submitted)
            ->exists();
    }

    private function assertStop(Tour $tour, string $stopKey): void
    {
        if (! $tour->stops()->where('key', $stopKey)->exists()) {
            throw new InvalidArgumentException("Tour [{$tour->slug}] has no stop [{$stopKey}].");
        }
    }

    private function firstKey(Tour $tour): ?string
    {
        $key = $tour->stops()->value('key');

        return is_string($key) ? $key : null;
    }

    /**
     * @return iterable<TourStop>
     */
    private function stops(Tour $tour): iterable
    {
        return $tour->stops()->with('pathway')->get()
            ->each(static fn (TourStop $stop): TourStop => $stop->setRelation('tour', $tour));
    }
}
