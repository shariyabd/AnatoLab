<?php

declare(strict_types=1);

namespace App\Services\AI\Actions;

use App\Enums\StructureRelationType;
use App\Enums\TutorTask;
use App\Models\AnatomicalStructure;

/**
 * The offline tutor's 3D actions (handover 21; final PRD program §2 rule 6).
 *
 * With no model behind the provider, the reply still moves the viewer,
 * deterministically: it focuses and highlights the structure the answer is
 * about, and when the question asks about flow it traces the chain of
 * `flows_into` relations through that structure. Output is raw, in the same
 * shape a model would send, and goes through TutorActionValidator like any
 * other — the planner is trusted no more than a model is.
 */
final class OfflineActionPlanner
{
    /** "Where does the blood flow?", "what path does air take?", "রক্ত কোথায় প্রবাহিত হয়?" */
    private const FLOW = '/\bflow|\bpath(?:way)?s?\b|\broutes?\b|\bcirculat|\btravels?\b|\bjourney\b|\bpass(?:es)?\s+through\b|\bgoes\s+next\b|প্রবাহ|সঞ্চালন|পথ/u';

    /**
     * @param  bool  $studentAsked  false for the service's own default question
     * @return list<array<string, mixed>>
     */
    public function plan(TutorTask $task, string $question, bool $studentAsked, ?AnatomicalStructure $structure): array
    {
        // Hints never carry actions: pointing at a structure can give a quiz away.
        if ($task === TutorTask::Hint || ! $structure instanceof AnatomicalStructure) {
            return [];
        }

        $id = (string) $structure->getKey();

        $actions = [
            ['type' => 'focus', 'structureId' => $id],
            ['type' => 'highlight', 'structureIds' => [$id], 'tone' => 'primary'],
        ];

        if ($studentAsked && preg_match(self::FLOW, mb_strtolower($question)) === 1) {
            $chain = $this->flowChain($structure);

            if (count($chain) >= TutorActionValidator::MIN_TRACE) {
                $actions[] = ['type' => 'trace', 'structureIds' => $chain];
            }
        }

        return $actions;
    }

    /**
     * The structure's place in its organ's `flows_into` chain: what flows into
     * it, then it, then where it flows — at most MAX_TRACE nodes, each visited
     * once, all published and on the same organ (a trace is drawn on one model).
     *
     * @return list<string>
     */
    private function flowChain(AnatomicalStructure $structure): array
    {
        $organId = (int) $structure->organ_id;
        $visited = [(int) $structure->getKey() => true];
        $after = [];
        $before = [];

        $current = $structure;
        while (count($visited) < TutorActionValidator::MAX_TRACE) {
            $next = $current->publishedRelatedStructures()
                ->wherePivot('relation_type', StructureRelationType::FlowsInto->value)
                ->where('anatomical_structures.organ_id', $organId)
                ->whereNotIn('anatomical_structures.id', array_keys($visited))
                ->orderBy('anatomical_structures.id')
                ->first(['anatomical_structures.id', 'anatomical_structures.organ_id']);

            if (! $next instanceof AnatomicalStructure) {
                break;
            }

            $visited[(int) $next->getKey()] = true;
            $after[] = (string) $next->getKey();
            $current = $next;
        }

        $current = $structure;
        while (count($visited) < TutorActionValidator::MAX_TRACE) {
            $previous = AnatomicalStructure::query()
                ->published()
                ->where('organ_id', $organId)
                ->whereNotIn('id', array_keys($visited))
                ->whereHas('structureRelations', static fn ($query) => $query
                    ->where('related_structure_id', $current->getKey())
                    ->where('relation_type', StructureRelationType::FlowsInto->value))
                ->orderBy('id')
                ->first(['id', 'organ_id']);

            if (! $previous instanceof AnatomicalStructure) {
                break;
            }

            $visited[(int) $previous->getKey()] = true;
            array_unshift($before, (string) $previous->getKey());
            $current = $previous;
        }

        return [...$before, (string) $structure->getKey(), ...$after];
    }
}
