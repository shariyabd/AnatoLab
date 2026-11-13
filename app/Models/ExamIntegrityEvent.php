<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\IntegrityEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One observation from the client-side proctor. Append-only.
 *
 * @property int $id
 * @property int $assessment_session_id
 * @property IntegrityEventType $type
 * @property array<string, mixed>|null $detail
 * @property \Illuminate\Support\Carbon $occurred_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read AssessmentSession $session
 */
class ExamIntegrityEvent extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'type',
        'detail',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => IntegrityEventType::class,
            'detail' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AssessmentSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AssessmentSession::class, 'assessment_session_id');
    }
}
