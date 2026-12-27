<?php

namespace App\Carriers;

use App\Carriers\Data\CredentialField;
use App\Carriers\Exceptions\CarrierNotActive;
use App\Carriers\Fedex\FedexAdapter;
use App\Carriers\Garbi\GarbiAdapter;
use App\Carriers\Llevant\LlevantAdapter;
use App\Enums\ShipmentStatus;
use App\Models\User;

/**
 * The only way to reach an adapter from the rest of the app.
 */
class CarrierRegistry
{
    /** @var array<string, class-string<CarrierAdapter>> */
    public const array ADAPTERS = [
        'fedex-test' => FedexAdapter::class,
        'garbi' => GarbiAdapter::class,
        'llevant' => LlevantAdapter::class,
    ];

    /**
     * @param  array<string, string>  $credentials
     */
    public function adapter(string $carrierCode, #[\SensitiveParameter] array $credentials): CarrierAdapter
    {
        return new ($this->adapterClass($carrierCode))($credentials);
    }

    /**
     * The adapter with the user's own credentials.
     *
     * @throws CarrierNotActive
     */
    public function forUser(User $user, string $carrierCode): CarrierAdapter
    {
        $connection = $user->carrierConnections()->usable()->where('carrier_code', $carrierCode)->first()
            ?? throw new CarrierNotActive;

        return $this->adapter($carrierCode, $connection->credentials);
    }

    /**
     * @return list<CredentialField>
     */
    public function credentialFields(string $carrierCode): array
    {
        return $this->adapterClass($carrierCode)::credentialFields();
    }

    public function canCancel(string $carrierCode, ShipmentStatus $status): bool
    {
        return $this->adapterClass($carrierCode)::canCancel($status);
    }

    public function simulatesProgress(string $carrierCode): bool
    {
        return is_subclass_of($this->adapterClass($carrierCode), SimulatesProgress::class);
    }

    /**
     * @return class-string<CarrierAdapter>
     */
    private function adapterClass(string $carrierCode): string
    {
        return self::ADAPTERS[$carrierCode];
    }
}
