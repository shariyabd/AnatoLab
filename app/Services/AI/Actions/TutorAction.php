<?php

declare(strict_types=1);

namespace App\Services\AI\Actions;

use App\Enums\TutorActionType;

/**
 * One validated 3D action, as TutorActionValidator produced it.
 *
 * Only the validator constructs these from model output, so holding one means
 * its params have already been checked against the organ on screen. Params
 * are camelCase, exactly as the browser's `ViewerAction` expects them.
 */
final readonly class TutorAction
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function __construct(
        public TutorActionType $type,
        public array $params = [],
    ) {}

    /**
     * The wire shape: `{type, ...params}`.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['type' => $this->type->value, ...$this->params];
    }
}
