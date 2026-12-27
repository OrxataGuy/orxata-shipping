<?php

namespace App\Carriers\Data;

final readonly class ShipmentDetails
{
    /**
     * @param  int  $weightGrams  Of all the parcels together
     */
    public function __construct(
        public Address $sender,
        public Address $recipient,
        public int $parcels,
        public int $weightGrams,
    ) {}
}
