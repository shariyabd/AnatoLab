<?php

declare(strict_types=1);

namespace App\Services\Anatomy;

use App\Enums\OrganStatus;
use App\Enums\StructureRelationType;
use App\Models\AnatomicalStructure;
use App\Models\AnatomyPathway;
use App\Models\AnatomyPathwayStep;
use App\Models\Organ;
use App\Models\StructureRelation;
use App\Services\Anatomy\Graph\GraphCache;
use App\Services\Anatomy\Graph\GraphEdge;
use App\Services\Anatomy\Graph\GraphNode;
use App\Services\Anatomy\Graph\PathwayData;
use App\Services\Anatomy\Graph\PathwayStepData;
use App\Services\Anatomy\Graph\PathwaySummary;
use App\Services\Anatomy\Graph\RelationGraph;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * The anatomy knowledge graph and its pathways (handover 20).
 *
 * Reads only, Eloquent only, and nothing personal: it takes the locale as an
 * argument and never looks at the request (invariant 1). Only published
 * structures of published organs, and published pathways, ever come out.
 *
 * Results are cached per locale as plain DTOs (GraphCache); pathway writes
 * flush the cache through AnatomyPathwayObserver.
 */
final class AnatomyGraphService
{
    public const MAX_DEPTH = 2;

    public const MAX_NODES = 60;

    public function __construct(private readonly GraphCache $cache) {}

    /**
     * A published structure of a published organ, for resolving a route id.
     */
    public function findPublishedStructure(int $id): ?AnatomicalStructure
    {
        return self::visibleStructures()->with('organ')->find($id);
    }

    public function findPublishedOrgan(string $slug): ?Organ
    {
        return Organ::query()->published()->where('slug', $slug)->first();
    }

    /**
     * The structures around one structure, `depth` hops out (1 or 2) along
     * relations in either direction, capped at MAX_NODES nodes. Edges keep
     * their authored direction.
     */
    public function neighbourhood(AnatomicalStructure $structure, int $depth, string $locale): RelationGraph
    {
        $depth = max(1, min(self::MAX_DEPTH, $depth));

        return $this->cache->remember(
            "structure:{$structure->id}:{$depth}",
            $locale,
            fn (): RelationGraph => $this->buildNeighbourhood($structure, $depth, $locale),
        );
    }

    /**
     * An organ as a tree: the organ node, its published structures (each
     * `part_of` the organ), and the part_of / flows_into relations among them.
     */
    public function organTree(Organ $organ, string $locale): RelationGraph
    {
        return $this->cache->remember(
            "organ:{$organ->slug}",
            $locale,
            fn (): RelationGraph => $this->buildOrganTree($organ, $locale),
        );
    }

    /**
     * One published pathway with its visible steps in authored order.
     */
    public function pathway(string $slug, string $locale): ?PathwayData
    {
        return $this->cache->remember(
            "pathway:{$slug}",
            $locale,
            function () use ($slug, $locale): ?PathwayData {
                $pathway = self::pathwayQuery()->where('slug', $slug)->first();

                if (! $pathway instanceof AnatomyPathway) {
                    return null;
                }

                TranslationPreloader::load($locale, $pathway);

                return new PathwayData(
                    slug: $pathway->slug,
                    name: (string) $pathway->translated('name', $locale),
                    kind: $pathway->kind,
                    steps: self::visibleSteps($pathway)
                        ->map(static fn (AnatomyPathwayStep $step): PathwayStepData => self::stepData($step, $locale))
                        ->values()
                        ->all(),
                );
            },
        );
    }

    /**
     * Every published pathway.
     *
     * @return Collection<int, PathwaySummary>
     */
    public function publishedPathways(string $locale): Collection
    {
        return $this->cache->remember(
            'pathways:all',
            $locale,
            fn (): Collection => $this->summaries(self::pathwayQuery(), $locale),
        );
    }

    /**
     * Published pathways that visit this organ (as a whole or through one of
     * its structures), or name it as their primary organ.
     *
     * @return Collection<int, PathwaySummary>
     */
    public function pathwaysFor(Organ $organ, string $locale): Collection
    {
        return $this->cache->remember(
            "pathways:organ:{$organ->slug}",
            $locale,
            fn (): Collection => $this->summaries(
                self::pathwayQuery()->where(static function (Builder $query) use ($organ): void {
                    $query->where('organ_id', $organ->id)
                        ->orWhereHas('steps', static fn (Builder $steps) => $steps->where('organ_id', $organ->id));
                }),
                $locale,
            ),
        );
    }

    /**
     * Published pathways with a step at this structure.
     *
     * @return Collection<int, PathwaySummary>
     */
    public function pathwaysThrough(AnatomicalStructure $structure, string $locale): Collection
    {
        return $this->cache->remember(
            "pathways:structure:{$structure->id}",
            $locale,
            fn (): Collection => $this->summaries(
                self::pathwayQuery()->whereHas(
                    'steps',
                    static fn (Builder $steps) => $steps->where('structure_id', $structure->id),
                ),
                $locale,
            ),
        );
    }

    private function buildNeighbourhood(AnatomicalStructure $root, int $depth, string $locale): RelationGraph
    {
        $root->loadMissing('organ');

        /** @var array<int, AnatomicalStructure> $included id => structure, in discovery order */
        $included = [$root->id => $root];
        /** @var array<int, StructureRelation> $relations id => relation */
        $relations = [];
        $frontier = [$root->id];

        for ($hop = 0; $hop < $depth && $frontier !== [] && count($included) < self::MAX_NODES; $hop++) {
            /** @var EloquentCollection<int, StructureRelation> $found */
            $found = StructureRelation::query()
                ->where(static function (Builder $query) use ($frontier): void {
                    $query->whereIn('structure_id', $frontier)->orWhereIn('related_structure_id', $frontier);
                })
                ->orderBy('id')
                ->get();

            $candidateIds = [];

            foreach ($found as $relation) {
                $relations[$relation->id] = $relation;

                foreach ([$relation->structure_id, $relation->related_structure_id] as $id) {
                    if (! isset($included[$id])) {
                        $candidateIds[$id] = true;
                    }
                }
            }

            if ($candidateIds === []) {
                break;
            }

            /** @var EloquentCollection<int, AnatomicalStructure> $visible */
            $visible = self::visibleStructures()
                ->with('organ')
                ->whereKey(array_keys($candidateIds))
                ->get()
                ->keyBy('id');

            $frontier = [];

            // Discovery order (relation id order), so the cap is deterministic.
            foreach (array_keys($candidateIds) as $id) {
                if (count($included) >= self::MAX_NODES) {
                    break;
                }

                $structure = $visible->get($id);

                if ($structure instanceof AnatomicalStructure) {
                    $included[$id] = $structure;
                    $frontier[] = $id;
                }
            }
        }

        TranslationPreloader::load($locale, array_values($included));

        $edges = [];

        foreach ($relations as $relation) {
            if (isset($included[$relation->structure_id], $included[$relation->related_structure_id])) {
                $edges[] = self::relationEdge($relation, $locale);
            }
        }

        $nodes = array_map(
            static fn (AnatomicalStructure $structure): GraphNode => self::structureNode($structure, $locale),
            array_values($included),
        );

        return new RelationGraph(root: $nodes[0], nodes: $nodes, edges: $edges);
    }

    private function buildOrganTree(Organ $organ, string $locale): RelationGraph
    {
        /** @var EloquentCollection<int, AnatomicalStructure> $structures */
        $structures = $organ->publishedStructures()->get();
        $structures->each(static fn (AnatomicalStructure $structure) => $structure->setRelation('organ', $organ));

        $ids = $structures->modelKeys();

        /** @var EloquentCollection<int, StructureRelation> $relations */
        $relations = StructureRelation::query()
            ->whereIn('structure_id', $ids)
            ->whereIn('related_structure_id', $ids)
            ->whereIn('relation_type', [StructureRelationType::PartOf, StructureRelationType::FlowsInto])
            ->orderBy('id')
            ->get();

        TranslationPreloader::load($locale, $organ, $structures);

        $root = new GraphNode(
            id: GraphNode::organId($organ->slug),
            name: (string) $organ->translated('name', $locale),
            organSlug: $organ->slug,
            kind: GraphNode::KIND_ORGAN,
        );

        $nodes = [$root];
        $edges = [];
        $partOfLabel = StructureRelationType::PartOf->label($locale);

        foreach ($structures as $structure) {
            $node = self::structureNode($structure, $locale);
            $nodes[] = $node;
            $edges[] = new GraphEdge(from: $node->id, to: $root->id, type: StructureRelationType::PartOf->value, label: $partOfLabel);
        }

        foreach ($relations as $relation) {
            $edges[] = self::relationEdge($relation, $locale);
        }

        return new RelationGraph(root: $root, nodes: $nodes, edges: $edges);
    }

    /**
     * @param  Builder<AnatomyPathway>  $query
     * @return Collection<int, PathwaySummary>
     */
    private function summaries(Builder $query, string $locale): Collection
    {
        /** @var EloquentCollection<int, AnatomyPathway> $pathways */
        $pathways = $query->orderBy('slug')->get();

        TranslationPreloader::load($locale, $pathways);

        return $pathways
            ->map(static function (AnatomyPathway $pathway) use ($locale): PathwaySummary {
                $steps = self::visibleSteps($pathway);

                return new PathwaySummary(
                    slug: $pathway->slug,
                    name: (string) $pathway->translated('name', $locale),
                    kind: $pathway->kind,
                    stepCount: $steps->count(),
                    organSlugs: $steps
                        ->map(static fn (AnatomyPathwayStep $step): string => $step->organ->slug)
                        ->unique()
                        ->values()
                        ->all(),
                );
            })
            ->toBase();
    }

    /**
     * Published pathways with steps, each step's organ and structure loaded.
     *
     * @return Builder<AnatomyPathway>
     */
    private static function pathwayQuery(): Builder
    {
        return AnatomyPathway::query()->published()->with(['steps.organ', 'steps.structure']);
    }

    /**
     * Steps whose organ is published and whose structure (if any) is
     * published, in position order. Hidden steps are dropped, never reordered.
     *
     * @return Collection<int, AnatomyPathwayStep>
     */
    private static function visibleSteps(AnatomyPathway $pathway): Collection
    {
        return $pathway->steps
            ->filter(static fn (AnatomyPathwayStep $step): bool => $step->organ->status === OrganStatus::Published
                && ($step->structure_id === null || $step->structure?->is_published === true))
            ->sortBy('position')
            ->values()
            ->toBase();
    }

    private static function stepData(AnatomyPathwayStep $step, string $locale): PathwayStepData
    {
        $structure = $step->structure;
        $caption = $step->translated('caption', $locale);
        $edgeLabel = $step->translated('edge_label', $locale);

        return new PathwayStepData(
            position: $step->position,
            structureId: $structure === null ? null : (string) $structure->id,
            organSlug: $step->organ->slug,
            name: (string) ($structure === null
                ? $step->organ->translated('name', $locale)
                : $structure->translated('name', $locale)),
            caption: is_string($caption) ? $caption : null,
            edgeLabel: is_string($edgeLabel) ? $edgeLabel : null,
        );
    }

    /**
     * @return Builder<AnatomicalStructure>
     */
    private static function visibleStructures(): Builder
    {
        return AnatomicalStructure::query()
            ->published()
            ->whereHas('organ', static fn (Builder $organ) => $organ->where('status', OrganStatus::Published));
    }

    private static function structureNode(AnatomicalStructure $structure, string $locale): GraphNode
    {
        return new GraphNode(
            id: (string) $structure->id,
            name: (string) $structure->translated('name', $locale),
            organSlug: $structure->organ->slug,
            kind: GraphNode::KIND_STRUCTURE,
        );
    }

    private static function relationEdge(StructureRelation $relation, string $locale): GraphEdge
    {
        return new GraphEdge(
            from: (string) $relation->structure_id,
            to: (string) $relation->related_structure_id,
            type: $relation->relation_type->value,
            label: $relation->relation_type->label($locale),
        );
    }
}
