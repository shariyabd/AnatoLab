<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TourProgressStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One student's place in one tour (handover 31). Written only by
 * TourProgressService and TourAssessmentService.
 *
 * @property int $id
 * @property int $user_id
 * @property int $tour_id
 * @property TourProgressStatus $status
 * @property string|null $current_stop_key
 * @property list<string> $completed_stop_keys
 * @property int|null $assessment_session_id
 * @property \Illuminate\Support\Carbon $started_at
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read User $user
 * @property-read Tour $tour
 * @property-read AssessmentSession|null $assessmentSession
 */
class TourProgress extends Model
{
    protected $table = 'tour_progress';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'tour_id',
        'status',
        'current_stop_key',
        'completed_stop_keys',
        'assessment_session_id',
        'started_at',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TourProgressStatus::class,
            'completed_stop_keys' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Tour, $this>
     */
    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    /**
     * @return BelongsTo<AssessmentSession, $this>
     */
    public function assessmentSession(): BelongsTo
    {
        return $this->belongsTo(AssessmentSession::class);
    }
}
