<?php

namespace App\Carriers\Data;

final readonly class CreatedShipment
{
    public function __construct(
        public string $trackingNumber,
        public ?int $priceCents,
    ) {}
}
