<?php

namespace App\Actions\Shipments;

use App\Carriers\CarrierRegistry;
use App\Carriers\Data\ShipmentDetails;
use App\Carriers\Exceptions\CarrierException;
use App\Models\User;

class QuoteShipment
{
    public function __construct(private readonly CarrierRegistry $carriers) {}

    /**
     * @return int|null Cents, or null if the carrier does not say the price in advance
     *
     * @throws CarrierException
     */
    public function handle(User $user, string $carrierCode, ShipmentDetails $details): ?int
    {
        return $this->carriers->forUser($user, $carrierCode)->quote($details);
    }
}
