<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TourStopKind;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One stop of a tour (handover 31). Which source column applies depends on
 * `kind`; the stop holds references only, and TourStopComposer turns them
 * into content for one student.
 *
 * @property int $id
 * @property int $tour_id
 * @property int $position
 * @property string $key
 * @property TourStopKind $kind
 * @property string $title
 * @property string|null $intro
 * @property int|null $pathway_id
 * @property list<string>|null $structure_slugs
 * @property list<string>|null $health_topics HealthTopicType values
 * @property int $estimated_seconds
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Tour $tour
 * @property-read AnatomyPathway|null $pathway
 */
class TourStop extends Model
{
    /** @use HasFactory<\Database\Factories\TourStopFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tour_id',
        'position',
        'key',
        'kind',
        'title',
        'intro',
        'pathway_id',
        'structure_slugs',
        'health_topics',
        'estimated_seconds',
    ];

    /**
     * @return list<string>
     */
    public function translatable(): array
    {
        return ['title', 'intro'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => TourStopKind::class,
            'position' => 'integer',
            'structure_slugs' => 'array',
            'health_topics' => 'array',
            'estimated_seconds' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Tour, $this>
     */
    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    /**
     * @return BelongsTo<AnatomyPathway, $this>
     */
    public function pathway(): BelongsTo
    {
        return $this->belongsTo(AnatomyPathway::class, 'pathway_id');
    }
}
