<?php

declare(strict_types=1);

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Support\I18n\Locale;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Session\Middleware\StartSession;

/*
| Handover 19 (C3): SetLocale picks the request's locale — user → session →
| cookie → Accept-Language → en — before HandleInertiaRequests shares the
| catalog for it.
*/

it('runs after the session starts and before Inertia shares its props', function (): void {
    /** @var list<string> $web */
    $web = app(Kernel::class)->getMiddlewareGroups()['web'];

    $setLocale = array_search(SetLocale::class, $web, strict: true);
    $inertia = array_search(HandleInertiaRequests::class, $web, strict: true);
    $session = array_search(StartSession::class, $web, strict: true);

    expect($setLocale)->toBeInt()
        ->and($setLocale)->toBeGreaterThan($session)
        ->and($setLocale)->toBeLessThan($inertia);
});

it('defaults to English with no signal at all', function (): void {
    $this->withHeaders(['Accept-Language' => ''])
        ->get('/login')
        ->assertInertia(fn ($page) => $page->where('locale', 'en'));
});

it('honours the browser language, in its q-order', function (): void {
    $this->withHeaders(['Accept-Language' => 'fr-FR,bn-BD;q=0.8,en;q=0.5'])
        ->get('/login')
        ->assertInertia(fn ($page) => $page->where('locale', 'bn'));

    $this->withHeaders(['Accept-Language' => 'en-US,bn;q=0.9'])
        ->get('/login')
        ->assertInertia(fn ($page) => $page->where('locale', 'en'));
});

it('prefers the cookie over the browser language', function (): void {
    $this->withCookie(SetLocale::COOKIE, 'bn')
        ->withHeaders(['Accept-Language' => 'en-US'])
        ->get('/login')
        ->assertInertia(fn ($page) => $page->where('locale', 'bn'));
});

it('prefers the session over the cookie', function (): void {
    $this->withSession([SetLocale::SESSION_KEY => 'en'])
        ->withCookie(SetLocale::COOKIE, 'bn')
        ->get('/login')
        ->assertInertia(fn ($page) => $page->where('locale', 'en'));
});

it('prefers the account over everything else', function (): void {
    $user = User::factory()->create();
    $user->locale = Locale::Bn;
    $user->save();

    $this->actingAs($user)
        ->withSession([SetLocale::SESSION_KEY => 'en'])
        ->withCookie(SetLocale::COOKIE, 'en')
        ->withHeaders(['Accept-Language' => 'en'])
        ->get('/dashboard')
        ->assertInertia(fn ($page) => $page->where('locale', 'bn'));
});

it('falls through a user who never chose', function (): void {
    $this->actingAs(User::factory()->create())
        ->withCookie(SetLocale::COOKIE, 'bn')
        ->get('/dashboard')
        ->assertInertia(fn ($page) => $page->where('locale', 'bn'));
});

it('ignores an unsupported or tampered value and keeps looking', function (): void {
    $this->withSession([SetLocale::SESSION_KEY => 'xx'])
        ->withCookie(SetLocale::COOKIE, '<script>')
        ->withHeaders(['Accept-Language' => 'bn'])
        ->get('/login')
        ->assertInertia(fn ($page) => $page->where('locale', 'bn'));
});

it('sets the application locale, so server-side messages follow', function (): void {
    $this->withCookie(SetLocale::COOKIE, 'bn')
        ->post('/locale', ['locale' => 'de'])
        ->assertSessionHasErrors(['locale' => 'নির্বাচিত ভাষা সঠিক নয়।']);
});

it('renders the document lang attribute from the chosen locale', function (): void {
    $this->withCookie(SetLocale::COOKIE, 'bn')
        ->get('/login')
        ->assertSee('<html lang="bn">', escape: false);
});
