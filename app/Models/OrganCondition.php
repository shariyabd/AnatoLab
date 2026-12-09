<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ConditionCategory;
use App\Enums\PathologyPreset;
use App\Enums\ReviewStatus;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A condition shown side by side with the healthy organ (handover 19, C4).
 *
 * State only. `visual_preset` is a C5 pathology preset and the picture it
 * produces is illustrative (decision D4). Text and JSON columns are English;
 * Bangla is in content_translations (contract C3).
 *
 * @property int $id
 * @property int $organ_id
 * @property string $slug
 * @property string $name
 * @property ConditionCategory $category
 * @property PathologyPreset $visual_preset
 * @property float $intensity 0–1
 * @property string|null $target_structure a model node name, `<organ>__<structure>`
 * @property string $summary
 * @property list<string> $causes
 * @property list<string> $signs
 * @property list<string> $prevention
 * @property string|null $mechanism
 * @property string|null $diagnosis_overview
 * @property list<string>|null $treatment_categories
 * @property list<string>|null $seek_help
 * @property ReviewStatus $review_status `unreviewed` for rows written before handover 36
 * @property bool $is_published
 * @property int $position
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Organ $organ
 */
class OrganCondition extends Model
{
    /** @use HasFactory<\Database\Factories\OrganConditionFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organ_id',
        'slug',
        'name',
        'category',
        'visual_preset',
        'intensity',
        'target_structure',
        'summary',
        'causes',
        'signs',
        'prevention',
        'mechanism',
        'diagnosis_overview',
        'treatment_categories',
        'seek_help',
        'review_status',
        'is_published',
        'position',
    ];

    /**
     * @return list<string>
     */
    public function translatable(): array
    {
        return ['name', 'summary', 'causes', 'signs', 'prevention', 'mechanism', 'diagnosis_overview', 'treatment_categories', 'seek_help'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ConditionCategory::class,
            'visual_preset' => PathologyPreset::class,
            'intensity' => 'float',
            'causes' => 'array',
            'signs' => 'array',
            'prevention' => 'array',
            'treatment_categories' => 'array',
            'seek_help' => 'array',
            'review_status' => ReviewStatus::class,
            'is_published' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Organ, $this>
     */
    public function organ(): BelongsTo
    {
        return $this->belongsTo(Organ::class);
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }
}
