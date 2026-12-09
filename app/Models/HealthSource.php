<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\HealthSourceType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One entry in the health source register (handover 36).
 *
 * State only. `trust_tier`: 1 = government / clinical guideline,
 * 2 = major institution or peer-reviewed, 3 = general reference.
 *
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $publisher
 * @property string $url
 * @property HealthSourceType $source_type
 * @property int $trust_tier
 * @property \Illuminate\Support\Carbon $accessed_at
 * @property string|null $licence_note
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, HealthStatement> $statements
 * @property-read \Illuminate\Database\Eloquent\Collection<int, RedFlag> $redFlags
 */
class HealthSource extends Model
{
    /** @use HasFactory<\Database\Factories\HealthSourceFactory> */
    use HasFactory;

    public const TRUST_TIERS = [1, 2, 3];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'title',
        'publisher',
        'url',
        'source_type',
        'trust_tier',
        'accessed_at',
        'licence_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_type' => HealthSourceType::class,
            'trust_tier' => 'integer',
            'accessed_at' => 'date',
        ];
    }

    /**
     * @return HasMany<HealthStatement, $this>
     */
    public function statements(): HasMany
    {
        return $this->hasMany(HealthStatement::class);
    }

    /**
     * @return HasMany<RedFlag, $this>
     */
    public function redFlags(): HasMany
    {
        return $this->hasMany(RedFlag::class);
    }
}
