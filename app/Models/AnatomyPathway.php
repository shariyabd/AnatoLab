<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PathwayKind;
use App\Models\Concerns\HasTranslations;
use App\Observers\AnatomyPathwayObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An ordered route through the body — blood flow, airway, digestion
 * (handover 20).
 *
 * State only. The step order is the truth every consumer (Show Me, stories,
 * trace questions) relies on, so `steps()` always orders by `position` and
 * never by id.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property PathwayKind $kind
 * @property int|null $organ_id
 * @property int|null $body_system_id
 * @property string|null $description
 * @property array<string, list<string>>|null $aliases `{en: [...], bn: [...]}`
 * @property bool $is_published
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Organ|null $organ
 * @property-read BodySystem|null $bodySystem
 * @property-read \Illuminate\Database\Eloquent\Collection<int, AnatomyPathwayStep> $steps
 */
#[ObservedBy(AnatomyPathwayObserver::class)]
class AnatomyPathway extends Model
{
    /** @use HasFactory<\Database\Factories\AnatomyPathwayFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'name',
        'kind',
        'organ_id',
        'body_system_id',
        'description',
        'aliases',
        'is_published',
    ];

    /**
     * @return list<string>
     */
    public function translatable(): array
    {
        return ['name', 'description'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => PathwayKind::class,
            'aliases' => 'array',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return HasMany<AnatomyPathwayStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(AnatomyPathwayStep::class, 'pathway_id')->orderBy('position');
    }

    /**
     * @return BelongsTo<Organ, $this>
     */
    public function organ(): BelongsTo
    {
        return $this->belongsTo(Organ::class);
    }

    /**
     * @return BelongsTo<BodySystem, $this>
     */
    public function bodySystem(): BelongsTo
    {
        return $this->belongsTo(BodySystem::class);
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
