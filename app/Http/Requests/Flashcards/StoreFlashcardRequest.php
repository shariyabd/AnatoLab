<?php

declare(strict_types=1);

namespace App\Http\Requests\Flashcards;

use App\Enums\OrganStatus;
use App\Models\AnatomicalStructure;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * `POST /api/v1/flashcards` `{structure_id}`.
 *
 * Only a published structure of a published organ can become a card — the
 * review screen has to be able to draw it. A draft structure is rejected with
 * the same message as a missing one, so its existence is not confirmable.
 */
final class StoreFlashcardRequest extends FlashcardRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'structure_id' => [
                'required',
                'integer',
                'min:1',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    $exists = is_numeric($value) && AnatomicalStructure::query()
                        ->whereKey((int) $value)
                        ->where('is_published', true)
                        ->whereHas('organ', static fn (Builder $organ): Builder => $organ->where(
                            'status',
                            OrganStatus::Published,
                        ))
                        ->exists();

                    if (! $exists) {
                        $fail('That structure is not available.');
                    }
                },
            ],
        ];
    }

    public function structureId(): int
    {
        return (int) $this->validated('structure_id');
    }
}
