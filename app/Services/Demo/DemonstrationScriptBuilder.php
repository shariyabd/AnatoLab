<?php

declare(strict_types=1);

namespace App\Services\Demo;

use App\Enums\DemonstrationStepKind;
use App\Enums\LearningMode;
use App\Enums\TutorActionType;
use App\Models\AnatomicalStructure;
use App\Models\AnatomyPathway;
use App\Models\Organ;
use App\Services\AI\Actions\TutorAction;
use App\Services\AI\Actions\TutorActionValidator;
use App\Services\Anatomy\AnatomyGraphService;
use App\Services\Anatomy\Graph\PathwayData;
use App\Services\Anatomy\Graph\PathwayStepData;
use App\Support\I18n\Locale;
use App\Support\I18n\TranslationCatalog;
use App\Support\I18n\TranslationPreloader;

/**
 * Turns a published pathway, or a list of structures, into a
 * DemonstrationScript (handover 30).
 *
 * Pure and deterministic: it reads through AnatomyGraphService and Eloquent
 * and nothing else, never calls a language model, and every action it emits
 * goes through TutorActionValidator against the organ on stage. Every action
 * step starts with `clear`, so each step is self-contained and the player can
 * jump forward or back without replaying history.
 *
 * Steps on another organ, or on a whole organ, become narration-only
 * `explain` steps: a demonstration never switches the organ on stage.
 */
final class DemonstrationScriptBuilder
{
    public const MAX_STEPS = 40;

    public const MAX_TEXT = 600;

    public function __construct(
        private readonly AnatomyGraphService $graph,
        private readonly TutorActionValidator $validator,
        private readonly TranslationCatalog $catalog,
    ) {}

    /**
     * A demonstration of one pathway on the organ on stage, or null when the
     * pathway is unknown or visits fewer than two of the stage's structures.
     */
    public function fromPathway(string $pathwaySlug, Organ $stage, string $locale): ?DemonstrationScript
    {
        $data = $this->graph->pathway($pathwaySlug, $locale);

        if ($data === null) {
            return null;
        }

        if (! self::isDemonstrable($data, $stage)) {
            return null;
        }

        $steps = $data->steps;
        $onStage = array_map(static fn (PathwayStepData $step): ?string => self::onStageId($step, $stage), $steps);
        $onStageIds = array_values(array_filter($onStage, static fn (?string $id): bool => $id !== null));

        $script = [$this->step(
            text: $this->pathwayDescription($pathwaySlug, $locale) ?? $data->name,
            raw: [['type' => 'clear'], ['type' => 'camera', 'preset' => 'anterior']],
            stage: $stage,
            organSlug: $stage->slug,
        )];

        foreach ($steps as $index => $step) {
            $id = $onStage[$index];

            if ($id !== null) {
                $script[] = $this->step(
                    text: $step->caption ?? $step->name,
                    raw: self::spotlight($id),
                    stage: $stage,
                    organSlug: $stage->slug,
                );
            } else {
                $script[] = $this->explain(
                    $step->caption === null || trim($step->caption) === '' ? $step->name : "{$step->name}: {$step->caption}",
                    $step->organSlug,
                );
            }

            if ($step->edgeLabel === null || trim($step->edgeLabel) === '') {
                continue;
            }

            $nextId = $onStage[$index + 1] ?? null;

            $script[] = $id !== null && $nextId !== null
                ? $this->step(
                    text: $step->edgeLabel,
                    raw: [['type' => 'clear'], ['type' => 'trace', 'structureIds' => [$id, $nextId]]],
                    stage: $stage,
                    organSlug: $stage->slug,
                )
                : $this->explain($step->edgeLabel, null);
        }

        $script[] = $this->step(
            text: $this->summaryText($locale),
            raw: [['type' => 'clear'], ['type' => 'trace', 'structureIds' => self::routeIds($onStageIds)]],
            stage: $stage,
            organSlug: $stage->slug,
        );

        return new DemonstrationScript(
            title: $data->name,
            pathwaySlug: $data->slug,
            steps: self::capped($script),
        );
    }

    /**
     * A demonstration of a list of structures, one at a time, for handovers
     * 31 and 32. Structures not on `$stage` are dropped; null when none remain.
     *
     * @param  list<AnatomicalStructure>  $structures
     */
    public function fromStructures(
        string $title,
        ?string $intro,
        array $structures,
        Organ $stage,
        string $locale,
        LearningMode $mode = LearningMode::Student,
    ): ?DemonstrationScript {
        $kept = array_values(array_filter(
            $structures,
            static fn (AnatomicalStructure $structure): bool => (int) $structure->organ_id === (int) $stage->id
                && $structure->is_published,
        ));

        if ($kept === []) {
            return null;
        }

        TranslationPreloader::load($locale, $kept);

        $script = [];

        if ($intro !== null && trim($intro) !== '') {
            $script[] = $this->explain($intro, null);
        }

        $ids = [];

        foreach ($kept as $structure) {
            $id = (string) $structure->getKey();
            $ids[] = $id;
            $script[] = $this->step(
                text: $this->structureText($structure, $locale, $mode),
                raw: self::spotlight($id),
                stage: $stage,
                organSlug: $stage->slug,
            );
        }

        $script[] = $this->step(
            text: null,
            raw: [
                ['type' => 'clear'],
                [
                    'type' => 'highlight',
                    'structureIds' => array_slice(array_values(array_unique($ids)), 0, TutorActionValidator::MAX_HIGHLIGHT),
                    'tone' => 'primary',
                ],
            ],
            stage: $stage,
            organSlug: $stage->slug,
        );

        return new DemonstrationScript(title: $title, pathwaySlug: null, steps: self::capped($script));
    }

    /**
     * An action step whose raw actions are validated against the stage. A
     * step left with nothing but `clear` has lost everything it was meant to
     * show, so it becomes narration, keeping its text.
     *
     * @param  list<array<string, mixed>>  $raw
     */
    private function step(?string $text, array $raw, Organ $stage, ?string $organSlug): DemonstrationStep
    {
        $actions = $this->validator->validate($raw, $stage);
        $meaningful = array_filter($actions, static fn (TutorAction $action): bool => $action->type !== TutorActionType::Clear);

        if ($meaningful === []) {
            return $this->explain($text, $organSlug);
        }

        return new DemonstrationStep(
            kind: DemonstrationStepKind::Action,
            text: self::trimmed($text),
            actions: $actions,
            organSlug: $organSlug,
        );
    }

    private function explain(?string $text, ?string $organSlug): DemonstrationStep
    {
        return new DemonstrationStep(
            kind: DemonstrationStepKind::Explain,
            text: self::trimmed($text),
            organSlug: $organSlug,
        );
    }

    /**
     * How many of the pathway's steps are structures of the organ on stage.
     */
    public static function onStageStepCount(PathwayData $data, Organ $stage): int
    {
        return count(array_filter($data->steps, static fn (PathwayStepData $step): bool => self::onStageId($step, $stage) !== null));
    }

    /**
     * A pathway can be demonstrated on an organ when it visits at least two
     * distinct structures of it.
     */
    public static function isDemonstrable(PathwayData $data, Organ $stage): bool
    {
        $ids = array_map(static fn (PathwayStepData $step): ?string => self::onStageId($step, $stage), $data->steps);

        return count(array_unique(array_filter($ids, static fn (?string $id): bool => $id !== null))) >= 2;
    }

    /** The step's structure id when it is a structure of the organ on stage. */
    private static function onStageId(PathwayStepData $step, Organ $stage): ?string
    {
        return $step->structureId !== null && $step->organSlug === $stage->slug ? $step->structureId : null;
    }

    private function pathwayDescription(string $slug, string $locale): ?string
    {
        $pathway = AnatomyPathway::query()->published()->where('slug', $slug)->first();

        if (! $pathway instanceof AnatomyPathway) {
            return null;
        }

        $description = $pathway->translated('description', $locale);

        return is_string($description) && trim($description) !== '' ? $description : null;
    }

    private function summaryText(string $locale): ?string
    {
        return $this->catalog->get('show-me.script.summary', Locale::fromLoose($locale) ?? Locale::default());
    }

    private function structureText(AnatomicalStructure $structure, string $locale, LearningMode $mode): ?string
    {
        $text = null;

        if ($mode === LearningMode::Explorer) {
            $text = $structure->translated('explorer_description', $locale);
        }

        if (! is_string($text) || trim($text) === '') {
            $text = $structure->translated('description', $locale);
        }

        return is_string($text) ? $text : null;
    }

    /**
     * `[clear, highlight, focus]`: the explanation, the highlight, the camera move.
     *
     * @return list<array<string, mixed>>
     */
    private static function spotlight(string $id): array
    {
        return [
            ['type' => 'clear'],
            ['type' => 'highlight', 'structureIds' => [$id], 'tone' => 'primary'],
            ['type' => 'focus', 'structureId' => $id],
        ];
    }

    /**
     * The whole on-stage route, repeats back to back collapsed, capped.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function routeIds(array $ids): array
    {
        $route = [];

        foreach ($ids as $id) {
            if ($route === [] || $route[array_key_last($route)] !== $id) {
                $route[] = $id;
            }
        }

        return array_slice($route, 0, TutorActionValidator::MAX_TRACE);
    }

    private static function trimmed(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $text = trim($text);

        if ($text === '') {
            return null;
        }

        return mb_strlen($text) > self::MAX_TEXT ? rtrim(mb_substr($text, 0, self::MAX_TEXT - 1)).'…' : $text;
    }

    /**
     * At most MAX_STEPS steps. The first (intro) and last (summary) always
     * stay; any excess is dropped from the middle of the rest.
     *
     * @param  list<DemonstrationStep>  $steps
     * @return list<DemonstrationStep>
     */
    private static function capped(array $steps): array
    {
        if (count($steps) <= self::MAX_STEPS) {
            return $steps;
        }

        $first = $steps[0];
        $last = $steps[count($steps) - 1];
        $body = array_slice($steps, 1, -1);
        $room = self::MAX_STEPS - 2;
        $head = intdiv($room + 1, 2);

        return [
            $first,
            ...array_slice($body, 0, $head),
            ...array_slice($body, count($body) - ($room - $head)),
            $last,
        ];
    }
}
