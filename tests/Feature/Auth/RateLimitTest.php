<?php

use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Inertia\Support\SessionKey;

beforeEach(fn () => Notification::fake());

/** @return array<string, string> */
function fromIp(string $ip): array
{
    return ['REMOTE_ADDR' => $ip];
}

test('login allows five attempts per minute for each email', function () {
    $user = User::factory()->create();
    $attempt = fn (string $email) => $this->post(route('login.store'), ['email' => $email, 'password' => 'wrong']);

    foreach (range(1, 5) as $_) {
        $attempt($user->email)->assertRedirect();
    }

    $attempt(strtoupper($user->email))->assertTooManyRequests();
    $attempt('another@example.com')->assertRedirect();

    $this->travel(61)->seconds();
    $attempt($user->email)->assertRedirect();
});

test('login also limits each IP, so nobody can go through a list of emails', function () {
    $attempt = fn (int $n) => $this->post(route('login.store'), ['email' => "user{$n}@example.com", 'password' => 'wrong']);

    foreach (range(1, 30) as $n) {
        $attempt($n)->assertRedirect();
    }

    $attempt(31)->assertTooManyRequests();

    $this->withServerVariables(fromIp('203.0.113.9'));
    $attempt(32)->assertRedirect();
});

test('the second factor limits the attempts on an account, whatever the IP', function () {
    [$user, $secret] = userWithTwoFactor();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    foreach (range(1, 5) as $n) {
        $this->withServerVariables(fromIp("203.0.113.{$n}"))
            ->post(route('two-factor.login.store'), ['code' => '000000'])
            ->assertRedirect();
    }

    // Even the right code is refused once the limit is reached.
    $this->withServerVariables(fromIp('203.0.113.99'))
        ->post(route('two-factor.login.store'), ['code' => currentTwoFactorCode($secret)])
        ->assertTooManyRequests();

    $this->assertGuest();
});

test('registration is limited by email and by IP', function () {
    $register = fn (string $email) => $this->post(route('register.store'), [
        'name' => 'Ada',
        'email' => $email,
        'password' => 'a-long-password',
        'password_confirmation' => 'a-long-password',
    ]);

    foreach (range(1, 3) as $_) {
        $register('ada@example.com')->assertRedirect();
    }
    $register('ada@example.com')->assertTooManyRequests();

    foreach (range(1, 7) as $n) {
        $register("user{$n}@example.com")->assertRedirect();
    }
    $register('one-more@example.com')->assertTooManyRequests();
});

test('password recovery is limited the same way for emails with and without account', function () {
    $user = User::factory()->create();

    foreach ([$user->email, 'nobody@example.com'] as $email) {
        foreach (range(1, 3) as $_) {
            $this->post(route('password.email'), ['email' => $email])->assertRedirect();
        }

        $this->post(route('password.email'), ['email' => $email])->assertTooManyRequests();
    }
});

test('trying reset links is limited', function () {
    $attempt = fn () => $this->post(route('password.update'), [
        'token' => 'guess',
        'email' => 'ada@example.com',
        'password' => 'a-long-password',
        'password_confirmation' => 'a-long-password',
    ]);

    foreach (range(1, 10) as $_) {
        $attempt()->assertRedirect();
    }

    $attempt()->assertTooManyRequests();
});

test('resending the verification email is limited', function () {
    $this->actingAs(User::factory()->unverified()->create());

    foreach (range(1, 10) as $_) {
        $this->post(route('verification.send'))->assertRedirect();
    }

    $this->post(route('verification.send'))->assertTooManyRequests();
});

test('changing the profile is limited, because it tells whether an email is taken', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    foreach (range(1, 10) as $_) {
        $this->patch(route('profile.update'), ['name' => 'Ada', 'email' => $user->email])->assertRedirect();
    }

    $this->patch(route('profile.update'), ['name' => 'Ada', 'email' => $user->email])->assertTooManyRequests();
});

test('a form that hits the limit stays on its page and shows a message', function () {
    foreach (range(1, 6) as $_) {
        $response = $this->from(route('login'))
            ->withHeader('X-Inertia', 'true')
            ->post(route('login.store'), ['email' => 'ada@example.com', 'password' => 'wrong']);
    }

    $response->assertRedirect(route('login'));

    expect(session(SessionKey::FLASH_DATA))->toBe([
        'toast' => ['type' => 'error', 'message' => __('Too many attempts. Wait a while and try again.')],
    ]);
});
