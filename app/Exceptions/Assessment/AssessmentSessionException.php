<?php

declare(strict_types=1);

namespace App\Exceptions\Assessment;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Lang;
use RuntimeException;

/**
 * A request an assessment session cannot honour in its current state.
 *
 * Thrown by App\Services\Assessment\AssessmentSessionService, which knows
 * nothing about HTTP; each subclass names the status it maps to and Laravel
 * renders it through render() below, so no controller needs a try/catch.
 *
 * Handover 19: a subclass thrown with its default English message names a
 * `lang/<locale>/exams.php` key for it, and the response carries that line in
 * the request's locale. A caller that passes its own message (already written
 * in a locale) keeps it untouched. getMessage() stays English for logs.
 */
abstract class AssessmentSessionException extends RuntimeException
{
    private ?string $messageKey = null;

    abstract public function status(): int;

    /** Name the catalog line to show instead of the (English) default message. */
    protected function translatedBy(?string $key): void
    {
        $this->messageKey = $key;
    }

    /** The message in the request's locale, for the JSON response. */
    public function displayMessage(): string
    {
        if ($this->messageKey !== null && Lang::has($this->messageKey, App::getLocale())) {
            $line = __($this->messageKey, [], App::getLocale());

            if (is_string($line) && $line !== '') {
                return $line;
            }
        }

        return $this->getMessage();
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->displayMessage()], $this->status());
    }
}
