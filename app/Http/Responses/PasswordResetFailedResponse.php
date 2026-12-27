<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Http\Responses\FailedPasswordResetResponse;

/**
 * Gives the same message for an unknown email and for a wrong or expired link.
 */
class PasswordResetFailedResponse extends FailedPasswordResetResponse
{
    public function __construct()
    {
        parent::__construct(Password::INVALID_TOKEN);
    }
}
