<?php

declare(strict_types=1);

namespace App\Http\Requests\Flashcards;

use App\Services\Progress\FlashcardService;

/** `GET /api/v1/flashcards/due?limit=` */
final class DueFlashcardsRequest extends FlashcardRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.FlashcardService::MAX_DUE_LIMIT],
        ];
    }

    public function limit(): int
    {
        $limit = $this->validated('limit');

        return is_numeric($limit) ? (int) $limit : FlashcardService::DEFAULT_DUE_LIMIT;
    }
}
