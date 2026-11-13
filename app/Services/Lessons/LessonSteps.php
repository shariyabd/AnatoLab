<?php

declare(strict_types=1);

namespace App\Services\Lessons;

use App\Enums\LessonStepType;
use App\Models\Lesson;
use App\Support\I18n\LocalizedJson;

/**
 * A lesson's `content` read back as an ordered list of recognised steps.
 *
 * The one place `lessons.content` is interpreted structurally. Both the
 * Resource that ships the steps and the service that grades a knowledge check
 * need to agree on what "step 4" means, and they only can if they number the
 * steps the same way — so the numbering lives here, once.
 *
 * A step whose type LessonStepType does not recognise is dropped and the rest
 * are renumbered contiguously. `content` is a JSON column an admin tool
 * writes, and a type with no component would otherwise render nothing in the
 * middle of a lesson.
 */
final class LessonSteps
{
    /**
     * @return list<array{index: int, type: LessonStepType, title: string, payload: array<array-key, mixed>}>
     */
    public static function of(Lesson $lesson, string $locale = 'en'): array
    {
        // Prose from the locale's copy, structure (types, references,
        // structure slugs) always from the English row (handover 19, C3).
        $content = LocalizedJson::field($lesson, 'content', $locale);
        $raw = is_array($content) ? ($content['steps'] ?? null) : null;

        if (! is_array($raw)) {
            return [];
        }

        $steps = [];

        foreach ($raw as $step) {
            if (! is_array($step)) {
                continue;
            }

            $type = is_string($step['type'] ?? null) ? LessonStepType::tryFrom($step['type']) : null;

            if ($type === null) {
                continue;
            }

            $payload = $step['payload'] ?? [];

            $steps[] = [
                'index' => count($steps),
                'type' => $type,
                'title' => is_string($step['title'] ?? null) ? $step['title'] : $type->label(),
                'payload' => is_array($payload) ? $payload : [],
            ];
        }

        return $steps;
    }
}
