<?php

use App\Models\User;

test('pages carry the security headers', function () {
    $response = $this->get(route('login'))
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeaderMissing('Strict-Transport-Security');

    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("default-src 'self'", "frame-ancestors 'none'", "object-src 'none'")
        ->not->toContain('unsafe-inline', 'unsafe-eval');
});

test('HSTS is only sent over HTTPS', function () {
    $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
});

test('every inline script and style carries the nonce of that answer', function () {
    $response = $this->get(route('login'));
    preg_match("/'nonce-([^']+)'/", $response->headers->get('Content-Security-Policy'), $policy);

    preg_match_all('/<(?:script|style)\b(?![^>]*type="application\/json")[^>]*>/', $response->getContent(), $tags);

    expect($tags[0])->not->toBeEmpty()->each->toContain('nonce="'.$policy[1].'"')
        ->and($this->get(route('login'))->headers->get('Content-Security-Policy'))->not->toContain($policy[1]);
});

test('error pages carry them too', function () {
    $this->get('/does-not-exist')->assertNotFound()->assertHeader('X-Frame-Options', 'DENY');
});

test('pages only receive the user fields that they show', function () {
    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('auth.user', fn ($user) => $user->keys()->sort()->values()->all() === ['email', 'email_verified_at', 'name']));
});
