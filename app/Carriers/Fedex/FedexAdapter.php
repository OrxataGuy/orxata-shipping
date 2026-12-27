<?php

namespace App\Carriers\Fedex;

use App\Carriers\CarrierAdapter;
use App\Carriers\Data\Address;
use App\Carriers\Data\CreatedShipment;
use App\Carriers\Data\CredentialField;
use App\Carriers\Data\PickupWindow;
use App\Carriers\Data\ShipmentDetails;
use App\Carriers\Data\TrackingEvent;
use App\Carriers\Exceptions\CarrierRejected;
use App\Carriers\Exceptions\CarrierUnavailable;
use App\Carriers\Exceptions\InvalidCredentials;
use App\Enums\ShipmentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * FedEx, only in its test environment, for one parcel inside Spain.
 *
 * That environment answers with examples: the price, the label and the tracking
 * have the real format, but they are not the ones of the shipment that was sent.
 */
class FedexAdapter implements CarrierAdapter
{
    private const string SERVICE = 'FEDEX_PRIORITY';

    private const string PICKUP_TYPE = 'CONTACT_FEDEX_TO_SCHEDULE';

    /** The label and the forms of FedEx have three lines of 35 letters for the street. */
    private const int LINE_LENGTH = 35;

    private const int MAX_LINES = 3;

    /** How far back to look for a shipment by our reference. */
    private const int DAYS_TO_SEARCH = 30;

    /** The scans that change the status. The others, such as customs or delays, say nothing new. */
    private const array STATUSES = [
        'OC' => ShipmentStatus::Created,
        'PU' => ShipmentStatus::PickedUp,
        'DO' => ShipmentStatus::PickedUp,
        'IT' => ShipmentStatus::InTransit,
        'AR' => ShipmentStatus::InTransit,
        'DP' => ShipmentStatus::InTransit,
        'OD' => ShipmentStatus::InTransit,
        'DL' => ShipmentStatus::Delivered,
        'CA' => ShipmentStatus::Cancelled,
        'RS' => ShipmentStatus::Failed,
    ];

    private readonly string $account;

    private readonly FedexClient $shipping;

    private readonly FedexClient $tracking;

    public function __construct(#[\SensitiveParameter] array $credentials)
    {
        $this->account = $credentials['account_number'];
        $this->shipping = new FedexClient($credentials['api_key'], $credentials['secret_key']);
        $this->tracking = new FedexClient($credentials['tracking_api_key'], $credentials['tracking_secret_key']);
    }

    /**
     * FedEx does not let the tracking share a project with the rest, so there are two pairs of keys.
     */
    public static function credentialFields(): array
    {
        return [
            new CredentialField('api_key'),
            new CredentialField('secret_key'),
            new CredentialField('account_number', secret: false),
            new CredentialField('tracking_api_key'),
            new CredentialField('tracking_secret_key'),
        ];
    }

    public static function canCancel(ShipmentStatus $status): bool
    {
        return $status === ShipmentStatus::Created;
    }

    /**
     * FedEx cannot check the account number without a shipment, so only its format is looked at.
     */
    public function verifyCredentials(): void
    {
        if (! preg_match('/^\d{9}$/', $this->account)) {
            throw new InvalidCredentials;
        }

        $this->shipping->signIn();
        $this->tracking->signIn();
    }

    public function quote(ShipmentDetails $details): ?int
    {
        $this->checkLimits($details);

        $output = $this->shipping->send('POST', '/rate/v1/rates/quotes', [
            'accountNumber' => ['value' => $this->account],
            'requestedShipment' => [
                'shipper' => ['address' => $this->address($details->sender)],
                'recipient' => ['address' => $this->address($details->recipient)],
                'serviceType' => self::SERVICE,
                'pickupType' => self::PICKUP_TYPE,
                'rateRequestType' => ['ACCOUNT'],
                'requestedPackageLineItems' => [['weight' => $this->weight($details)]],
            ],
        ]);

        return $this->cents(data_get($output, 'rateReplyDetails.0.ratedShipmentDetails.0'));
    }

    public function create(string $reference, ShipmentDetails $details): CreatedShipment
    {
        $this->checkLimits($details);

        $output = $this->shipping->send('POST', '/ship/v1/shipments', [
            'accountNumber' => ['value' => $this->account],
            'labelResponseOptions' => 'LABEL',
            'requestedShipment' => [
                'shipper' => $this->party($details->sender),
                'recipients' => [$this->party($details->recipient)],
                'serviceType' => self::SERVICE,
                'packagingType' => 'YOUR_PACKAGING',
                'pickupType' => self::PICKUP_TYPE,
                'totalWeight' => $this->weight($details)['value'],
                'shippingChargesPayment' => ['paymentType' => 'SENDER'],
                'labelSpecification' => ['imageType' => 'PDF', 'labelStockType' => 'PAPER_4X6'],
                'requestedPackageLineItems' => [[
                    'weight' => $this->weight($details),
                    'customerReferences' => [['customerReferenceType' => 'CUSTOMER_REFERENCE', 'value' => $reference]],
                ]],
            ],
        ]);

        $shipment = data_get($output, 'transactionShipments.0');

        return new CreatedShipment(
            $this->text(data_get($shipment, 'masterTrackingNumber')),
            $this->cents(data_get($shipment, 'completedShipmentDetail.shipmentRating.shipmentRateDetails.0')),
            $this->pdf(data_get($shipment, 'pieceResponses.0.packageDocuments.0.encodedLabel')),
        );
    }

    /**
     * The search gives neither the price nor the label.
     */
    public function find(string $reference): ?CreatedShipment
    {
        $output = $this->tracking->send('POST', '/track/v1/referencenumbers', [
            'includeDetailedScans' => false,
            'referencesInformation' => [
                'type' => 'CUSTOMER_REFERENCE',
                'value' => $reference,
                'accountNumber' => $this->account,
                'shipDateBegin' => now()->subDays(self::DAYS_TO_SEARCH)->toDateString(),
                'shipDateEnd' => now()->addDay()->toDateString(),
            ],
        ]);

        $found = data_get($output, 'completeTrackResults.0.trackResults.0');

        return data_get($found, 'error') === null && data_get($found, 'trackingNumberInfo.trackingNumber') !== null
            ? new CreatedShipment($this->text(data_get($found, 'trackingNumberInfo.trackingNumber')), null)
            : null;
    }

    /**
     * FedEx only gives it when the shipment is created. If we are asked for it, it has been lost.
     */
    public function label(string $trackingNumber, ShipmentDetails $details): never
    {
        throw new CarrierRejected(__('carriers.fedex-test.errors.label_lost'));
    }

    public function track(string $trackingNumber): array
    {
        $output = $this->tracking->send('POST', '/track/v1/trackingnumbers', [
            'includeDetailedScans' => true,
            'trackingInfo' => [['trackingNumberInfo' => ['trackingNumber' => $trackingNumber]]],
        ]);

        $result = data_get($output, 'completeTrackResults.0.trackResults.0');

        // An unknown shipment is not an HTTP error: it comes inside a normal answer.
        if (! is_array($result) || isset($result['error'])) {
            throw new CarrierRejected(__('carriers.fedex-test.errors.not_found'));
        }

        $scans = $result['scanEvents'] ?? null;

        $events = collect(is_array($scans) ? $scans : [])
            ->filter(fn (mixed $scan) => is_array($scan) && isset($scan['date'], $scan['eventType']) && isset(self::STATUSES[$scan['eventType']]))
            // The dates come in the local time of each place.
            ->map(fn (array $scan) => new TrackingEvent(self::STATUSES[$scan['eventType']], CarbonImmutable::parse($scan['date'])->utc()))
            // The newest comes first. Reversed too, for the ones with the same time.
            ->reverse()
            ->sortBy(fn (TrackingEvent $event) => $event->occurredAt);

        return array_values($events->all());
    }

    public function cancel(string $trackingNumber): void
    {
        $output = $this->shipping->send('PUT', '/ship/v1/shipments/cancel', [
            'accountNumber' => ['value' => $this->account],
            'trackingNumber' => $trackingNumber,
            'senderCountryCode' => 'ES',
            'deletionControl' => 'DELETE_ALL_PACKAGES',
        ]);

        if (($output['cancelledShipment'] ?? false) !== true) {
            throw new CarrierRejected(__('carriers.fedex-test.errors.not_cancelled'));
        }
    }

    public function requestPickup(string $trackingNumber, ShipmentDetails $details, PickupWindow $window): string
    {
        $output = $this->shipping->send('POST', '/pickup/v1/pickups', [
            'associatedAccountNumber' => ['value' => $this->account],
            'originDetail' => [
                'pickupLocation' => $this->party($details->sender),
                // Local time, without the time zone: FedEx ignores it.
                'readyDateTimestamp' => "{$window->date->toDateString()}T{$window->from}:00",
                'customerCloseTime' => "{$window->until}:00",
            ],
            'carrierCode' => 'FDXE',
            'countryRelationship' => 'DOMESTIC',
            'packageCount' => $details->parcels,
            'totalWeight' => $this->weight($details),
            'trackingNumber' => $trackingNumber,
        ]);

        return $this->text($output['pickupConfirmationCode'] ?? null);
    }

    /**
     * What this adapter cannot send yet. The limits of FedEx itself are checked by FedEx.
     */
    private function checkLimits(ShipmentDetails $details): void
    {
        $error = match (true) {
            $details->parcels > 1 => 'one_parcel',
            $details->sender->country !== 'ES' || $details->recipient->country !== 'ES' => 'only_spain',
            ! $this->fits($details->sender) || ! $this->fits($details->recipient) => 'address_too_long',
            default => null,
        };

        if ($error) {
            throw new CarrierRejected(__("carriers.fedex-test.errors.{$error}"));
        }
    }

    private function fits(Address $address): bool
    {
        $lines = $this->streetLines($address);

        return count($lines) <= self::MAX_LINES
            && max(array_map(mb_strlen(...), [$address->city, ...$lines])) <= self::LINE_LENGTH;
    }

    /**
     * @return list<string>
     */
    private function streetLines(Address $address): array
    {
        return explode("\n", Str::wordWrap($address->street, self::LINE_LENGTH));
    }

    /**
     * @return array{contact: array<string, string>, address: array<string, mixed>}
     */
    private function party(Address $address): array
    {
        return [
            'contact' => array_filter([
                'personName' => mb_substr($address->name, 0, 70),
                'phoneNumber' => (string) preg_replace('/\D/', '', $address->phone),
                'emailAddress' => $address->email,
            ]),
            'address' => $this->address($address),
        ];
    }

    /**
     * @return array{streetLines: list<string>, city: string, postalCode: string, countryCode: string}
     */
    private function address(Address $address): array
    {
        return [
            'streetLines' => $this->streetLines($address),
            'city' => $address->city,
            'postalCode' => $address->postalCode,
            'countryCode' => $address->country,
        ];
    }

    /**
     * Kilos with two decimals, rounded up: never less than what the parcel weighs.
     *
     * @return array{units: 'KG', value: float}
     */
    private function weight(ShipmentDetails $details): array
    {
        return ['units' => 'KG', 'value' => ceil($details->weightGrams / 10) / 100];
    }

    /**
     * The price, only if it is in euros. The test environment can answer in another currency.
     */
    private function cents(mixed $rate): ?int
    {
        $currency = data_get($rate, 'currency') ?? data_get($rate, 'shipmentRateDetail.currency');
        $total = data_get($rate, 'totalNetCharge');

        return $currency === 'EUR' && is_numeric($total) ? (int) round((float) $total * 100) : null;
    }

    private function pdf(mixed $encoded): ?string
    {
        $pdf = is_string($encoded) ? base64_decode($encoded, strict: true) : false;

        return $pdf !== false && str_starts_with($pdf, '%PDF-') ? $pdf : null;
    }

    /**
     * A value without which the answer cannot be understood.
     */
    private function text(mixed $value): string
    {
        return is_string($value) && $value !== '' ? $value : throw new CarrierUnavailable;
    }
}
