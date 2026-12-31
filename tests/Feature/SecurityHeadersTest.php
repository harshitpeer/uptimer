<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;

beforeEach(fn () => config(['app.debug' => false]));

it('sends security headers with every kind of response', function (string $path, int $status) {
    $this->get($path)
        ->assertStatus($status)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
        ->assertHeader('Cross-Origin-Resource-Policy', 'same-site')
        ->assertHeader('Content-Security-Policy', "default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
})->with([
    'page' => ['/login', 200],
    'redirect' => ['/dashboard', 302],
    'missing page' => ['/no-such-page', 404],
]);

it('asks browsers to stay on https only when the request used https', function () {
    $this->get('https://uptime.example.com/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    $this->get('http://uptime.example.com/login')->assertHeaderMissing('Strict-Transport-Security');
});

it('lets development tools run their inline script in debug mode', function () {
    config(['app.debug' => true]);

    $policy = $this->get('/login')->assertOk()->headers->get('Content-Security-Policy');

    expect(Vite::cspNonce())->not->toBeEmpty()
        ->and($policy)->toEndWith("; script-src 'self' 'nonce-".Vite::cspNonce()."'");
});

it('leaves the content policy off error pages only in debug mode', function () {
    Route::get('/broken', fn () => throw new RuntimeException('Broken'));

    config(['app.debug' => true]);
    $this->get('/broken')->assertInternalServerError()->assertHeaderMissing('Content-Security-Policy');

    config(['app.debug' => false]);
    $this->get('/broken')->assertInternalServerError()->assertHeader('Content-Security-Policy');
});
