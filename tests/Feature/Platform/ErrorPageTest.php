<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Expected HTTP errors render the friendly Inertia page in every environment —
| phpunit.xml runs with APP_DEBUG=true, which is exactly the case that used to
| fall through to Laravel's plain page. A 500 keeps the debug page locally.
*/

beforeEach(function (): void {
    Route::middleware(['web'])->get('/__test__/forbidden', fn (): never => abort(403));
    Route::middleware(['web'])->get('/__test__/expired', fn (): never => abort(419));
    Route::middleware(['web'])->get('/__test__/down', fn (): never => abort(503));
    Route::middleware(['web'])->get('/__test__/boom', function (): never {
        throw new RuntimeException('kaboom');
    });
});

it('renders the Inertia error page for an unknown URL, with debug on', function (): void {
    expect(config('app.debug'))->toBeTrue();

    $this->get('/definitely-not-a-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
});

it('knows who is signed in on a 404 for an unmatched URL', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/definitely-not-a-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('auth.user.id', $user->id));
});

it('renders the error page for 403, 419 and 503', function (string $uri, int $status): void {
    $this->actingAs(User::factory()->create())
        ->get($uri)
        ->assertStatus($status)
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', $status));
})->with([
    'forbidden' => ['/__test__/forbidden', 403],
    'expired without a form to return to' => ['/__test__/expired', 419],
    'maintenance' => ['/__test__/down', 503],
]);

it('sends an expired form post back to the form with a message', function (): void {
    $this->from('/login')
        ->get('/__test__/expired')
        ->assertRedirect('/login')
        ->assertSessionHas('error');
});

it('keeps JSON errors as JSON', function (): void {
    $this->getJson('/definitely-not-a-page')
        ->assertNotFound()
        ->assertHeader('content-type', 'application/json');
});

it('keeps the debug page for a 500 while debug is on', function (): void {
    $response = $this->get('/__test__/boom')->assertStatus(500);

    expect($response->headers->get('X-Inertia'))->toBeNull()
        ->and((string) $response->getContent())->not->toContain('"component":"Error"');
});

it('renders the friendly page for a 500 once debug is off', function (): void {
    config(['app.debug' => false]);

    $this->get('/__test__/boom')
        ->assertStatus(500)
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 500));
});

it('answers a stray POST with a 404, not a 405 or a 419', function (): void {
    $this->post('/definitely-not-a-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
});

/*
| Handover 19 QA: a 404 thrown by route-model binding happens inside
| SubstituteBindings. SetLocale and HandleInertiaRequests are prioritised ahead
| of it, so that page still gets the student's language, their account and the
| string catalog — before, it rendered raw `shell.*` keys in English.
*/
it('renders a route-model-binding 404 in the student\'s language, with the catalog', function (): void {
    $user = User::factory()->admin()->create(['locale' => 'bn']);

    $this->actingAs($user)
        ->get('/admin/organs/no-such-organ/edit')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 404)
            ->where('locale', 'bn')
            ->where('auth.user.id', $user->id)
            ->where('messages', fn ($messages): bool => collect($messages)->get('shell.skip_to_content') === 'মূল বিষয়বস্তুতে যান'));
});
