<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

test('security page is displayed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Security')
            ->where('canManageTwoFactor', true)
            ->where('twoFactorEnabled', false),
        );
});

test('security page requires password confirmation when enabled', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->get(route('security.edit'));

    $response->assertRedirect(route('password.confirm'));
});

test('security page renders without two factor when feature is disabled', function () {
    config(['fortify.features' => []]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Security')
            ->where('canManageTwoFactor', false)
            ->missing('twoFactorEnabled')
            ->missing('requiresConfirmation'),
        );
});

test('password can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('security.edit'));

    expect(Hash::check('a-new-password', $user->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ]);

    $response
        ->assertSessionHasErrors('current_password')
        ->assertRedirect(route('security.edit'));
});

test('the new password has to be long and not leaked', function (string $password) {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertSessionHasErrors('password');

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
})->with(['eleven-char', TestCase::LEAKED_PASSWORD]);

test('changing the password keeps this session open', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $this->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'a-new-password',
        'password_confirmation' => 'a-new-password',
    ])->assertSessionHasNoErrors();

    $this->get(route('dashboard'))->assertOk();
});

test('every change to the second factor asks for the password first', function (string $method, string $route) {
    [$user] = userWithTwoFactor();
    $this->actingAs($user);

    $this->call($method, route($route))->assertRedirect(route('password.confirm'));

    // A confirmation from more than 15 minutes ago does not count.
    $this->withSession(['auth.password_confirmed_at' => now()->subMinutes(16)->unix()])
        ->call($method, route($route))
        ->assertRedirect(route('password.confirm'));

    expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
})->with([
    'enable' => ['POST', 'two-factor.enable'],
    'confirm' => ['POST', 'two-factor.confirm'],
    'disable' => ['DELETE', 'two-factor.disable'],
    'see the QR code' => ['GET', 'two-factor.qr-code'],
    'see the secret' => ['GET', 'two-factor.secret-key'],
    'see the recovery codes' => ['GET', 'two-factor.recovery-codes'],
    'change the recovery codes' => ['POST', 'two-factor.regenerate-recovery-codes'],
]);

test('the second factor only starts to work after confirming a code', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => now()->unix()]);

    $this->post(route('two-factor.enable'))->assertSessionHasNoErrors();
    expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeFalse();

    $this->post(route('two-factor.confirm'), ['code' => '000000']);
    expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeFalse();

    $this->post(route('two-factor.confirm'), ['code' => currentTwoFactorCode(decrypt($user->two_factor_secret))]);
    expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
});
