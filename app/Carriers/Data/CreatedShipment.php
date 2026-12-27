<?php

namespace App\Carriers\Data;

final readonly class CreatedShipment
{
    /**
     * @param  string|null  $label  The PDF, from the carriers that give it now and never again
     */
    public function __construct(
        public string $trackingNumber,
        public ?int $priceCents,
        public ?string $label = null,
    ) {}
}
