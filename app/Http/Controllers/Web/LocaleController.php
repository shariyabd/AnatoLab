<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Http\Requests\I18n\UpdateLocaleRequest;
use App\Models\User;
use App\Services\I18n\LocalePreferenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * `POST /locale` — switch the interface language (handover 19, contract C3).
 *
 * A signed-in student's choice is saved on their account, so it follows them
 * to another device. The session and a year-long cookie are written for
 * everyone: the session covers a guest's visit, and the cookie keeps the
 * language on the login page after a student logs out.
 *
 * The Inertia client posts here and follows the redirect back to the page it
 * was on, which re-renders with the new `messages` without a full reload. A
 * plain JSON caller gets the locale back instead.
 */
final class LocaleController extends Controller
{
    public function __invoke(
        UpdateLocaleRequest $request,
        LocalePreferenceService $preferences,
    ): RedirectResponse|JsonResponse {
        $locale = $request->locale();
        $user = $request->user();

        if ($user instanceof User) {
            $preferences->remember($user, $locale);
        }

        $request->session()->put(SetLocale::SESSION_KEY, $locale->value);
        $cookie = cookie(SetLocale::COOKIE, $locale->value, SetLocale::COOKIE_MINUTES);

        if ($request->expectsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json(['data' => ['locale' => $locale->value]])->withCookie($cookie);
        }

        return back()->withCookie($cookie);
    }
}
