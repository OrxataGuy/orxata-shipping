<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Http\Responses\SuccessfulPasswordResetLinkRequestResponse;

/**
 * Answers a failed request exactly like a successful one, so the form
 * does not reveal whether the email has an account.
 */
class PasswordResetLinkResponse extends SuccessfulPasswordResetLinkRequestResponse implements FailedPasswordResetLinkRequestResponse
{
    public function __construct()
    {
        parent::__construct(Password::RESET_LINK_SENT);
    }
}
