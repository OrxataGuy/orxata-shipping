<?php

use App\Carriers\Data\PickupWindow;
use App\Carriers\Exceptions\CarrierRejected;
use Carbon\CarbonImmutable;

test('the price goes by weight bands', function (int $grams, int $cents) {
    expect(adapter('garbi')->quote(details(grams: $grams)))->toBe($cents);
})->with([[1, 495], [1000, 495], [1001, 695], [5000, 695], [10_000, 995], [20_000, 1495]]);

test('it has its own limits', function (array $details, string $message) {
    expect(fn () => adapter('garbi')->quote(details(...$details)))->toThrow(CarrierRejected::class, $message);
})->with([
    'more than 20 kg' => [['grams' => 20_001], '20 kg'],
    'two parcels' => [['parcels' => 2], 'un bulto'],
    'the Balearic Islands' => [['postalCode' => '07001'], 'península'],
    'the Canary Islands' => [['postalCode' => '35001'], 'península'],
    'another country' => [['postalCode' => '75001', 'country' => 'FR'], 'península'],
]);

test('it collects in the morning or in the afternoon, from Monday to Friday', function (string $date, string $from, string $until, ?string $error) {
    $this->travelTo('2027-01-04 10:00');
    $tracking = adapter('garbi')->create('ref', details())->trackingNumber;
    $window = new PickupWindow(CarbonImmutable::parse($date, PickupWindow::TIMEZONE), $from, $until);

    $error
        ? expect(fn () => adapter('garbi')->requestPickup($tracking, details(), $window))->toThrow(CarrierRejected::class, $error)
        : expect(adapter('garbi')->requestPickup($tracking, details(), $window))->toStartWith($tracking);
})->with([
    'tomorrow morning' => ['2027-01-05', '09:00', '14:00', null],
    'tomorrow afternoon' => ['2027-01-05', '14:30', '20:00', null],
    'only one hour' => ['2027-01-05', '10:00', '11:00', 'tramos'],
    'today' => ['2027-01-04', '09:00', '14:00', 'día siguiente'],
    'on Saturday' => ['2027-01-09', '09:00', '14:00', 'fin de semana'],
]);
