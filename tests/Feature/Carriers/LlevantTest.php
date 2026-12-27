<?php

use App\Carriers\CarrierRegistry;
use App\Carriers\Data\PickupWindow;
use App\Carriers\Exceptions\CarrierRejected;
use Carbon\CarbonImmutable;

test('the price goes by parcels, kilos started and country', function (array $details, int $cents) {
    expect(adapter('llevant')->quote(details(...$details)))->toBe($cents);
})->with([
    'one parcel of 1 kg' => [['grams' => 1000], 410],
    'one gram more is another kilo' => [['grams' => 1001], 470],
    'three parcels' => [['parcels' => 3, 'grams' => 10_000], 1650],
    'to France' => [['grams' => 1000, 'postalCode' => '75001', 'country' => 'FR'], 1210],
]);

test('it has its own limits', function (array $details, string $message) {
    expect(fn () => adapter('llevant')->quote(details(...$details)))->toThrow(CarrierRejected::class, $message);
})->with([
    'eleven parcels' => [['parcels' => 11], '10 bultos'],
    'more than 300 kg' => [['grams' => 300_001], '300 kg'],
    'a country out of its network' => [['country' => 'IT'], 'país'],
]);

test('it collects in the morning with two days of notice', function (string $date, string $from, string $until, ?string $error) {
    $this->travelTo('2027-01-04 10:00');
    $tracking = adapter('llevant')->create('ref', details())->trackingNumber;
    $window = new PickupWindow(CarbonImmutable::parse($date, PickupWindow::TIMEZONE), $from, $until);

    $error
        ? expect(fn () => adapter('llevant')->requestPickup($tracking, details(), $window))->toThrow(CarrierRejected::class, $error)
        : expect(adapter('llevant')->requestPickup($tracking, details(), $window))->toStartWith('R');
})->with([
    'in two days' => ['2027-01-06', '08:00', '14:00', null],
    'tomorrow' => ['2027-01-05', '08:00', '14:00', 'dos días'],
    'in the afternoon' => ['2027-01-06', '15:00', '19:00', 'por la mañana'],
    'on Sunday' => ['2027-01-10', '08:00', '14:00', 'domingo'],
]);

test('a bar in the credentials cannot slip in another field', function () {
    $adapter = app(CarrierRegistry::class)->adapter('llevant', [
        'username' => 'test|secret|123456|', 'password' => 'secret', 'customer_code' => '123456',
    ]);

    $adapter->verifyCredentials();
    expect($adapter->quote(details(grams: 1000)))->toBe(410);
});
