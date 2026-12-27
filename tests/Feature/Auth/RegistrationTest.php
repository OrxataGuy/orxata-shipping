<?php

use App\Models\User;
use App\Notifications\AccountAlreadyExists;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function registrationForm(array $overrides = []): array
{
    return [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'a-long-password',
        'password_confirmation' => 'a-long-password',
        ...$overrides,
    ];
}

test('the registration screen can be rendered', function () {
    $this->get(route('register'))->assertOk();
});

test('a new account is created and has to verify its email', function () {
    Notification::fake();

    $this->post(route('register.store'), registrationForm(['email' => 'Ada@Example.com']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'));

    $user = User::sole();

    expect($user->email)->toBe('ada@example.com')
        ->and($user->hasVerifiedEmail())->toBeFalse();

    $this->assertGuest();
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('an existing email gets the same answer, and its owner a warning', function () {
    Notification::fake();

    $new = $this->post(route('register.store'), registrationForm());
    $message = session('status');

    $user = User::sole();
    $password = $user->password;

    $existing = $this->post(route('register.store'), registrationForm(['name' => 'Somebody else', 'password' => 'another-password', 'password_confirmation' => 'another-password']));

    $existing->assertSessionHasNoErrors();
    expect($existing->headers->get('Location'))->toBe($new->headers->get('Location'))
        ->and(session('status'))->toBe($message)
        ->and(User::count())->toBe(1)
        ->and($user->refresh()->name)->toBe('Ada Lovelace')
        ->and($user->password)->toBe($password);

    Notification::assertSentTo($user, AccountAlreadyExists::class);
});

test('a mail failure does not tell both cases apart', function () {
    $this->mock(Dispatcher::class)->shouldReceive('send')->andThrow(new RuntimeException('The mail server is down'));

    $this->post(route('register.store'), registrationForm())->assertRedirect(route('login'));
    $this->post(route('register.store'), registrationForm())->assertRedirect(route('login'));
});

test('the answer always takes the same time', function () {
    Notification::fake();

    $this->post(route('register.store'), registrationForm());

    Sleep::assertSleptTimes(1);
});

test('registration rejects invalid data', function (array $overrides, string $field) {
    $this->post(route('register.store'), registrationForm($overrides))->assertSessionHasErrors($field);

    expect(User::count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'an invalid email' => [['email' => 'not-an-email'], 'email'],
    'an email that is not text' => [['email' => ['a@example.com']], 'email'],
    'a short password' => [['password' => 'eleven-char', 'password_confirmation' => 'eleven-char'], 'password'],
    'a leaked password' => [['password' => TestCase::LEAKED_PASSWORD, 'password_confirmation' => TestCase::LEAKED_PASSWORD], 'password'],
    'a password typed differently' => [['password_confirmation' => 'something-else'], 'password'],
]);

test('extra fields are ignored', function () {
    Notification::fake();

    $this->post(route('register.store'), registrationForm(['email_verified_at' => now()->toDateTimeString()]));

    expect(User::sole()->hasVerifiedEmail())->toBeFalse();
});
