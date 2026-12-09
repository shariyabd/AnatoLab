<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\HealthAgeBand;
use App\Enums\NutritionRole;
use App\Enums\ReviewStatus;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One sourced health statement (handover 36).
 *
 * State only. Statements are never written by an agent: they arrive from data
 * files that cite a source, and only a human approves them (final PRD program
 * §2 rule 8). HealthContentService is the only read path a learner reaches.
 *
 * @property int $id
 * @property string|null $key data-file identifier
 * @property int $health_topic_id
 * @property string $body English; Bangla in content_translations
 * @property NutritionRole|null $nutrition_role
 * @property HealthAgeBand $age_band
 * @property list<string>|null $regions ISO 3166-1 alpha-2 codes; null = everywhere
 * @property int $health_source_id
 * @property string $evidence_reference
 * @property int $content_version
 * @property ReviewStatus $review_status
 * @property \Illuminate\Support\Carbon|null $reviewed_at
 * @property int|null $reviewed_by
 * @property string|null $review_notes
 * @property string|null $approved_body the English body at the last approval
 * @property int $position
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read HealthTopic $topic
 * @property-read HealthSource $source
 * @property-read User|null $reviewer
 */
class HealthStatement extends Model
{
    /** @use HasFactory<\Database\Factories\HealthStatementFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * Review columns are deliberately absent: they change only through
     * HealthReviewService (or the seeder, from a human-written review block).
     *
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'health_topic_id',
        'body',
        'nutrition_role',
        'age_band',
        'regions',
        'health_source_id',
        'evidence_reference',
        'position',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'age_band' => 'all',
        'review_status' => 'draft',
        'content_version' => 1,
        'position' => 0,
    ];

    /**
     * @return list<string>
     */
    public function translatable(): array
    {
        return ['body'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nutrition_role' => NutritionRole::class,
            'age_band' => HealthAgeBand::class,
            'regions' => 'array',
            'content_version' => 'integer',
            'review_status' => ReviewStatus::class,
            'reviewed_at' => 'datetime',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<HealthTopic, $this>
     */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(HealthTopic::class, 'health_topic_id');
    }

    /**
     * @return BelongsTo<HealthSource, $this>
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(HealthSource::class, 'health_source_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @param  Builder<$this>  $query
     * @param  list<ReviewStatus>  $statuses
     * @return Builder<$this>
     */
    public function scopeInStatus(Builder $query, array $statuses): Builder
    {
        return $query->whereIn('review_status', array_map(static fn (ReviewStatus $s): string => $s->value, $statuses));
    }
}
