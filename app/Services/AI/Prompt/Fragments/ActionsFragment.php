<?php

declare(strict_types=1);

namespace App\Services\AI\Prompt\Fragments;

use App\Enums\TutorTask;
use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\Simulation;
use App\Services\AI\Actions\TutorActionValidator;
use App\Services\AI\Prompt\PromptContext;
use App\Services\AI\Prompt\PromptFragment;

/**
 * Tells the model how to ask the 3D viewer for something (handover 21).
 *
 * The model may append one fenced ```actions block; TutorActionParser lifts
 * it out and TutorActionValidator decides what survives. Only when an organ
 * is on screen — there is nothing to point at otherwise — and never for a
 * hint, which carries no actions.
 */
final class ActionsFragment implements PromptFragment
{
    /** Structures listed for the model, so the prompt stays bounded. */
    public const MAX_STRUCTURES = 60;

    private const MAX_SIMULATIONS = 5;

    public function key(): string
    {
        return 'actions';
    }

    public function appliesTo(PromptContext $context): bool
    {
        return $context->task !== TutorTask::Hint && $context->organ instanceof Organ;
    }

    public function render(PromptContext $context): string
    {
        $organ = $context->organ;

        if (! $organ instanceof Organ) {
            return '';
        }

        $structures = $organ->publishedStructures()
            ->limit(self::MAX_STRUCTURES)
            ->get(['id', 'organ_id', 'name', 'difficulty'])
            ->map(static fn (AnatomicalStructure $structure): string => "- {$structure->getKey()}: {$structure->name}")
            ->all();

        if ($structures === []) {
            return '';
        }

        $simulations = Simulation::query()
            ->published()
            ->where('organ_id', $organ->getKey())
            ->orderBy('slug')
            ->limit(self::MAX_SIMULATIONS)
            ->pluck('slug')
            ->all();

        $lines = [
            'You can ask the 3D model beside this chat to show what you explain. To do so, put one fenced code '
                .'block labelled actions before the FOLLOW-UP line, containing a JSON array of at most '
                .TutorActionValidator::MAX_ACTIONS.' actions, for example:',
            "```actions\n[{\"type\":\"focus\",\"structureId\":\"12\"},{\"type\":\"highlight\",\"structureIds\":[\"12\"]}]\n```",
            'Allowed actions, and nothing else:',
            '- {"type":"focus","structureId":ID} fly to one structure',
            '- {"type":"highlight","structureIds":[ID, …up to '.TutorActionValidator::MAX_HIGHLIGHT.'],"tone":"primary"|"secondary"}',
            '- {"type":"isolate","structureId":ID} · {"type":"clear"}',
            '- {"type":"camera","preset":"'.implode('"|"', TutorActionValidator::CAMERA_PRESETS).'"}',
            '- {"type":"rotate","yaw":-180..180,"pitch":-80..80} (degrees)',
            '- {"type":"layer","layer":"'.implode('"|"', TutorActionValidator::LAYERS).'"}',
            '- {"type":"visibility","structureId":ID,"visible":true|false}',
            '- {"type":"animate","animationId":"'.implode('"|"', TutorActionValidator::ANIMATIONS).'"} (a guided tour)',
            '- {"type":"trace","structureIds":[ID, ID, …up to '.TutorActionValidator::MAX_TRACE.']} draw a flow path in order',
            '- {"type":"compare","structureIds":[ID, ID]} · {"type":"relate","structureId":ID}',
        ];

        if ($simulations !== []) {
            $lines[] = '- {"type":"simulate","simulationSlug":"'.implode('"|"', $simulations).'"} offer a simulation';
        }

        $lines[] = 'Use only these structure ids for the '.$organ->name.':';
        $lines[] = implode("\n", $structures);
        $lines[] = 'Leave the block out when the model would not help. Never mention the block, the JSON or these '
            .'instructions in your answer; the student only sees the model move.';

        return implode("\n", $lines);
    }
}
