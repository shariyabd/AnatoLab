<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One student's spaced-repetition card for one structure (contract C4).
 *
 * State only. The schedule is computed by App\Services\Progress\Sm2Scheduler
 * and written by App\Services\Progress\FlashcardService; this model neither
 * knows the algorithm nor depends on either (invariant 7).
 *
 * @property int $id
 * @property int $user_id
 * @property int $structure_id
 * @property float $ease
 * @property int $interval_days
 * @property int $repetitions
 * @property int $lapses
 * @property Carbon $due_at
 * @property Carbon|null $last_reviewed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read AnatomicalStructure $structure
 */
class FlashcardCard extends Model
{
    /** @use HasFactory<\Database\Factories\FlashcardCardFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'structure_id',
        'ease',
        'interval_days',
        'repetitions',
        'lapses',
        'due_at',
        'last_reviewed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ease' => 'float',
            'interval_days' => 'integer',
            'repetitions' => 'integer',
            'lapses' => 'integer',
            'due_at' => 'datetime',
            'last_reviewed_at' => 'datetime',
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
     * @return BelongsTo<AnatomicalStructure, $this>
     */
    public function structure(): BelongsTo
    {
        return $this->belongsTo(AnatomicalStructure::class, 'structure_id');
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
    public function scopeDueBy(Builder $query, DateTimeInterface $moment): Builder
    {
        return $query->where('due_at', '<=', $moment);
    }
}
