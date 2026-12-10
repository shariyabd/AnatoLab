<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
| Handover 30 phase 3: the show-me routes and their rate limit (no content needed).
*/

it('registers the four named routes', function (): void {
    foreach (['api.v1.show-me', 'api.v1.show-me.match', 'api.v1.show-me.options', 'api.v1.show-me.complete'] as $name) {
        expect(Route::has($name))->toBeTrue($name);
    }

    expect(route('api.v1.show-me', [], false))->toBe('/api/v1/show-me');
});

it('rejects a guest on every endpoint', function (): void {
    $this->postJson(route('api.v1.show-me'), [])->assertUnauthorized();
    $this->postJson(route('api.v1.show-me.match'), [])->assertUnauthorized();
    $this->getJson(route('api.v1.show-me.options'))->assertUnauthorized();
    $this->postJson(route('api.v1.show-me.complete'), [])->assertUnauthorized();
});

it('limits a learner to 30 show-me requests a minute', function (): void {
    $this->actingAs(User::factory()->create());

    for ($i = 0; $i < 30; $i++) {
        $this->postJson(route('api.v1.show-me.match'), [])->assertUnprocessable();
    }

    $this->postJson(route('api.v1.show-me.match'), [])->assertTooManyRequests();
});
