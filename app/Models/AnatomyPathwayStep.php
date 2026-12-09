<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Observers\AnatomyPathwayObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One step of an anatomy pathway (handover 20).
 *
 * A null `structure_id` is a whole-organ step ("the lungs"). `organ_id` is
 * always set, and when a structure is set it is that structure's organ.
 *
 * @property int $id
 * @property int $pathway_id
 * @property int $position
 * @property int|null $structure_id
 * @property int $organ_id
 * @property string|null $caption
 * @property string|null $edge_label Label of the edge to the next step.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read AnatomyPathway $pathway
 * @property-read AnatomicalStructure|null $structure
 * @property-read Organ $organ
 */
#[ObservedBy(AnatomyPathwayObserver::class)]
class AnatomyPathwayStep extends Model
{
    /** @use HasFactory<\Database\Factories\AnatomyPathwayStepFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'pathway_id',
        'position',
        'structure_id',
        'organ_id',
        'caption',
        'edge_label',
    ];

    /**
     * @return list<string>
     */
    public function translatable(): array
    {
        return ['caption', 'edge_label'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AnatomyPathway, $this>
     */
    public function pathway(): BelongsTo
    {
        return $this->belongsTo(AnatomyPathway::class, 'pathway_id');
    }

    /**
     * @return BelongsTo<AnatomicalStructure, $this>
     */
    public function structure(): BelongsTo
    {
        return $this->belongsTo(AnatomicalStructure::class, 'structure_id');
    }

    /**
     * @return BelongsTo<Organ, $this>
     */
    public function organ(): BelongsTo
    {
        return $this->belongsTo(Organ::class);
    }
}
