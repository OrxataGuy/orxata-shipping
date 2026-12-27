<?php

namespace App\Actions\Shipments;

use App\Carriers\CarrierRegistry;
use App\Carriers\Data\ShipmentDetails;
use App\Carriers\Exceptions\CarrierException;
use App\Carriers\Exceptions\CarrierUnavailable;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class CreateShipment
{
    public function __construct(
        private readonly CarrierRegistry $carriers,
        private readonly ChangeShipmentStatus $changeStatus,
    ) {}

    /**
     * Register a shipment with the carrier.
     *
     * It is saved before asking the carrier, as "unconfirmed". If the answer never
     * arrives, the user still sees the shipment and can find out what happened to it.
     * It is never sent twice: that could cost them money.
     *
     * @throws CarrierException If the carrier says no. Nothing is saved then.
     */
    public function handle(User $user, string $carrierCode, ShipmentDetails $details, ?string $reference = null): Shipment
    {
        $adapter = $this->carriers->forUser($user, $carrierCode);

        $shipment = $user->shipments()->create([
            'carrier_code' => $carrierCode,
            'reference' => $reference,
            'sender' => $details->sender->toArray(),
            'recipient' => $details->recipient->toArray(),
            'parcels' => $details->parcels,
            'weight_grams' => $details->weightGrams,
        ]);

        try {
            $created = $adapter->create($shipment->id, $details);
        } catch (CarrierUnavailable $exception) {
            report($exception);

            return $shipment;
        } catch (CarrierException $exception) {
            $shipment->delete();

            throw $exception;
        }

        if ($created->label !== null) {
            // The shipment already exists: losing its label must not look like losing the shipment.
            rescue(fn () => Storage::put($shipment->labelPath(), $created->label));
        }

        return $this->changeStatus->handle($shipment, ShipmentStatus::Created, created: $created);
    }
}
