<?php

namespace App\Actions\Shipments;

use App\Carriers\CarrierAdapter;
use App\Carriers\CarrierRegistry;
use App\Carriers\Exceptions\CarrierException;
use App\Carriers\Exceptions\CarrierRejected;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;

class RefreshShipment
{
    /** Before this, a carrier that did not answer could still be registering the shipment. */
    private const int MINUTES_TO_GIVE_UP = 5;

    public function __construct(
        private readonly CarrierRegistry $carriers,
        private readonly ChangeShipmentStatus $changeStatus,
    ) {}

    /**
     * Ask the carrier what has happened to the shipment and bring it up to date.
     *
     * @throws CarrierException
     */
    public function handle(Shipment $shipment): Shipment
    {
        $adapter = $this->carriers->forUser($shipment->user, $shipment->carrier_code);

        if ($shipment->status === ShipmentStatus::Unconfirmed) {
            return $this->confirm($shipment, $adapter);
        }

        foreach ($adapter->track((string) $shipment->tracking_number) as $event) {
            // The carrier sends the whole history: the steps we already have are skipped.
            if ($shipment->status->canChangeTo($event->status)) {
                $shipment = $this->changeStatus->handle($shipment, $event->status, $event->occurredAt);
            }
        }

        return $shipment;
    }

    /**
     * Find out whether a shipment without answer got to be registered.
     */
    private function confirm(Shipment $shipment, CarrierAdapter $adapter): Shipment
    {
        $created = $adapter->find($shipment->id);

        if ($created) {
            return $this->changeStatus->handle($shipment, ShipmentStatus::Created, created: $created);
        }

        if ($shipment->created_at->isAfter(now()->subMinutes(self::MINUTES_TO_GIVE_UP))) {
            throw new CarrierRejected(__('carriers.errors.not_registered_yet'));
        }

        return $this->changeStatus->handle($shipment, ShipmentStatus::Failed);
    }
}
