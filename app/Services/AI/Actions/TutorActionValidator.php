<?php

declare(strict_types=1);

namespace App\Services\AI\Actions;

use App\Enums\TutorActionType;
use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\Simulation;

/**
 * The authority on which 3D actions a tutor reply may carry (handover 21).
 *
 * Input is untrusted: model output, or the offline planner's suggestions held
 * to the same standard. Output is a short list of TutorAction whose every
 * parameter is known-good for the organ on screen:
 *
 * - an unknown `type` is dropped;
 * - a structure id must be a published structure of `$organ` (a slug is
 *   accepted and normalised to the id); with no organ, nothing that names a
 *   structure survives;
 * - `trace{pathwaySlug}` is resolved to ids through PathwayResolver, then held
 *   to the same rule;
 * - numbers are clamped, non-finite ones dropped;
 * - `simulationSlug` must name a published simulation;
 * - exact duplicates collapse, and at most MAX_ACTIONS are kept.
 *
 * The browser re-validates (ViewerCommandRunner) but never widens this.
 */
final class TutorActionValidator
{
    public const MAX_ACTIONS = 8;

    public const MAX_HIGHLIGHT = 6;

    public const MIN_TRACE = 2;

    public const MAX_TRACE = 12;

    public const CAMERA_PRESETS = ['anterior', 'posterior', 'left', 'right', 'superior', 'inferior', 'reset'];

    public const LAYERS = ['solid', 'wireframe', 'section'];

    public const TONES = ['primary', 'secondary'];

    /** What `viewer.listAnimations()` returns: the guided tour (GUIDED_TOUR_ID). */
    public const ANIMATIONS = ['tour'];

    private const SLUG = '/^[a-z0-9][a-z0-9-]{0,99}$/';

    public function __construct(
        private readonly PathwayResolver $pathways,
    ) {}

    /**
     * @param  array<mixed>  $raw
     * @return list<TutorAction>
     */
    public function validate(array $raw, ?Organ $organ): array
    {
        $structures = $this->structureIndex($organ);
        $actions = [];
        $seen = [];

        foreach ($raw as $item) {
            if (count($actions) >= self::MAX_ACTIONS) {
                break;
            }

            if (! is_array($item)) {
                continue;
            }

            $action = $this->one($item, $organ, $structures);

            if (! $action instanceof TutorAction) {
                continue;
            }

            $key = json_encode($action->toArray());

            if ($key === false || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $actions[] = $action;
        }

        return $actions;
    }

    /**
     * @param  array<mixed>  $item
     * @param  array{ids: array<string, true>, slugs: array<string, string>}  $structures
     */
    private function one(array $item, ?Organ $organ, array $structures): ?TutorAction
    {
        $type = is_string($item['type'] ?? null) ? TutorActionType::tryFrom($item['type']) : null;

        if ($type === null) {
            return null;
        }

        // `{type, params: {...}}` is tolerated alongside the flat form.
        $params = isset($item['params']) && is_array($item['params']) ? [...$item, ...$item['params']] : $item;

        $valid = match ($type) {
            TutorActionType::Focus,
            TutorActionType::Isolate,
            TutorActionType::Relate => $this->single($params, $structures),
            TutorActionType::Highlight => $this->highlight($params, $structures),
            TutorActionType::Clear => [],
            TutorActionType::Camera => $this->oneOf($params, 'preset', self::CAMERA_PRESETS),
            TutorActionType::Rotate => $this->rotate($params),
            TutorActionType::Layer => $this->oneOf($params, 'layer', self::LAYERS),
            TutorActionType::Visibility => $this->visibility($params, $structures),
            TutorActionType::Animate => $this->oneOf($params, 'animationId', self::ANIMATIONS),
            TutorActionType::Trace => $this->trace($params, $organ, $structures),
            TutorActionType::Compare => $this->compare($params, $structures),
            TutorActionType::Simulate => $this->simulate($params),
        };

        return $valid === null ? null : new TutorAction($type, $valid);
    }

    /**
     * @param  array<mixed>  $params
     * @param  array{ids: array<string, true>, slugs: array<string, string>}  $structures
     * @return array{structureId: string}|null
     */
    private function single(array $params, array $structures): ?array
    {
        $id = $this->structureId($params['structureId'] ?? null, $structures);

        return $id === null ? null : ['structureId' => $id];
    }

    /**
     * @param  array<mixed>  $params
     * @param  array{ids: array<string, true>, slugs: array<string, string>}  $structures
     * @return array{structureIds: list<string>, tone: string}|null
     */
    private function highlight(array $params, array $structures): ?array
    {
        $ids = array_slice($this->structureIds($params['structureIds'] ?? null, $structures), 0, self::MAX_HIGHLIGHT);

        if ($ids === []) {
            return null;
        }

        $tone = $params['tone'] ?? 'primary';

        return [
            'structureIds' => $ids,
            'tone' => is_string($tone) && in_array($tone, self::TONES, true) ? $tone : 'primary',
        ];
    }

    /**
     * @param  array<mixed>  $params
     * @param  list<string>  $allowed
     * @return array<string, string>|null
     */
    private function oneOf(array $params, string $key, array $allowed): ?array
    {
        $value = $params[$key] ?? null;

        return is_string($value) && in_array($value, $allowed, true) ? [$key => $value] : null;
    }

    /**
     * @param  array<mixed>  $params
     * @return array{yaw: float, pitch: float}|null
     */
    private function rotate(array $params): ?array
    {
        $yaw = $this->finite($params['yaw'] ?? null);
        $pitch = $this->finite($params['pitch'] ?? null);

        if ($yaw === null || $pitch === null) {
            return null;
        }

        return [
            'yaw' => round(max(-180.0, min(180.0, $yaw)), 1),
            'pitch' => round(max(-80.0, min(80.0, $pitch)), 1),
        ];
    }

    /**
     * @param  array<mixed>  $params
     * @param  array{ids: array<string, true>, slugs: array<string, string>}  $structures
     * @return array{structureId: string, visible: bool}|null
     */
    private function visibility(array $params, array $structures): ?array
    {
        $id = $this->structureId($params['structureId'] ?? null, $structures);
        $visible = $params['visible'] ?? null;

        return $id === null || ! is_bool($visible) ? null : ['structureId' => $id, 'visible' => $visible];
    }

    /**
     * @param  array<mixed>  $params
     * @param  array{ids: array<string, true>, slugs: array<string, string>}  $structures
     * @return array{structureIds: list<string>}|null
     */
    private function trace(array $params, ?Organ $organ, array $structures): ?array
    {
        $candidates = $params['structureIds'] ?? null;
        $slug = $params['pathwaySlug'] ?? null;

        if (! is_array($candidates) && is_string($slug) && preg_match(self::SLUG, $slug) === 1) {
            $candidates = $this->pathways->structureIdsFor($slug, $organ);
        }

        $ids = [];

        foreach ($this->structureIds($candidates, $structures, keepRepeats: true) as $id) {
            // A node repeated back to back is one node; a path may revisit one later.
            if ($ids === [] || $ids[array_key_last($ids)] !== $id) {
                $ids[] = $id;
            }
        }

        $ids = array_slice($ids, 0, self::MAX_TRACE);

        return count($ids) < self::MIN_TRACE ? null : ['structureIds' => $ids];
    }

    /**
     * @param  array<mixed>  $params
     * @param  array{ids: array<string, true>, slugs: array<string, string>}  $structures
     * @return array{structureIds: array{0: string, 1: string}}|null
     */
    private function compare(array $params, array $structures): ?array
    {
        $candidates = $params['structureIds'] ?? null;

        if (! is_array($candidates) || count($candidates) !== 2) {
            return null;
        }

        $ids = $this->structureIds($candidates, $structures);

        return count($ids) === 2 ? ['structureIds' => [$ids[0], $ids[1]]] : null;
    }

    /**
     * @param  array<mixed>  $params
     * @return array{simulationSlug: string}|null
     */
    private function simulate(array $params): ?array
    {
        $slug = $params['simulationSlug'] ?? null;

        if (! is_string($slug) || preg_match(self::SLUG, $slug) !== 1) {
            return null;
        }

        return Simulation::query()->published()->where('slug', $slug)->exists()
            ? ['simulationSlug' => $slug]
            : null;
    }

    /**
     * @param  array{ids: array<string, true>, slugs: array<string, string>}  $structures
     */
    private function structureId(mixed $value, array $structures): ?string
    {
        if (is_int($value)) {
            $value = (string) $value;
        }

        if (! is_string($value) || $value === '' || strlen($value) > 100) {
            return null;
        }

        if (isset($structures['ids'][$value])) {
            return $value;
        }

        return $structures['slugs'][$value] ?? null;
    }

    /**
     * Valid ids from a list, in order; unknown ones dropped.
     *
     * @param  array{ids: array<string, true>, slugs: array<string, string>}  $structures
     * @return list<string>
     */
    private function structureIds(mixed $values, array $structures, bool $keepRepeats = false): array
    {
        if (! is_array($values)) {
            return [];
        }

        $ids = [];

        // Bounded before resolving, so a 10,000-entry list costs nothing.
        foreach (array_slice(array_values($values), 0, self::MAX_TRACE * 2) as $value) {
            $id = $this->structureId($value, $structures);

            if ($id !== null && ($keepRepeats || ! in_array($id, $ids, true))) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    private function finite(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            $number = (float) $value;
        } elseif (is_string($value) && is_numeric($value)) {
            $number = (float) $value;
        } else {
            return null;
        }

        return is_finite($number) ? $number : null;
    }

    /**
     * The organ's published structures, by id and by slug.
     *
     * @return array{ids: array<string, true>, slugs: array<string, string>}
     */
    private function structureIndex(?Organ $organ): array
    {
        $index = ['ids' => [], 'slugs' => []];

        if (! $organ instanceof Organ) {
            return $index;
        }

        $organ->publishedStructures()
            ->get(['id', 'slug'])
            ->each(static function (AnatomicalStructure $structure) use (&$index): void {
                $id = (string) $structure->getKey();
                $index['ids'][$id] = true;
                $index['slugs'][(string) $structure->slug] = $id;
            });

        return $index;
    }
}
