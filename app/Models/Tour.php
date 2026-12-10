<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A guided anatomy tour (handover 31): seeded, ordered stops on one organ,
 * ending with a fixed practice question set.
 *
 * State only. `stops()` and `questions()` always order by `position`: the
 * authored order is the tour.
 *
 * @property int $id
 * @property string $slug
 * @property int $organ_id
 * @property string $title
 * @property string|null $summary
 * @property array<string, list<string>>|null $aliases `{en: [...], bn: [...]}`
 * @property bool $is_published
 * @property int $position
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Organ $organ
 * @property-read \Illuminate\Database\Eloquent\Collection<int, TourStop> $stops
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Question> $questions
 */
class Tour extends Model
{
    /** @use HasFactory<\Database\Factories\TourFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'organ_id',
        'title',
        'summary',
        'aliases',
        'is_published',
        'position',
    ];

    /**
     * @return list<string>
     */
    public function translatable(): array
    {
        return ['title', 'summary'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aliases' => 'array',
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
     * @return HasMany<TourStop, $this>
     */
    public function stops(): HasMany
    {
        return $this->hasMany(TourStop::class)->orderBy('position');
    }

    /**
     * The fixed closing question set, in position order.
     *
     * @return BelongsToMany<Question, $this>
     */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'tour_questions')
            ->withPivot('position')
            ->orderByPivot('position');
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
