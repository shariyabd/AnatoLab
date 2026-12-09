<?php

declare(strict_types=1);

namespace App\Services\AI\Context;

use App\Enums\TutorIntent;
use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\User;

/**
 * Assembles a PointContext from already-resolved models (handover 22).
 *
 * Takes the user, the subject and the lesson as arguments and reads nothing
 * from the request (invariant 1). Every name is in the student's language,
 * falling back to English, as everywhere else the tutor names things.
 */
final class PointContextBuilder
{
    public function build(
        User $user,
        ?Organ $organ = null,
        ?AnatomicalStructure $structure = null,
        ?Lesson $lesson = null,
        ?ViewContext $view = null,
        ?TutorIntent $intent = null,
        string $locale = 'en',
    ): PointContext {
        $organ ??= $structure?->organ;
        $system = $organ?->bodySystem;

        return new PointContext(
            bodySystem: $system instanceof BodySystem ? $this->nameIn($system, 'name', $locale) : null,
            organName: $organ instanceof Organ ? $this->nameIn($organ, 'name', $locale) : null,
            structureName: $structure instanceof AnatomicalStructure ? $this->nameIn($structure, 'name', $locale) : null,
            lessonTitle: $this->lessonTitle($lesson, $locale),
            view: $view,
            learnerLevel: $user->education_level->value,
            intent: $intent,
        );
    }

    /** The lesson's title in the student's language, else English. */
    public function lessonTitle(?Lesson $lesson, string $locale): ?string
    {
        return $lesson instanceof Lesson ? $this->nameIn($lesson, 'title', $locale) : null;
    }

    private function nameIn(Organ|AnatomicalStructure|BodySystem|Lesson $model, string $field, string $locale): ?string
    {
        $value = $model->translated($field, $locale);

        if (is_string($value) && trim($value) !== '') {
            return $value;
        }

        $own = $model->getAttribute($field);

        return is_string($own) && trim($own) !== '' ? $own : null;
    }
}
