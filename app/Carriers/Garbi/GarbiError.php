<?php

namespace App\Carriers\Garbi;

use RuntimeException;

/**
 * An error answer from Garbí's server, with its own code.
 */
class GarbiError extends RuntimeException
{
    public function __construct(public readonly string $errorCode)
    {
        parent::__construct("Garbí answered {$errorCode}");
    }
}
