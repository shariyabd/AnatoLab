<?php

declare(strict_types=1);

namespace App\Services\Tours;

use App\Enums\DemonstrationStepKind;
use App\Enums\HealthTopicType;
use App\Enums\TourStopKind;
use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\TourStop;
use App\Models\User;
use App\Services\Anatomy\BodyStoryService;
use App\Services\Demo\DemonstrationScript;
use App\Services\Demo\DemonstrationScriptBuilder;
use App\Services\Demo\DemonstrationStep;
use App\Services\Health\HealthAudience;
use App\Services\Health\HealthContentService;
use App\Services\Health\HealthStatementView;
use App\Services\Learning\LearningModeResolver;

/**
 * Turns one stored stop into what one student sees (handover 31).
 *
 * Deterministic, and never written by a language model: choreography comes
 * from handover 30's DemonstrationScriptBuilder, the story from the organ's
 * authored story, and health content only from statements a human approved.
 * A stop with nothing to show is unavailable and the client skips it — there
 * is no placeholder or fallback text, least of all for health.
 */
final class TourStopComposer
{
    public const MAX_STATEMENTS = 3;

    public function __construct(
        private readonly DemonstrationScriptBuilder $builder,
        private readonly LearningModeResolver $modes,
        private readonly BodyStoryService $stories,
        private readonly HealthContentService $health,
        private readonly TourQuestionSet $questions,
    ) {}

    public function compose(User $user, TourStop $stop, Organ $organ, string $locale): TourStopView
    {
        $title = self::text($stop->translated('title', $locale)) ?? $stop->title;

        return match ($stop->kind) {
            TourStopKind::Structures => $this->scripted($stop, $title, $this->structures($user, $stop, $organ, $title, $locale)),
            TourStopKind::Pathway => $this->scripted($stop, $title, $this->pathway($stop, $organ, $locale)),
            TourStopKind::Story => $this->scripted($stop, $title, $this->story($organ, $title, $locale)),
            TourStopKind::Health => $this->healthStop($user, $stop, $organ, $title, $locale),
            TourStopKind::Assessment => $this->assessmentStop($user, $stop, $title),
        };
    }

    private function scripted(TourStop $stop, string $title, ?DemonstrationScript $script): TourStopView
    {
        return new TourStopView(
            key: $stop->key,
            kind: $stop->kind,
            title: $title,
            estimatedSeconds: $stop->estimated_seconds,
            available: $script !== null,
            script: $script,
        );
    }

    private function structures(User $user, TourStop $stop, Organ $organ, string $title, string $locale): ?DemonstrationScript
    {
        $slugs = $stop->structure_slugs ?? [];

        if ($slugs === []) {
            return null;
        }

        $found = AnatomicalStructure::query()
            ->where('organ_id', $organ->id)
            ->whereIn('slug', $slugs)
            ->where('is_published', true)
            ->get()
            ->keyBy('slug');

        $ordered = [];

        foreach ($slugs as $slug) {
            $structure = $found->get($slug);

            if ($structure instanceof AnatomicalStructure) {
                $ordered[] = $structure;
            }
        }

        return $this->builder->fromStructures(
            $title,
            self::text($stop->translated('intro', $locale)),
            $ordered,
            $organ,
            $locale,
            $this->modes->for($user),
        );
    }

    private function pathway(TourStop $stop, Organ $organ, string $locale): ?DemonstrationScript
    {
        $slug = $stop->pathway?->slug;

        if ($slug === null) {
            return null;
        }

        $script = $this->builder->fromPathway($slug, $organ, $locale);
        $intro = self::text($stop->translated('intro', $locale));

        if ($script === null || $intro === null) {
            return $script;
        }

        return new DemonstrationScript(
            title: $script->title,
            pathwaySlug: $script->pathwaySlug,
            steps: [
                new DemonstrationStep(kind: DemonstrationStepKind::Explain, text: $intro),
                ...$script->steps,
            ],
        );
    }

    private function story(Organ $organ, string $title, string $locale): ?DemonstrationScript
    {
        $text = self::text($this->stories->forOrgan($organ, $locale)->story?->translated('how_it_works', $locale));

        if ($text === null) {
            return null;
        }

        return new DemonstrationScript(
            title: $title,
            pathwaySlug: null,
            steps: [new DemonstrationStep(kind: DemonstrationStepKind::Explain, text: $text, organSlug: $organ->slug)],
        );
    }

    private function healthStop(User $user, TourStop $stop, Organ $organ, string $title, string $locale): TourStopView
    {
        $audience = HealthAudience::fromUser($user, $locale);
        $statements = [];

        foreach ($stop->health_topics ?? [] as $value) {
            $topic = HealthTopicType::tryFrom($value);

            if ($topic === null) {
                continue;
            }

            foreach ($this->health->approvedStatements($organ, $topic, $audience, $locale) as $statement) {
                $statements[$statement->id] ??= $statement;
            }
        }

        /** @var list<HealthStatementView> $kept */
        $kept = array_slice(array_values($statements), 0, self::MAX_STATEMENTS);

        return new TourStopView(
            key: $stop->key,
            kind: $stop->kind,
            title: $title,
            estimatedSeconds: $stop->estimated_seconds,
            available: $kept !== [],
            statements: $kept === [] ? null : $kept,
        );
    }

    private function assessmentStop(User $user, TourStop $stop, string $title): TourStopView
    {
        $count = $this->questions->count($user, $stop->tour);

        return new TourStopView(
            key: $stop->key,
            kind: $stop->kind,
            title: $title,
            estimatedSeconds: $stop->estimated_seconds,
            available: $count > 0,
            questionCount: $count,
        );
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
