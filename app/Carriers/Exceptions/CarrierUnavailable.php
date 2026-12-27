<?php

namespace App\Carriers\Exceptions;

/**
 * No answer, or one that cannot be understood. What was asked may have been done or not.
 */
class CarrierUnavailable extends CarrierException
{
    public function __construct()
    {
        parent::__construct(__('carriers.errors.unavailable'));
    }
}
