<?php

declare(strict_types=1);

namespace App\Services\Classroom;

use App\Enums\DifficultyPreference;
use App\Enums\LessonStatus;

/**
 * The fields a teacher writes for a class lesson (handover 44).
 *
 * The same shape the admin lesson editor validates
 * (StoreLessonRequest::sharedRules()), plus the status: a teacher publishes
 * to their own class without a separate review step.
 */
final readonly class LessonData
{
    /**
     * @param  array<string, mixed>  $content
     */
    public function __construct(
        public int $organId,
        public string $slug,
        public string $title,
        public ?string $description,
        public string $objective,
        public DifficultyPreference $difficulty,
        public int $estimatedMinutes,
        public array $content,
        public LessonStatus $status = LessonStatus::Draft,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        /** @var array<string, mixed> $content */
        $content = $validated['content'];

        return new self(
            organId: (int) $validated['organ_id'],
            slug: (string) $validated['slug'],
            title: (string) $validated['title'],
            description: isset($validated['description']) ? (string) $validated['description'] : null,
            objective: (string) $validated['objective'],
            difficulty: DifficultyPreference::from((string) $validated['difficulty']),
            estimatedMinutes: (int) $validated['estimated_minutes'],
            content: $content,
            status: LessonStatus::from((string) ($validated['status'] ?? LessonStatus::Draft->value)),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function attributes(): array
    {
        return [
            'organ_id' => $this->organId,
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            'objective' => $this->objective,
            'difficulty' => $this->difficulty,
            'estimated_minutes' => $this->estimatedMinutes,
            'content' => $this->content,
            'status' => $this->status,
        ];
    }
}
