<?php

namespace App\Carriers\Garbi;

use App\Carriers\CarrierAdapter;
use App\Carriers\Data\CreatedShipment;
use App\Carriers\Data\CredentialField;
use App\Carriers\Data\PickupWindow;
use App\Carriers\Data\ShipmentDetails;
use App\Carriers\Data\TrackingEvent;
use App\Carriers\Exceptions\CarrierRejected;
use App\Carriers\Exceptions\CarrierUnavailable;
use App\Carriers\Exceptions\InvalidCredentials;
use App\Carriers\SimulatesProgress;
use App\Enums\ShipmentStatus;
use Carbon\CarbonImmutable;
use Closure;

class GarbiAdapter implements CarrierAdapter, SimulatesProgress
{
    private const array STATUSES = [
        'REGISTERED' => ShipmentStatus::Created,
        'COLLECTED' => ShipmentStatus::PickedUp,
        'ON_ROUTE' => ShipmentStatus::InTransit,
        'HANDED_OVER' => ShipmentStatus::Delivered,
        'VOIDED' => ShipmentStatus::Cancelled,
        'RETURNED' => ShipmentStatus::Failed,
    ];

    private readonly GarbiServer $server;

    public function __construct(#[\SensitiveParameter] array $credentials)
    {
        $this->server = new GarbiServer($credentials['api_key']);
    }

    public static function credentialFields(): array
    {
        return [new CredentialField('api_key')];
    }

    public static function canCancel(ShipmentStatus $status): bool
    {
        return $status === ShipmentStatus::Created;
    }

    public function verifyCredentials(): void
    {
        $this->ask(fn () => $this->server->ping());
    }

    public function quote(ShipmentDetails $details): int
    {
        return $this->cents($this->ask(fn () => $this->server->price($this->parcel($details))));
    }

    public function create(string $reference, ShipmentDetails $details): CreatedShipment
    {
        return $this->shipment($this->ask(
            fn () => $this->server->register(['clientRef' => $reference, ...$this->parcel($details)]),
        ));
    }

    public function find(string $reference): ?CreatedShipment
    {
        $found = $this->ask(fn () => $this->server->lookup($reference));

        return $found ? $this->shipment($found) : null;
    }

    public function label(string $trackingNumber, ShipmentDetails $details): string
    {
        return $this->ask(fn () => $this->server->label($trackingNumber, $details));
    }

    public function track(string $trackingNumber): array
    {
        return array_map(
            fn (array $movement) => new TrackingEvent(
                self::STATUSES[$movement['state']],
                CarbonImmutable::parse($movement['at']),
            ),
            $this->ask(fn () => $this->server->movements($trackingNumber)),
        );
    }

    public function cancel(string $trackingNumber): void
    {
        $this->ask(fn () => $this->server->void($trackingNumber));
    }

    /**
     * Garbí does not take hours, only "morning" (9 to 14) or "afternoon" (15 to 19).
     */
    public function requestPickup(string $trackingNumber, ShipmentDetails $details, PickupWindow $window): string
    {
        $slot = match (true) {
            $window->from <= '09:00' && $window->until >= '14:00' => 'MORNING',
            $window->from <= '15:00' && $window->until >= '19:00' => 'AFTERNOON',
            default => throw new CarrierRejected(__('carriers.garbi.errors.SLOT')),
        };

        return $this->ask(fn () => $this->server->collect($trackingNumber, $window->date, $slot));
    }

    public function advance(string $trackingNumber): void
    {
        $this->ask(fn () => $this->server->advance($trackingNumber));
    }

    /**
     * Call the server and translate its errors into the common ones.
     *
     * @template T
     *
     * @param  Closure(): T  $call
     * @return T
     */
    private function ask(Closure $call): mixed
    {
        try {
            return $call();
        } catch (GarbiError $error) {
            throw match ($error->errorCode) {
                'BAD_KEY' => new InvalidCredentials,
                'SERVICE_DOWN', 'TIMEOUT' => new CarrierUnavailable,
                default => new CarrierRejected(__("carriers.garbi.errors.{$error->errorCode}")),
            };
        }
    }

    /**
     * @return array{pieces: int, kilos: float, country: string, zip: string}
     */
    private function parcel(ShipmentDetails $details): array
    {
        return [
            'pieces' => $details->parcels,
            'kilos' => $details->weightGrams / 1000,
            'country' => $details->recipient->country,
            'zip' => $details->recipient->postalCode,
        ];
    }

    /**
     * @param  array{trackingCode: string, euros: string}  $answer
     */
    private function shipment(array $answer): CreatedShipment
    {
        return new CreatedShipment($answer['trackingCode'], $this->cents($answer['euros']));
    }

    private function cents(string $euros): int
    {
        return (int) round((float) $euros * 100);
    }
}
