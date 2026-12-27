<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

test('logging in changes the session id and destroys the old one', function () {
    $user = User::factory()->create();
    $this->withSession(['before' => 'login'])->get(route('login'));
    $before = Session::getId();

    $this->withCookie(config('session.cookie'), $before)
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $this->assertAuthenticated();
    expect(Session::getId())->not->toBe($before)
        ->and(Session::getHandler()->read($before))->toBe('');
});

test('logging out destroys the session', function () {
    $user = User::factory()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $before = Session::getId();

    $this->withCookie(config('session.cookie'), $before)->withSession(['private' => 'data'])->post(route('logout'));

    $this->assertGuest();
    expect(Session::getId())->not->toBe($before)
        ->and(Session::getHandler()->read($before))->toBe('')
        ->and(Session::has('private'))->toBeFalse();
});

test('changing the password anywhere closes the sessions that were open', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $user->update(['password' => Hash::make('changed-elsewhere')]);

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('the browser only sends the cookie to this site, and scripts cannot read it', function () {
    $cookie = $this->get(route('login'))->getCookie(config('session.cookie'), decrypt: false);

    expect($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax')
        ->and($cookie->getDomain())->toBeEmpty();
});

test('over HTTPS the cookie is secure and tied to this subdomain', function () {
    $config = config_with_url('https://shipping.example.com');

    expect($config['secure'])->toBeTrue()
        ->and($config['cookie'])->toStartWith('__Host-')
        ->and($config['domain'])->toBeEmpty()
        ->and(config_with_url('http://localhost:8400')['secure'])->toBeFalse();
});

/** @return array<string, mixed> */
function config_with_url(string $url): array
{
    $original = $_SERVER['APP_URL'] ?? null;
    $_SERVER['APP_URL'] = $url;

    try {
        return require config_path('session.php');
    } finally {
        $_SERVER['APP_URL'] = $original;
    }
}
