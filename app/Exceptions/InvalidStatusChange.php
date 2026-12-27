<?php

namespace App\Exceptions;

use App\Enums\ShipmentStatus;
use RuntimeException;

class InvalidStatusChange extends RuntimeException
{
    public function __construct(ShipmentStatus $from, ShipmentStatus $to)
    {
        parent::__construct("A shipment cannot go from {$from->value} to {$to->value}");
    }
}
