<?php

namespace App\Http\Responses;

use Inertia\Inertia;
use Laravel\Fortify\Http\Responses\LogoutResponse as FortifyLogoutResponse;

/**
 * Throws away the key that encrypts the pages kept in the browser's history,
 * so the back button cannot show addresses or credentials after logging out.
 */
class LogoutResponse extends FortifyLogoutResponse
{
    public function toResponse($request)
    {
        Inertia::clearHistory();

        return parent::toResponse($request);
    }
}
