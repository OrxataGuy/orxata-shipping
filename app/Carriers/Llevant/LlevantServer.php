<?php

namespace App\Carriers\Llevant;

use App\Carriers\Simulation\SimulatedShipment;
use App\Carriers\Simulation\TestPostalCode;
use Carbon\CarbonImmutable;

/**
 * The other side of the wire: what would be Llevant's servers if it existed.
 *
 * It speaks "legacy": one line of text with fields separated by bars, grams,
 * cents, and numbers instead of names for states and errors. When it is down it
 * answers nothing. Slower than Garbí, but it takes several parcels and goes abroad.
 */
class LlevantServer
{
    private const int MAX_PARCELS = 10;

    private const int MAX_GRAMS = 300_000;

    private const array COUNTRIES = ['ES', 'PT', 'FR'];

    private const array NEXT_STATE = ['10' => '20', '20' => '30', '30' => '40'];

    /**
     * @param  string  $line  COMMAND|user|password|customer|...arguments
     * @return string OK|...values, KO|error, or nothing at all
     */
    public function send(#[\SensitiveParameter] string $line): string
    {
        $fields = explode('|', $line);
        [$command, $user, $password, $customer] = $fields;
        $arguments = array_slice($fields, 4);

        if ($customer === '000000') {
            return '';
        }

        if ($user === '' || strlen($password) < 4 || ! preg_match('/^\d{6}$/', $customer)) {
            return 'KO|01';
        }

        return match ($command) {
            'ACC' => 'OK',
            'TAR' => $this->tariff(...$arguments),
            'ALTA' => $this->register(...$arguments),
            'BUS' => $this->search(...$arguments),
            'ETI' => $this->withShipment($arguments[0], fn () => 'OK'),
            'SEG' => $this->withShipment($arguments[0], $this->movements(...)),
            'ANU' => $this->withShipment($arguments[0], $this->void(...)),
            'REC' => $this->withShipment($arguments[0], fn () => $this->collect(...$arguments)),
            'AVA' => $this->withShipment($arguments[0], $this->advance(...)),
            default => 'KO|99',
        };
    }

    /**
     * 3.50 € for each parcel, 0.60 € for each kilo started, and 8 € more abroad.
     */
    private function tariff(string $parcels, string $grams, string $country, string $postalCode): string
    {
        if ($postalCode === TestPostalCode::ServiceDown->value) {
            return '';
        }

        return match (true) {
            ! in_array($country, self::COUNTRIES, true) => 'KO|21',
            (int) $parcels > self::MAX_PARCELS => 'KO|22',
            (int) $grams > self::MAX_GRAMS => 'KO|23',
            default => 'OK|'.(350 * (int) $parcels + 60 * (int) ceil((int) $grams / 1000) + ($country === 'ES' ? 0 : 800)),
        };
    }

    private function register(string $reference, string $parcels, string $grams, string $country, string $postalCode): string
    {
        $price = $this->tariff($parcels, $grams, $country, $postalCode);

        if (! str_starts_with($price, 'OK|')) {
            return $price;
        }

        $shipment = SimulatedShipment::create([
            'carrier_code' => 'llevant',
            'reference' => $reference,
            'tracking_number' => 'LL-'.SimulatedShipment::digits($reference, 12),
            'price_cents' => (int) substr($price, 3),
            'postal_code' => $postalCode,
            'history' => [SimulatedShipment::step('10')],
        ]);

        return $postalCode === TestPostalCode::AnswerLost->value
            ? ''
            : "OK|{$shipment->tracking_number}|{$shipment->price_cents}";
    }

    private function search(string $reference): string
    {
        $shipment = SimulatedShipment::where('carrier_code', 'llevant')->where('reference', $reference)->first();

        return $shipment ? "OK|{$shipment->tracking_number}|{$shipment->price_cents}" : 'KO|40';
    }

    private function movements(SimulatedShipment $shipment): string
    {
        return 'OK|'.implode('|', array_map(
            fn (array $step) => $step['state'].'@'.CarbonImmutable::parse($step['at'])->format('YmdHis'),
            $shipment->history,
        ));
    }

    private function void(SimulatedShipment $shipment): string
    {
        if (! in_array($shipment->state(), ['10', '20'], true)) {
            return 'KO|31';
        }

        $shipment->moveTo('90');

        return 'OK';
    }

    /**
     * Mornings only, and with two days' notice.
     */
    private function collect(string $trackingNumber, string $day, string $from, string $until): string
    {
        $date = CarbonImmutable::createFromFormat('!Ymd', $day, 'Europe/Madrid');

        return match (true) {
            $date === null || $date->isBefore(now('Europe/Madrid')->startOfDay()->addDays(2)) => 'KO|51',
            $from < '0800' || $until > '1400' => 'KO|52',
            $date->isSunday() => 'KO|53',
            default => 'OK|R'.substr($trackingNumber, 3, 6).$date->format('md'),
        };
    }

    private function advance(SimulatedShipment $shipment): string
    {
        $next = self::NEXT_STATE[$shipment->state()] ?? null;

        if ($next === null) {
            return 'KO|32';
        }

        $shipment->moveTo($next === '40' && $shipment->postal_code === TestPostalCode::DeliveryFails->value ? '99' : $next);

        return 'OK';
    }

    /**
     * @param  callable(SimulatedShipment): string  $do
     */
    private function withShipment(string $trackingNumber, callable $do): string
    {
        $shipment = SimulatedShipment::where('carrier_code', 'llevant')->where('tracking_number', $trackingNumber)->first();

        return $shipment ? $do($shipment) : 'KO|40';
    }
}
