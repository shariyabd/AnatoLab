<?php

declare(strict_types=1);

namespace App\Http\Requests\Flashcards;

use App\Enums\FlashcardGrade;
use Illuminate\Validation\Rule;

/** `POST /api/v1/flashcards/{id}/review` `{grade: again|hard|good|easy}` */
final class ReviewFlashcardRequest extends FlashcardRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'grade' => ['required', 'string', Rule::enum(FlashcardGrade::class)],
        ];
    }

    public function grade(): FlashcardGrade
    {
        return FlashcardGrade::from((string) $this->validated('grade'));
    }
}
