<?php

declare(strict_types=1);

namespace App\Services\AI\Prompt\Fragments;

use App\Services\AI\Context\PointContext;
use App\Services\AI\Context\ViewContext;
use App\Services\AI\Prompt\PromptContext;
use App\Services\AI\Prompt\PromptFragment;

/**
 * Where the student is pointing (handover 22): body system, organ, structure,
 * lesson, camera view and learner level.
 *
 * Every value is either a name read from the database or a closed-vocabulary
 * token validated by the FormRequest — never free text from the client.
 */
final class PointContextFragment implements PromptFragment
{
    public function key(): string
    {
        return 'point-context';
    }

    public function appliesTo(PromptContext $context): bool
    {
        return $context->point instanceof PointContext;
    }

    public function render(PromptContext $context): string
    {
        $point = $context->point;

        if (! $point instanceof PointContext) {
            return '';
        }

        $lines = [];

        foreach ([
            'Body system' => $point->bodySystem,
            'Organ' => $point->organName,
            'Selected structure' => $point->structureName,
            'Current lesson' => $point->lessonTitle,
        ] as $label => $value) {
            if ($value !== null && $value !== '') {
                $lines[] = "- {$label}: {$value}";
            }
        }

        if ($point->view instanceof ViewContext) {
            $lines[] = '- 3D view: '.$this->describeView($point->view);
        }

        $lines[] = '- Learner level: '.str_replace('_', ' ', $point->learnerLevel);

        return "Where the student is right now (use it to pitch and anchor the answer; do not repeat it back):\n"
            .implode("\n", $lines);
    }

    private function describeView(ViewContext $view): string
    {
        $parts = [];
        $parts[] = $view->nearestPreset !== null && $view->nearestPreset !== 'reset'
            ? "{$view->nearestPreset} view"
            : 'default view';
        $parts[] = "{$view->layer} layer";

        if ($view->isolated) {
            $parts[] = 'selected structure isolated';
        }

        if ($view->crossSection) {
            $parts[] = 'cross-section on';
        }

        return implode(', ', $parts);
    }
}
