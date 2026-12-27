<?php

namespace App\Carriers\Data;

use App\Enums\ShipmentStatus;
use Carbon\CarbonImmutable;

final readonly class TrackingEvent
{
    public function __construct(
        public ShipmentStatus $status,
        public CarbonImmutable $occurredAt,
    ) {}
}
