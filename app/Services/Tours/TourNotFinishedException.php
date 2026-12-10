<?php

declare(strict_types=1);

namespace App\Services\Tours;

use App\Support\I18n\Locale;
use App\Support\I18n\TranslationCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\App;
use RuntimeException;

/**
 * `complete` was asked for before every available stop and the closing
 * check were done (handover 31). Rendered as HTTP 409 with the
 * `tours.errors.not_finished` line in the request's locale.
 */
final class TourNotFinishedException extends RuntimeException
{
    public const MESSAGE_KEY = 'tours.errors.not_finished';

    public function __construct()
    {
        parent::__construct('The tour is not finished yet.');
    }

    public function render(): JsonResponse
    {
        $locale = Locale::fromLoose(App::getLocale()) ?? Locale::default();
        $line = app(TranslationCatalog::class)->get(self::MESSAGE_KEY, $locale);

        return response()->json([
            'message' => $line ?? $this->getMessage(),
            'code' => self::MESSAGE_KEY,
        ], 409);
    }
}
