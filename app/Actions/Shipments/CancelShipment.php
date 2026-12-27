<?php

namespace App\Actions\Shipments;

use App\Carriers\CarrierRegistry;
use App\Carriers\Exceptions\CarrierException;
use App\Carriers\Exceptions\CarrierRejected;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;

class CancelShipment
{
    public function __construct(
        private readonly CarrierRegistry $carriers,
        private readonly ChangeShipmentStatus $changeStatus,
    ) {}

    /**
     * @throws CarrierException
     */
    public function handle(Shipment $shipment): Shipment
    {
        $adapter = $this->carriers->forUser($shipment->user, $shipment->carrier_code);

        if (! $adapter::canCancel($shipment->status)) {
            throw new CarrierRejected(__('carriers.errors.cannot_cancel'));
        }

        $adapter->cancel((string) $shipment->tracking_number);

        return $this->changeStatus->handle($shipment, ShipmentStatus::Cancelled);
    }
}
