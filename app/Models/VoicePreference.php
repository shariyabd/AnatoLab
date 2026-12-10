<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A learner's voice settings (handover 23). State only; the rules live in
 * App\Services\Voice\VoicePreferenceService.
 *
 * @property int $id
 * @property int $user_id
 * @property string|null $voice_uri
 * @property string|null $gender female|male|any
 * @property string $rate decimal string, 0.75–1.25
 * @property string $mode toggle|hold|continuous
 * @property bool $auto_read
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read User $user
 */
class VoicePreference extends Model
{
    public const GENDERS = ['female', 'male', 'any'];

    public const MODES = ['toggle', 'hold', 'continuous'];

    public const MIN_RATE = 0.75;

    public const MAX_RATE = 1.25;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'voice_uri',
        'gender',
        'rate',
        'mode',
        'auto_read',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'rate' => '1.00',
        'mode' => 'toggle',
        'auto_read' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
            'auto_read' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
