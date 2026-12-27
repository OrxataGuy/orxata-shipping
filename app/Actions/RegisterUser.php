<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\AccountAlreadyExists;
use Illuminate\Auth\Events\Registered;

class RegisterUser
{
    /**
     * Create the account, or warn its owner by email if it already exists.
     *
     * The caller gets nothing back on purpose: whoever fills in the form
     * must not find out whether the email was already registered.
     */
    public function handle(string $name, string $email, string $password): void
    {
        // Relies on the unique index, so two simultaneous requests are safe too.
        $user = User::createOrFirst(
            ['email' => $email],
            ['name' => $name, 'password' => $password],
        );

        // A mail failure is reported but not shown: it would tell both cases apart.
        rescue(fn () => $user->wasRecentlyCreated
            ? event(new Registered($user))
            : $user->notify(new AccountAlreadyExists));
    }
}
