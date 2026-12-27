<?php

namespace App\Actions\Shipments;

use App\Carriers\CarrierRegistry;
use App\Carriers\Exceptions\CarrierException;
use App\Carriers\Exceptions\CarrierRejected;
use App\Models\Shipment;
use Illuminate\Support\Facades\Storage;

class GetLabel
{
    public function __construct(private readonly CarrierRegistry $carriers) {}

    /**
     * The label of the shipment, as a PDF.
     *
     * It is kept the first time: some carriers only give it once, and this way it
     * can still be printed if the user deactivates the carrier.
     *
     * @throws CarrierException
     */
    public function handle(Shipment $shipment): string
    {
        if (! $shipment->hasLabel()) {
            throw new CarrierRejected(__('carriers.errors.no_label'));
        }

        $path = $shipment->labelPath();

        if (Storage::exists($path)) {
            return (string) Storage::get($path);
        }

        $label = $this->carriers
            ->forUser($shipment->user, $shipment->carrier_code)
            ->label((string) $shipment->tracking_number, $shipment->details());

        // If it cannot be kept, the user still gets it. It will be asked for again next time.
        rescue(fn () => Storage::put($path, $label));

        return $label;
    }
}
