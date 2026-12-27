<?php

use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

test('the challenge cannot be opened without giving the password first', function () {
    $this->get(route('two-factor.login'))->assertRedirect(route('login'));
});

test('the right password is not enough when there is a second factor', function () {
    [$user] = userWithTwoFactor();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));

    $this->assertGuest();

    foreach (['dashboard', 'profile.edit', 'security.edit'] as $page) {
        $this->get(route($page))->assertRedirect(route('login'));
    }

    $this->get(route('two-factor.login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/TwoFactorChallenge'));
});

test('a valid code opens the session', function () {
    [$user, $secret] = userWithTwoFactor();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $this->post(route('two-factor.login.store'), ['code' => currentTwoFactorCode($secret)])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('a wrong code does not', function (array $form) {
    [$user] = userWithTwoFactor();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $this->post(route('two-factor.login.store'), $form)->assertSessionHasErrors();

    $this->assertGuest();
})->with([
    'wrong code' => [['code' => '000000']],
    'wrong recovery code' => [['recovery_code' => 'not-a-recovery-code']],
    'nothing at all' => [[]],
]);

test('a code cannot be used twice', function () {
    [$user, $secret] = userWithTwoFactor();
    $code = currentTwoFactorCode($secret);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.login.store'), ['code' => $code]);
    $this->assertAuthenticated();
    $this->post(route('logout'));

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.login.store'), ['code' => $code])->assertSessionHasErrors('code');

    $this->assertGuest();
});

test('a recovery code works once', function () {
    [$user] = userWithTwoFactor();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1']);
    $this->assertAuthenticatedAs($user);
    $this->post(route('logout'));

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertSessionHasErrors('recovery_code');

    $this->assertGuest();
});

test('resetting the password does not skip the second factor', function () {
    [$user] = userWithTwoFactor();

    $this->post(route('password.update'), [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'a-new-password',
        'password_confirmation' => 'a-new-password',
    ]);
    $this->assertGuest();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'a-new-password'])
        ->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
});
