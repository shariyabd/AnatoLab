<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A certificate for a passed exam, verifiable by its public code.
 *
 * Nothing is fillable: a certificate is issued by
 * AssessmentSessionService::submit() and by nothing else.
 *
 * @property int $id
 * @property string $code
 * @property int $user_id
 * @property int $assessment_session_id
 * @property string $title
 * @property string $scope_label
 * @property string $percent
 * @property string $holder_name
 * @property \Illuminate\Support\Carbon $issued_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read User $user
 * @property-read AssessmentSession $session
 */
class Certificate extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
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
     * @return BelongsTo<AssessmentSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AssessmentSession::class, 'assessment_session_id');
    }
}
