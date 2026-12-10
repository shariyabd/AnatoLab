<?php

declare(strict_types=1);

namespace App\Services\Demo;

use App\Enums\LearningEventType;
use App\Models\AnatomicalStructure;
use App\Models\AnatomyPathway;
use App\Models\Organ;
use App\Models\User;
use App\Services\Anatomy\AnatomyGraphService;
use App\Services\Anatomy\Graph\PathwaySummary;
use App\Services\Demo\Offers\ShowMeOffer;
use App\Services\Demo\Offers\ShowMeOfferRegistry;
use App\Services\Progress\AnalyticsService;
use App\Services\Progress\LearningEventData;
use Carbon\CarbonImmutable;

/**
 * "Show me" (handover 30): offers, scripts, options and completion.
 *
 * Takes the user and the locale as arguments and never reads the request,
 * the session or auth (invariant 1). Scripts come only from
 * DemonstrationScriptBuilder, so every one is deterministic and validated.
 */
final class ShowMeService
{
    public function __construct(
        private readonly ShowMeOfferRegistry $offers,
        private readonly DemonstrationScriptBuilder $builder,
        private readonly AnatomyGraphService $graph,
        private readonly AnalyticsService $analytics,
    ) {}

    /** What to offer for a student's free text, or null. */
    public function match(ShowMeQuery $query): ?ShowMeOffer
    {
        return $this->offers->offer($query);
    }

    /**
     * The demonstration for an explicit pathway, else for what the text
     * matches, else for the first option on this organ (or structure).
     * Null when nothing is demonstrable here.
     */
    public function script(
        User $user,
        Organ $stage,
        string $locale,
        ?string $pathwaySlug,
        ?string $text,
        ?AnatomicalStructure $structure,
    ): ?DemonstrationScript {
        $slug = $pathwaySlug;

        if ($slug === null && $text !== null && trim($text) !== '') {
            $offer = $this->match(new ShowMeQuery(user: $user, text: $text, locale: $locale, organ: $stage, structure: $structure));

            if ($offer !== null && $offer->kind === ShowMeOffer::KIND_DEMONSTRATION) {
                $slug = $offer->pathwaySlug;
            }
        }

        $slug ??= ($this->options($stage, $structure, $locale)[0] ?? null)?->pathwaySlug;

        return $slug === null ? null : $this->builder->fromPathway($slug, $stage, $locale);
    }

    /**
     * Pathways demonstrable on the organ on stage: those through the
     * structure when one is given, else those visiting the organ.
     *
     * @return list<ShowMeOption>
     */
    public function options(Organ $stage, ?AnatomicalStructure $structure, string $locale): array
    {
        $summaries = $structure !== null
            ? $this->graph->pathwaysThrough($structure, $locale)
            : $this->graph->pathwaysFor($stage, $locale);

        $options = [];

        foreach ($summaries as $summary) {
            /** @var PathwaySummary $summary */
            $data = $this->graph->pathway($summary->slug, $locale);

            if ($data === null || ! DemonstrationScriptBuilder::isDemonstrable($data, $stage)) {
                continue;
            }

            $options[] = new ShowMeOption(
                pathwaySlug: $summary->slug,
                title: $summary->name,
                onStageSteps: DemonstrationScriptBuilder::onStageStepCount($data, $stage),
            );
        }

        return $options;
    }

    /**
     * Records `demonstration_completed` (server-side only). False when the
     * pathway is not published.
     */
    public function recordCompletion(User $user, string $pathwaySlug, int $stepsSeen): bool
    {
        $pathway = AnatomyPathway::query()->published()->where('slug', $pathwaySlug)->first();

        if (! $pathway instanceof AnatomyPathway) {
            return false;
        }

        $this->analytics->record($user, [new LearningEventData(
            type: LearningEventType::DemonstrationCompleted,
            occurredAt: CarbonImmutable::now(),
            contextType: 'pathway',
            contextId: (int) $pathway->getKey(),
            payload: ['steps_seen' => $stepsSeen],
        )]);

        return true;
    }
}
