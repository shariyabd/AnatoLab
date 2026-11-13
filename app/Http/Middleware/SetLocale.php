<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\I18n\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chooses the request's locale (handover 19, contract C3).
 *
 * First match wins:
 *
 *   1. the signed-in user's saved choice (`users.locale`)
 *   2. the session — a guest who switched during this visit
 *   3. the `locale` cookie — a guest who switched on an earlier visit, or a
 *      student who has since logged out
 *   4. the browser's Accept-Language, in its own q-order
 *   5. English
 *
 * Registered in the `web` group ahead of HandleInertiaRequests, which reads
 * the locale this sets to pick the catalog it shares. Everything downstream —
 * validation messages, Resources calling `app()->getLocale()`, Carbon — sees
 * the same value. Services never read it themselves; controllers pass it in.
 */
final class SetLocale
{
    public const SESSION_KEY = 'locale';

    public const COOKIE = 'locale';

    /** One year, in minutes. */
    public const COOKIE_MINUTES = 525_600;

    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale($this->resolve($request)->value);

        /** @var Response $response */
        $response = $next($request);

        return $response;
    }

    public function resolve(Request $request): Locale
    {
        $user = $request->user();

        // Read raw: a User built in memory (a factory, a partial select) may
        // not carry the column at all, and strict mode would throw on ->locale.
        if ($user instanceof User) {
            $fromUser = Locale::fromLoose($user->getAttributes()['locale'] ?? null);

            if ($fromUser !== null) {
                return $fromUser;
            }
        }

        if ($request->hasSession()) {
            $fromSession = Locale::fromLoose($request->session()->get(self::SESSION_KEY));

            if ($fromSession !== null) {
                return $fromSession;
            }
        }

        $fromCookie = Locale::fromLoose($request->cookie(self::COOKIE));

        if ($fromCookie !== null) {
            return $fromCookie;
        }

        // getLanguages() is already sorted by q-value, so the first supported
        // entry is the browser's strongest preference we can honour.
        if ($request->headers->has('Accept-Language')) {
            foreach ($request->getLanguages() as $language) {
                $fromHeader = Locale::fromLoose($language);

                if ($fromHeader !== null) {
                    return $fromHeader;
                }
            }
        }

        return Locale::default();
    }
}
