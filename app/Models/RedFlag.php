<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReviewStatus;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A warning sign that means "get help now" (handover 36).
 *
 * State only. Sourced like a statement, reviewed by a human like a statement.
 * `body_system_id` null = a general flag.
 *
 * @property int $id
 * @property string $slug
 * @property int|null $body_system_id
 * @property string $label
 * @property string $description
 * @property string $action_text
 * @property int $health_source_id
 * @property ReviewStatus $review_status
 * @property list<string>|null $regions ISO 3166-1 alpha-2 codes; null = everywhere
 * @property int $position
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read BodySystem|null $bodySystem
 * @property-read HealthSource $source
 */
class RedFlag extends Model
{
    /** @use HasFactory<\Database\Factories\RedFlagFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * `review_status` is absent: it changes only through HealthReviewService.
     *
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'body_system_id',
        'label',
        'description',
        'action_text',
        'health_source_id',
        'regions',
        'position',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'review_status' => 'draft',
        'position' => 0,
    ];

    /**
     * @return list<string>
     */
    public function translatable(): array
    {
        return ['label', 'description', 'action_text'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'review_status' => ReviewStatus::class,
            'regions' => 'array',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<BodySystem, $this>
     */
    public function bodySystem(): BelongsTo
    {
        return $this->belongsTo(BodySystem::class);
    }

    /**
     * @return BelongsTo<HealthSource, $this>
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(HealthSource::class, 'health_source_id');
    }
}
