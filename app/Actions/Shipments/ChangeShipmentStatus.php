<?php

namespace App\Actions\Shipments;

use App\Carriers\Data\CreatedShipment;
use App\Enums\ShipmentStatus;
use App\Exceptions\InvalidStatusChange;
use App\Models\Shipment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ChangeShipmentStatus
{
    /**
     * The only place that changes the status of a shipment, always together with its history.
     *
     * @param  CreatedShipment|null  $created  What the carrier answered, when it has just been registered
     *
     * @throws InvalidStatusChange
     */
    public function handle(
        Shipment $shipment,
        ShipmentStatus $status,
        ?CarbonImmutable $occurredAt = null,
        ?CreatedShipment $created = null,
    ): Shipment {
        return DB::transaction(function () use ($shipment, $status, $occurredAt, $created) {
            // Two requests at once (a refresh and a cancellation, say) wait for each other here.
            $shipment = Shipment::lockForUpdate()->findOrFail($shipment->id);

            if ($shipment->status === $status) {
                return $shipment;
            }

            if (! $shipment->status->canChangeTo($status)) {
                throw new InvalidStatusChange($shipment->status, $status);
            }

            if ($created) {
                $shipment->forceFill([
                    'tracking_number' => $created->trackingNumber,
                    'price_cents' => $created->priceCents,
                ]);
            }

            $shipment->forceFill(['status' => $status])->save();
            $shipment->events()->create(['status' => $status, 'occurred_at' => $occurredAt ?? now()]);

            return $shipment;
        });
    }
}
