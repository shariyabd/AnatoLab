<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An organ telling its own story (handover 19, contract C4).
 *
 * State only. The columns are English; Bangla lives in content_translations
 * and is read through HasTranslations (contract C3). JSON columns are read
 * through App\Support\I18n\LocalizedJson so icons and channels always come
 * from the English row and only the prose is translated.
 *
 * @property int $id
 * @property int $organ_id
 * @property string $how_it_works
 * @property list<array{icon: string, title: string, detail: string}> $needs
 * @property list<array{icon: string, title: string, detail: string}> $harms
 * @property list<array{partner: string, organ?: string|null, channel: string, message: string}> $communication
 * @property string $narration
 * @property list<array{label: string, value: string}>|null $daily_numbers
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Organ $organ
 */
class OrganStory extends Model
{
    /** @use HasFactory<\Database\Factories\OrganStoryFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organ_id',
        'how_it_works',
        'needs',
        'harms',
        'communication',
        'narration',
        'daily_numbers',
    ];

    /**
     * @return list<string>
     */
    public function translatable(): array
    {
        return ['how_it_works', 'needs', 'harms', 'communication', 'narration', 'daily_numbers'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'needs' => 'array',
            'harms' => 'array',
            'communication' => 'array',
            'daily_numbers' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Organ, $this>
     */
    public function organ(): BelongsTo
    {
        return $this->belongsTo(Organ::class);
    }
}
