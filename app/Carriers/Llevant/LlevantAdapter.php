<?php

namespace App\Carriers\Llevant;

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
use App\Carriers\Simulation\SimulatedLabel;
use App\Enums\ShipmentStatus;
use Carbon\CarbonImmutable;

class LlevantAdapter implements CarrierAdapter, SimulatesProgress
{
    private const string BAD_LOGIN = '01';

    private const string NOT_FOUND = '40';

    private const array STATUSES = [
        '10' => ShipmentStatus::Created,
        '20' => ShipmentStatus::PickedUp,
        '30' => ShipmentStatus::InTransit,
        '40' => ShipmentStatus::Delivered,
        '90' => ShipmentStatus::Cancelled,
        '99' => ShipmentStatus::Failed,
    ];

    private readonly LlevantServer $server;

    public function __construct(#[\SensitiveParameter] private readonly array $credentials)
    {
        $this->server = new LlevantServer;
    }

    public static function credentialFields(): array
    {
        return [
            new CredentialField('username', secret: false),
            new CredentialField('password'),
            new CredentialField('customer_code', secret: false),
        ];
    }

    public static function canCancel(ShipmentStatus $status): bool
    {
        return in_array($status, [ShipmentStatus::Created, ShipmentStatus::PickedUp], true);
    }

    public function verifyCredentials(): void
    {
        $this->send('ACC');
    }

    public function quote(ShipmentDetails $details): int
    {
        return (int) $this->send('TAR', ...$this->parcels($details))[0];
    }

    public function create(string $reference, ShipmentDetails $details): CreatedShipment
    {
        [$trackingNumber, $cents] = $this->send('ALTA', $reference, ...$this->parcels($details));

        return new CreatedShipment($trackingNumber, (int) $cents);
    }

    public function find(string $reference): ?CreatedShipment
    {
        $found = $this->send('BUS', $reference);

        return $found ? new CreatedShipment($found[0], (int) $found[1]) : null;
    }

    /**
     * A real server would send the PDF. This one only knows the postal code, so it just says that it can be printed.
     */
    public function label(string $trackingNumber, ShipmentDetails $details): string
    {
        $this->send('ETI', $trackingNumber);

        return SimulatedLabel::pdf('Llevant Cargo', $trackingNumber, $details);
    }

    public function track(string $trackingNumber): array
    {
        return array_map(function (string $movement) {
            [$state, $at] = explode('@', $movement);

            return new TrackingEvent(self::STATUSES[$state], CarbonImmutable::createFromFormat('YmdHis', $at, 'UTC') ?? throw new CarrierUnavailable);
        }, $this->send('SEG', $trackingNumber));
    }

    public function cancel(string $trackingNumber): void
    {
        $this->send('ANU', $trackingNumber);
    }

    public function requestPickup(string $trackingNumber, ShipmentDetails $details, PickupWindow $window): string
    {
        return $this->send(
            'REC',
            $trackingNumber,
            $window->date->format('Ymd'),
            str_replace(':', '', $window->from),
            str_replace(':', '', $window->until),
        )[0];
    }

    public function advance(string $trackingNumber): void
    {
        $this->send('AVA', $trackingNumber);
    }

    /**
     * Send a line and translate the answer. "Not found" when searching is an empty list, not an error.
     *
     * @return list<string>
     */
    private function send(string $command, string ...$arguments): array
    {
        $login = [$this->credentials['username'], $this->credentials['password'], $this->credentials['customer_code']];

        // The bar separates fields, so it cannot travel inside one.
        $fields = array_map(fn (string $field) => str_replace('|', '', $field), [$command, ...$login, ...array_values($arguments)]);

        $answer = explode('|', $this->server->send(implode('|', $fields)));

        return match (true) {
            $answer[0] === 'OK' => array_slice($answer, 1),
            $answer[0] !== 'KO' => throw new CarrierUnavailable,
            $answer[1] === self::BAD_LOGIN => throw new InvalidCredentials,
            $answer[1] === self::NOT_FOUND && $command === 'BUS' => [],
            default => throw new CarrierRejected(__("carriers.llevant.errors.{$answer[1]}")),
        };
    }

    /**
     * @return list<string>
     */
    private function parcels(ShipmentDetails $details): array
    {
        return [
            (string) $details->parcels,
            (string) $details->weightGrams,
            $details->recipient->country,
            $details->recipient->postalCode,
        ];
    }
}
