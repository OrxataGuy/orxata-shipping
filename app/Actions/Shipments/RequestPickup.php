<?php

namespace App\Actions\Shipments;

use App\Carriers\CarrierRegistry;
use App\Carriers\Data\PickupWindow;
use App\Carriers\Exceptions\CarrierException;
use App\Carriers\Exceptions\CarrierRejected;
use App\Models\Shipment;

class RequestPickup
{
    public function __construct(private readonly CarrierRegistry $carriers) {}

    /**
     * @throws CarrierException
     */
    public function handle(Shipment $shipment, PickupWindow $window): void
    {
        $adapter = $this->carriers->forUser($shipment->user, $shipment->carrier_code);

        if (! $shipment->canRequestPickup()) {
            throw new CarrierRejected(__('carriers.errors.pickup_not_possible'));
        }

        $reference = $adapter->requestPickup((string) $shipment->tracking_number, $shipment->details(), $window);

        $shipment->update([
            'pickup_date' => $window->date->toDateString(),
            'pickup_from' => $window->from,
            'pickup_until' => $window->until,
            'pickup_reference' => $reference,
        ]);
    }
}
