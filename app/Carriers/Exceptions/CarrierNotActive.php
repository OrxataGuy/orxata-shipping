<?php

namespace App\Carriers\Exceptions;

/**
 * The user has not activated this carrier, or has deactivated it.
 */
class CarrierNotActive extends CarrierException
{
    public function __construct()
    {
        parent::__construct(__('carriers.errors.not_active'));
    }
}
