<?php

declare(strict_types=1);

namespace App\Http\Requests\Tours;

use Closure;
use Illuminate\Validation\Rule;

/**
 * `PUT /api/v1/tours/{slug}/progress` (handover 31):
 * `{event: 'start'}` or `{event: 'reached'|'completed', stop_key}`. A stop
 * key that is not one of the tour's is a 422.
 */
final class UpdateTourProgressRequest extends TourRequest
{
    public const EVENT_START = 'start';

    public const EVENT_REACHED = 'reached';

    public const EVENT_COMPLETED = 'completed';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'event' => ['required', 'string', Rule::in([self::EVENT_START, self::EVENT_REACHED, self::EVENT_COMPLETED])],
            'stop_key' => [
                Rule::requiredIf(fn (): bool => $this->input('event') !== self::EVENT_START),
                'nullable',
                'string',
                'max:50',
                $this->mustBeStopOfTour(...),
            ],
        ];
    }

    public function event(): string
    {
        return (string) $this->validated('event');
    }

    public function stopKey(): ?string
    {
        $key = $this->validated('stop_key');

        return is_string($key) && $key !== '' ? $key : null;
    }

    private function mustBeStopOfTour(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! $this->tour()->stops()->where('key', $value)->exists()) {
            $fail(__('validation.exists', ['attribute' => 'stop key']));
        }
    }
}
