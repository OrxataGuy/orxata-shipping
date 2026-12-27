<?php

namespace App\Actions\Shipments;

use App\Carriers\CarrierRegistry;
use App\Carriers\Exceptions\CarrierException;
use App\Carriers\SimulatesProgress;
use App\Models\Shipment;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class SimulateProgress
{
    public function __construct(
        private readonly CarrierRegistry $carriers,
        private readonly RefreshShipment $refresh,
    ) {}

    /**
     * Move the parcel on the fictional carrier's side, and then find out as with any other.
     *
     * @throws CarrierException
     */
    public function handle(Shipment $shipment): Shipment
    {
        $adapter = $this->carriers->forUser($shipment->user, $shipment->carrier_code);

        if (! $adapter instanceof SimulatesProgress || $shipment->tracking_number === null) {
            throw new NotFoundHttpException;
        }

        $adapter->advance($shipment->tracking_number);

        return $this->refresh->handle($shipment);
    }
}
