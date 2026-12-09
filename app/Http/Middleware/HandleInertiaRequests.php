<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\I18n\Locale;
use App\Support\I18n\TranslationCatalog;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Props shared with every Inertia page.
 *
 * Keep this small and non-secret. Everything here is serialised into the HTML
 * of every response, so it is public by definition: no API keys, no provider
 * names, no answer keys (docs/engineering.md §10, invariant 4).
 */
final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(private readonly TranslationCatalog $catalog) {}

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        // SetLocale runs first in the web group and has already chosen this.
        $locale = Locale::fromLoose(app()->getLocale()) ?? Locale::default();
        $messages = $this->catalog->messages($locale);

        return [
            ...parent::share($request),

            'auth' => [
                // Explicit field list rather than the model: $hidden protects
                // the password, but an accidental new column would otherwise
                // ship to the browser the moment it is added.
                'user' => $user instanceof User ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'educationLevel' => $user->education_level->value,
                    'difficultyPreference' => $user->difficulty_preference->value,
                    'xp' => $user->xp,
                    'level' => $user->level,
                    // Handover 44: shows the teacher entry points. Never an
                    // authorization decision — the policies make those.
                    'isTeacher' => $user->isTeacher(),
                ] : null,
            ],

            // Features register nav entries in config/navigation.php and never
            // edit the layout (docs/feature-plan.md §7.4).
            'navigation' => $this->navigationFor($user, $messages),

            // Handover 24: presentation mode and narrator for the layout and useLearningMode().
            'learningMode' => app(\App\Services\Learning\LearningModeResolver::class)->sharedProp($user instanceof User ? $user : null),

            /*
            | Localisation — handover 19 (C3). `messages` is the flat UI
            | catalog for the current locale with English laid underneath
            | (App\Support\I18n\TranslationCatalog), read on the client by
            | resources/js/i18n/useI18n.ts. Public text only, like everything
            | else here.
            */
            'locale' => $locale->value,
            'locales' => Locale::options(),
            'messages' => $messages,

            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],

            /*
            | The current CSRF token, so the browser can keep
            | `<meta name="csrf-token">` in step with the session.
            |
            | The meta tag is rendered once, when the document loads, but
            | logging in and registering both call session()->regenerate() —
            | and both are Inertia visits, so the document is never reloaded
            | and the tag keeps the token from before the rotation. Every
            | `fetch` in resources/js/composables then sends a token the
            | session has replaced, and the student is told their session
            | expired at the moment they signed in.
            |
            | Handover 14 found this walking PRD §44: a newly registered
            | student could not ask the tutor, answer a question, run a
            | mission, step a simulation, or record a lesson step, because
            | every one of those is such a `fetch`.
            |
            | Not a secret: the same value is already in the page's own meta
            | tag, and a CSRF token is only useful to the session that holds
            | it.
            */
            'csrfToken' => $request->session()->token(),
        ];
    }

    /**
     * Only entries this user's role may see, sorted by their declared order so
     * appending to the config never depends on line position.
     *
     * Labels are localised here, not in config/navigation.php: an entry's
     * label is the catalog key `shell.nav.<key>` when the catalog has one, and
     * the config's English `label` otherwise — so a feature that registers an
     * entry without adding a string still renders, just untranslated.
     *
     * @param  array<string, string>  $messages
     * @return array<string, list<array<string, mixed>>>
     */
    private function navigationFor(?User $user, array $messages): array
    {
        $role = $user?->role->value;

        $sections = [];

        /** @var array<string, list<array<string, mixed>>> $configured */
        $configured = config('navigation', []);

        foreach ($configured as $section => $items) {
            $visible = array_values(array_filter(
                $items,
                static function (array $item) use ($role): bool {
                    /** @var list<string> $roles */
                    $roles = $item['roles'] ?? [];

                    return $role !== null && in_array($role, $roles, strict: true);
                },
            ));

            usort(
                $visible,
                static fn (array $a, array $b): int => ($a['order'] ?? 0) <=> ($b['order'] ?? 0),
            );

            $sections[$section] = array_map(
                static fn (array $item): array => [
                    'key' => $item['key'],
                    'label' => $messages["shell.nav.{$item['key']}"] ?? $item['label'],
                    'href' => route($item['route']),
                    'icon' => $item['icon'] ?? null,
                ],
                $visible,
            );
        }

        return $sections;
    }
}
