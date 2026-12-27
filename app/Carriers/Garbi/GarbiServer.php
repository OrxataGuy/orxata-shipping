<?php

namespace App\Carriers\Garbi;

use App\Carriers\Data\ShipmentDetails;
use App\Carriers\Simulation\SimulatedLabel;
use App\Carriers\Simulation\SimulatedShipment;
use App\Carriers\Simulation\TestPostalCode;
use Carbon\CarbonImmutable;

/**
 * The other side of the wire: what would be Garbí's servers if it existed.
 *
 * It speaks "modern": structured data, kilos with decimals, prices in euros as
 * text and errors with a name. Fast and only for small parcels in the peninsula.
 */
class GarbiServer
{
    private const float MAX_KILOS = 20;

    /** Balearic Islands, Canary Islands, Ceuta and Melilla. */
    private const array ZONES_NOT_SERVED = ['07', '35', '38', '51', '52'];

    /** Up to this many kilos => euros. */
    private const array PRICES = [1 => '4.95', 5 => '6.95', 10 => '9.95', 20 => '14.95'];

    private const array NEXT_STATE = [
        'REGISTERED' => 'COLLECTED',
        'COLLECTED' => 'ON_ROUTE',
        'ON_ROUTE' => 'HANDED_OVER',
    ];

    public function __construct(#[\SensitiveParameter] private readonly string $apiKey) {}

    public function ping(): void
    {
        if ($this->apiKey === 'GARBI-DOWN') {
            throw new GarbiError('SERVICE_DOWN');
        }

        if (! str_starts_with($this->apiKey, 'GARBI-')) {
            throw new GarbiError('BAD_KEY');
        }
    }

    /**
     * @param  array{pieces: int, kilos: float, country: string, zip: string}  $parcel
     */
    public function price(array $parcel): string
    {
        $this->ping();

        if ($parcel['zip'] === TestPostalCode::ServiceDown->value) {
            throw new GarbiError('SERVICE_DOWN');
        }

        if ($parcel['country'] !== 'ES' || in_array(substr($parcel['zip'], 0, 2), self::ZONES_NOT_SERVED, true)) {
            throw new GarbiError('ZONE_NOT_SERVED');
        }

        if ($parcel['pieces'] > 1) {
            throw new GarbiError('ONE_PIECE_ONLY');
        }

        if ($parcel['kilos'] > self::MAX_KILOS) {
            throw new GarbiError('OVERWEIGHT');
        }

        return array_find(self::PRICES, fn (string $euros, int $kilos) => $parcel['kilos'] <= $kilos);
    }

    /**
     * @param  array{clientRef: string, pieces: int, kilos: float, country: string, zip: string}  $body
     * @return array{trackingCode: string, euros: string}
     */
    public function register(array $body): array
    {
        $euros = $this->price($body);

        $shipment = SimulatedShipment::create([
            'carrier_code' => 'garbi',
            'reference' => $body['clientRef'],
            'tracking_number' => 'GRB'.SimulatedShipment::digits($body['clientRef'], 10),
            'price_cents' => (int) round((float) $euros * 100),
            'postal_code' => $body['zip'],
            'history' => [SimulatedShipment::step('REGISTERED')],
        ]);

        if ($body['zip'] === TestPostalCode::AnswerLost->value) {
            throw new GarbiError('TIMEOUT');
        }

        return $this->summary($shipment);
    }

    /**
     * @return array{trackingCode: string, euros: string}|null
     */
    public function lookup(string $clientRef): ?array
    {
        $this->ping();

        $shipment = SimulatedShipment::where('carrier_code', 'garbi')->where('reference', $clientRef)->first();

        return $shipment ? $this->summary($shipment) : null;
    }

    /**
     * A real server would already have the addresses. This one only keeps the postal code.
     */
    public function label(string $trackingCode, ShipmentDetails $details): string
    {
        return SimulatedLabel::pdf('Garbí Express', $this->get($trackingCode)->tracking_number, $details);
    }

    /**
     * @return list<array{state: string, at: string}>
     */
    public function movements(string $trackingCode): array
    {
        return $this->get($trackingCode)->history;
    }

    public function void(string $trackingCode): void
    {
        $shipment = $this->get($trackingCode);

        if ($shipment->state() !== 'REGISTERED') {
            throw new GarbiError('ALREADY_COLLECTED');
        }

        $shipment->moveTo('VOIDED');
    }

    /**
     * @param  'MORNING'|'AFTERNOON'  $slot
     */
    public function collect(string $trackingCode, CarbonImmutable $day, string $slot): string
    {
        $this->get($trackingCode);

        if ($day->isBefore(now('Europe/Madrid')->startOfDay()->addDay())) {
            throw new GarbiError('TOO_SOON');
        }

        if ($day->isWeekend()) {
            throw new GarbiError('CLOSED_ON_WEEKENDS');
        }

        return "{$trackingCode}-{$day->format('md')}-{$slot[0]}";
    }

    public function advance(string $trackingCode): void
    {
        $shipment = $this->get($trackingCode);
        $next = self::NEXT_STATE[$shipment->state()] ?? throw new GarbiError('NOTHING_LEFT');

        $shipment->moveTo($next === 'HANDED_OVER' && $shipment->postal_code === TestPostalCode::DeliveryFails->value
            ? 'RETURNED'
            : $next);
    }

    private function get(string $trackingCode): SimulatedShipment
    {
        $this->ping();

        return SimulatedShipment::where('carrier_code', 'garbi')->where('tracking_number', $trackingCode)->first()
            ?? throw new GarbiError('NOT_FOUND');
    }

    /**
     * @return array{trackingCode: string, euros: string}
     */
    private function summary(SimulatedShipment $shipment): array
    {
        return [
            'trackingCode' => $shipment->tracking_number,
            'euros' => number_format($shipment->price_cents / 100, 2, '.', ''),
        ];
    }
}
