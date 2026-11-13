<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AssessmentMode;
use App\Enums\AssessmentScope;
use App\Enums\AssessmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A practice round or an exam (handover 18, C2).
 *
 * State only. Selection, grading, expiry and certification all live in
 * App\Services\Assessment\AssessmentSessionService. `user_id`, the status and
 * every score column are deliberately not fillable: ownership comes from the
 * service's User argument and the verdict from the grader.
 *
 * @property int $id
 * @property string $uuid
 * @property int $user_id
 * @property AssessmentMode $mode
 * @property AssessmentScope $scope_type
 * @property string|null $scope_slug
 * @property string $title
 * @property int|null $difficulty
 * @property int $question_count
 * @property int $pass_mark
 * @property int|null $time_limit_seconds
 * @property bool $proctored
 * @property AssessmentStatus $status
 * @property \Illuminate\Support\Carbon $started_at
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property \Illuminate\Support\Carbon|null $submitted_at
 * @property int|null $score
 * @property int|null $max_score
 * @property string|null $percent
 * @property bool|null $passed
 * @property bool $flagged
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read User $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, AssessmentSessionAnswer> $answers
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ExamIntegrityEvent> $integrityEvents
 * @property-read Certificate|null $certificate
 */
class AssessmentSession extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'mode',
        'scope_type',
        'scope_slug',
        'title',
        'difficulty',
        'question_count',
        'pass_mark',
        'time_limit_seconds',
        'proctored',
        'started_at',
        'expires_at',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => AssessmentMode::class,
            'scope_type' => AssessmentScope::class,
            'status' => AssessmentStatus::class,
            'difficulty' => 'integer',
            'question_count' => 'integer',
            'pass_mark' => 'integer',
            'time_limit_seconds' => 'integer',
            'proctored' => 'boolean',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'integer',
            'max_score' => 'integer',
            'passed' => 'boolean',
            'flagged' => 'boolean',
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
     * In the order the student sees them.
     *
     * @return HasMany<AssessmentSessionAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(AssessmentSessionAnswer::class)->orderBy('position');
    }

    /**
     * @return HasMany<ExamIntegrityEvent, $this>
     */
    public function integrityEvents(): HasMany
    {
        return $this->hasMany(ExamIntegrityEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    /**
     * @return HasOne<Certificate, $this>
     */
    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->getKey());
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeFinished(Builder $query): Builder
    {
        return $query->where('status', '!=', AssessmentStatus::InProgress);
    }
}
