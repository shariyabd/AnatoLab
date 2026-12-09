<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ClassroomMemberRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One account's membership of one classroom (handover 44).
 *
 * A named model rather than a bare pivot: the row carries its own role and
 * join time, and handovers 45, 46 and 49 read it directly.
 *
 * @property int $id
 * @property int $classroom_id
 * @property int $user_id
 * @property ClassroomMemberRole $role
 * @property \Illuminate\Support\Carbon $joined_at
 * @property-read Classroom $classroom
 * @property-read User $user
 */
class ClassroomMember extends Model
{
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'classroom_id',
        'user_id',
        'role',
        'joined_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => ClassroomMemberRole::class,
            'joined_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The member's learning events, keyed through `user_id`, so a roster can
     * read each member's last activity in the same query.
     *
     * @return HasMany<LearningEvent, $this>
     */
    public function learningEvents(): HasMany
    {
        return $this->hasMany(LearningEvent::class, 'user_id', 'user_id');
    }
}
