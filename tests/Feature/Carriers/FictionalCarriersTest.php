<?php

use App\Carriers\Exceptions\CarrierRejected;

/*
 * What only the fictional carriers do, besides the tests that every carrier passes.
 */

test('a finished shipment cannot go any further', function (string $code) {
    $tracking = adapter($code)->create('ref', details())->trackingNumber;

    foreach (range(1, 3) as $_) {
        adapter($code)->advance($tracking);
    }

    expect(fn () => adapter($code)->advance($tracking))->toThrow(CarrierRejected::class);
})->with(['garbi', 'llevant']);

test('they do not collect a shipment that they do not know', function (string $code) {
    expect(fn () => adapter($code)->requestPickup('unknown', details(), goodWindow()))
        ->toThrow(CarrierRejected::class, 'no encuentra');
})->with(['garbi', 'llevant']);

test('they find a shipment with its price', function (string $code) {
    $created = adapter($code)->create('ref', details());

    expect(adapter($code)->find('ref'))->toEqual($created);
})->with(['garbi', 'llevant']);
