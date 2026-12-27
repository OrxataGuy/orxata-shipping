<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

test('the forgotten password screen can be rendered', function () {
    $this->get(route('password.request'))->assertOk();
});

test('a reset link can be requested and opened', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) {
        $this->get(route('password.reset', $notification->token))->assertOk();

        return true;
    });
});

test('asking for a link does not reveal whether the email has an account', function () {
    Notification::fake();
    $user = User::factory()->create();

    // The second request in a row for the same account is not sent, and does not show either.
    foreach ([$user->email, $user->email, 'nobody@example.com'] as $email) {
        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $email])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('passwords.sent'))
            ->assertRedirect(route('password.request'));
    }

    Notification::assertSentTimes(ResetPassword::class, 1);
});

test('a mail failure does not reveal it either', function () {
    $this->mock(Dispatcher::class)->shouldReceive('send')->andThrow(new RuntimeException('The mail server is down'));
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHas('status', __('passwords.sent'));
});

test('the password can be reset once with a valid link', function () {
    $user = User::factory()->create();
    $form = [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'a-new-password',
        'password_confirmation' => 'a-new-password',
    ];

    $this->post(route('password.update'), $form)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'));

    expect(Hash::check('a-new-password', $user->refresh()->password))->toBeTrue();
    $this->assertGuest();

    $this->post(route('password.update'), $form)->assertSessionHasErrors('email');
});

test('a wrong link gives the same message for any email', function () {
    $user = User::factory()->create();

    foreach ([$user->email, 'nobody@example.com'] as $email) {
        $this->post(route('password.update'), [
            'token' => 'invalid-token',
            'email' => $email,
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ])->assertSessionHasErrors(['email' => __('passwords.token')]);
    }
});

test('the new password has to be long and not leaked', function (string $password) {
    $user = User::factory()->create();

    $this->post(route('password.update'), [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertSessionHasErrors('password');

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
})->with(['eleven-char', TestCase::LEAKED_PASSWORD]);
