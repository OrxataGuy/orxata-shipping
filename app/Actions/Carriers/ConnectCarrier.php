<?php

namespace App\Actions\Carriers;

use App\Carriers\CarrierRegistry;
use App\Carriers\Exceptions\CarrierException;
use App\Models\Carrier;
use App\Models\CarrierConnection;
use App\Models\User;

class ConnectCarrier
{
    public function __construct(private readonly CarrierRegistry $carriers) {}

    /**
     * Activate a carrier with new credentials. They are only saved if the carrier accepts them.
     *
     * @param  array<string, string>  $credentials
     *
     * @throws CarrierException
     */
    public function handle(User $user, Carrier $carrier, #[\SensitiveParameter] array $credentials): CarrierConnection
    {
        $this->carriers->adapter($carrier->code, $credentials)->verifyCredentials();

        return $user->carrierConnections()->updateOrCreate(
            ['carrier_code' => $carrier->code],
            ['credentials' => $credentials, 'is_active' => true, 'verified_at' => now()],
        );
    }
}
