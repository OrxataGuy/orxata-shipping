<?php

namespace App\Carriers\Exceptions;

class InvalidCredentials extends CarrierException
{
    public function __construct()
    {
        parent::__construct(__('carriers.errors.invalid_credentials'));
    }
}
