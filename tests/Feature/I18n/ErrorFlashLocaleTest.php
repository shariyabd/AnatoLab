<?php

declare(strict_types=1);

use App\Exceptions\AIProviderException;
use App\Models\User;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;

/*
| The two messages bootstrap/app.php composes itself — the expired-form flash
| and the AI-unavailable message — follow the reader's language like every
| other string (handover 19, C3), rather than always arriving in English.
*/

beforeEach(function (): void {
    // An expired CSRF token, raised the way ValidateCsrfToken raises it; the
    // middleware itself is skipped under unit tests.
    Route::middleware('web')->post('/_test/expired-form', static function (): never {
        throw new TokenMismatchException('CSRF token mismatch.');
    });

    Route::middleware('web')->post('/_test/ai-down', static function (): never {
        throw AIProviderException::unavailable('provider-x');
    });
});

it('explains an expired form in Bangla to a Bangla reader', function (): void {
    $this->actingAs(User::factory()->create(['locale' => 'bn']))
        ->from('/dashboard')
        ->post('/_test/expired-form')
        ->assertRedirect('/dashboard')
        ->assertSessionHas('error', 'আপনার সেশনের মেয়াদ শেষ হয়ে গেছে। আবার চেষ্টা করুন।');
});

it('explains an expired form in English by default', function (): void {
    $this->actingAs(User::factory()->create(['locale' => null]))
        ->from('/dashboard')
        ->post('/_test/expired-form')
        ->assertSessionHas('error', 'Your session expired. Please try again.');
});

it('says the AI tutor is unavailable in the reader\'s language, naming no provider', function (): void {
    $response = $this->actingAs(User::factory()->create(['locale' => 'bn']))
        ->postJson('/_test/ai-down')
        ->assertStatus(503);

    expect($response->json('message'))->toBe(__('errors.ai_unavailable', [], 'bn'))
        ->and((string) $response->getContent())->not->toContain('provider-x');
});
