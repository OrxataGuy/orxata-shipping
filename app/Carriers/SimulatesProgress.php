<?php

namespace App\Carriers;

/**
 * Only for the fictional carriers: nobody moves their parcels, so a button does it.
 */
interface SimulatesProgress
{
    /**
     * Take the shipment to its next step on the carrier's side.
     */
    public function advance(string $trackingNumber): void;
}
