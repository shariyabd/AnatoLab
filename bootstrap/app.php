<?php

declare(strict_types=1);

use App\Exceptions\AIProviderException;
use App\Exceptions\VectorStoreException;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // An unmatched URL never reaches the `web` group, so its 404 would
        // render with no session: a signed-in student would see a signed-out
        // header on the error page. Routing strays through `web` first means
        // the error page knows who is looking. Registered last, and Laravel
        // matches fallback routes after every other route regardless.
        then: function (): void {
            // Every method, so a stray POST is a 404 rather than a 405, and
            // without the CSRF check, which would turn it into a 419.
            Route::middleware('web')->group(static function (): void {
                Route::any('{fallbackPlaceholder}', static fn (): never => abort(404))
                    ->where('fallbackPlaceholder', '.*')
                    ->withoutMiddleware(ValidateCsrfToken::class)
                    ->fallback();
            });
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            // Before HandleInertiaRequests: it shares the catalog for the
            // locale this chooses (handover 19, C3).
            SetLocale::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Appending alone leaves both behind SubstituteBindings, Authenticate
        // and the throttles, so a 404 from route-model binding, a 403 from
        // `can:` or a 429 rendered the Error page with no language, no account
        // and no string catalog — raw `shell.*` keys, in English, for a Bangla
        // reader. Prioritised ahead of those, they run first; both only need
        // the session, which StartSession (earlier in the list) has opened.
        // Each lands directly before AuthenticatesRequests, so SetLocale still
        // precedes HandleInertiaRequests.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: SetLocale::class,
        );
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: HandleInertiaRequests::class,
        );

        // Coarse area gate only. Every writable admin resource also needs a
        // Policy — middleware is not authorization (docs/engineering.md §10).
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        /*
         | A student must never see a provider name, an upstream status code, or
         | a stack trace (docs/architecture.md §14, PRD §40). Everything a
         | developer needs is logged against a correlation id which is also
         | shown to the user, so a support request can be traced without the
         | error message itself carrying anything sensitive.
         |
         | Logging happens in report(), not render(): report() also fires for
         | queued jobs, where there is no response to render. Returning false
         | suppresses the framework's own log line, which would otherwise
         | duplicate every upstream failure.
         */
        $exceptions->report(function (AIProviderException|VectorStoreException $throwable): bool {
            $correlationId = (string) Str::uuid();

            // Carried to render() below, and attached to every other log entry
            // made while handling this request.
            Context::add('correlation_id', $correlationId);

            Log::error('Upstream service failure', [
                'correlation_id' => $correlationId,
                'exception' => $throwable::class,
                // The message carries the provider name and status; that is
                // exactly why it is logged and not rendered.
                'message' => $throwable->getMessage(),
                'user_id' => request()->user()?->getAuthIdentifier(),
            ]);

            return false;
        });

        $exceptions->render(function (
            AIProviderException|VectorStoreException $throwable,
            Request $request,
        ): Response {
            $correlationId = (string) Context::get('correlation_id', '');

            // SetLocale has run for any request that reached a route, so this
            // follows the reader's language (handover 19, C3).
            $message = (string) __('errors.ai_unavailable');

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'correlation_id' => $correlationId,
                ], Response::HTTP_SERVICE_UNAVAILABLE);
            }

            return back()->with('error', $message);
        });

        /*
         | Render HTTP errors through the Inertia error page so a student sees
         | the app shell and a plain explanation rather than Symfony's debug
         | screen or a bare browser error.
         |
         | The "expected" statuses — not found, forbidden, expired, throttled,
         | down for maintenance — say nothing a stack trace would help with, so
         | they get the friendly page in every environment. A 500 is a bug: it
         | keeps the debug page locally (the stack trace is the whole point) and
         | gets the friendly page only when debug is off.
         */
        $exceptions->respond(function (Response $response, Throwable $throwable, Request $request): Response {
            if ($request->expectsJson()) {
                return $response;
            }

            $status = $response->getStatusCode();
            $friendly = in_array($status, [403, 404, 419, 429, 503], strict: true)
                || ($status === 500 && config('app.debug') !== true);

            if (! $friendly) {
                return $response;
            }

            // 419 means the CSRF token expired on a form post. Bounce back to
            // the form with a message instead of a dead end — but only when
            // there is a form to go back to; otherwise explain on the page.
            if ($status === 419 && $request->headers->has('referer')) {
                // The CSRF check rejects before SetLocale runs, so resolve the
                // reader's language here or a Bangla reader gets English.
                if ($request->hasSession()) {
                    App::setLocale(app(SetLocale::class)->resolve($request)->value);
                }

                return back()->with('error', (string) __('errors.session_expired'));
            }

            return Inertia::render('Error', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })
    ->create();
