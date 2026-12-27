<?php

namespace App\Actions\Carriers;

use App\Carriers\CarrierRegistry;
use App\Carriers\Exceptions\CarrierException;
use App\Models\CarrierConnection;

class ReactivateCarrier
{
    public function __construct(private readonly CarrierRegistry $carriers) {}

    /**
     * Activate a carrier again with the credentials that were saved, if they still work.
     *
     * @throws CarrierException
     */
    public function handle(CarrierConnection $connection): void
    {
        $this->carriers->adapter($connection->carrier_code, $connection->credentials)->verifyCredentials();

        $connection->update(['is_active' => true, 'verified_at' => now()]);
    }
}
