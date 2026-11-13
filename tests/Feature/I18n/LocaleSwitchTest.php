<?php

declare(strict_types=1);

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Support\I18n\Locale;

/*
| Handover 19 (C3): POST /locale {locale}.
*/

it('switches a guest by session and a year-long cookie, then goes back', function (): void {
    $response = $this->from('/login')->post('/locale', ['locale' => 'bn']);

    $response->assertRedirect('/login')
        ->assertSessionHas(SetLocale::SESSION_KEY, 'bn')
        ->assertCookie(SetLocale::COOKIE, 'bn');

    $cookie = collect($response->headers->getCookies())
        ->first(fn ($cookie) => $cookie->getName() === SetLocale::COOKIE);
    expect($cookie?->getExpiresTime())->toBeGreaterThan(now()->addDays(360)->getTimestamp());

    // The page it returns to is now served in Bangla, catalog and all.
    $this->get('/login')->assertInertia(fn ($page) => $page
        ->where('locale', 'bn')
        ->where('messages', fn ($messages): bool => collect($messages)->get('shell.log_in') === 'লগ ইন')
    );
});

it('saves a signed-in student’s choice on the account', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/dashboard')
        ->post('/locale', ['locale' => 'bn'])
        ->assertRedirect('/dashboard')
        ->assertCookie(SetLocale::COOKIE, 'bn');

    expect($user->fresh()?->locale)->toBe(Locale::Bn);

    // And it follows them into a fresh session with no cookie.
    $this->flushSession();
    $this->actingAs($user->fresh() ?? $user)
        ->get('/dashboard')
        ->assertInertia(fn ($page) => $page->where('locale', 'bn'));
});

it('lets a student switch back to English', function (): void {
    $user = User::factory()->create();
    $user->locale = Locale::Bn;
    $user->save();

    $this->actingAs($user)->from('/dashboard')->post('/locale', ['locale' => 'en']);

    expect($user->fresh()?->locale)->toBe(Locale::En);
});

it('rejects an unsupported locale and changes nothing', function (string $value): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/dashboard')
        ->post('/locale', ['locale' => $value])
        ->assertRedirect('/dashboard')
        ->assertSessionHasErrors('locale')
        ->assertCookieMissing(SetLocale::COOKIE);

    expect($user->fresh()?->locale)->toBeNull();
})->with(['de', 'bn-BD', '', 'EN']);

it('answers a JSON caller with the locale instead of a redirect', function (): void {
    $this->postJson('/locale', ['locale' => 'bn'])
        ->assertOk()
        ->assertExactJson(['data' => ['locale' => 'bn']])
        ->assertCookie(SetLocale::COOKIE, 'bn');
});

it('redirects an Inertia switch back to the page it came from', function (): void {
    $this->from('/login')
        ->withHeaders(['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest'])
        ->post('/locale', ['locale' => 'bn'])
        ->assertRedirect('/login');
});

it('is a named POST route inside the web stack (session, CSRF)', function (): void {
    $route = app('router')->getRoutes()->getByName('locale.update');

    expect($route)->not->toBeNull()
        ->and($route?->methods())->toContain('POST')
        ->and($route?->gatherMiddleware())->toContain('web');
});
