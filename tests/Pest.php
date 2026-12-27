<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * A user with a working second factor, and the secret to generate codes for it.
 *
 * @return array{User, string}
 */
function userWithTwoFactor(): array
{
    $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();

    $user = User::factory()->withTwoFactor()->create(['two_factor_secret' => encrypt($secret)]);

    return [$user, $secret];
}

function currentTwoFactorCode(string $secret): string
{
    return app(Google2FA::class)->getCurrentOtp($secret);
}
