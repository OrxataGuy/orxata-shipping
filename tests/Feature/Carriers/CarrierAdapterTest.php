<?php

use App\Carriers\CarrierRegistry;
use App\Carriers\Data\Address;
use App\Carriers\Data\PickupWindow;
use App\Carriers\Data\ShipmentDetails;
use App\Carriers\Exceptions\CarrierRejected;
use App\Carriers\Exceptions\CarrierUnavailable;
use App\Carriers\Exceptions\InvalidCredentials;
use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/*
 * The same tests for every carrier. A new one only has to be added to the dataset.
 */

function details(string $postalCode = '28001', string $country = 'ES', int $parcels = 1, int $grams = 2500): ShipmentDetails
{
    $address = fn (string $postalCode, string $country) => new Address('Prueba', 'Calle de Prueba, 1', $postalCode, 'Madrid', $country, '600000000');

    return new ShipmentDetails($address('46001', 'ES'), $address($postalCode, $country), $parcels, $grams);
}

/** A working day far enough for any carrier, in the morning. */
function goodWindow(): PickupWindow
{
    return new PickupWindow(CarbonImmutable::parse('next wednesday', PickupWindow::TIMEZONE)->addWeek(), '09:00', '14:00');
}

dataset('carriers', array_keys(CarrierRegistry::ADAPTERS));

test('the catalogue, the adapters and the texts match', function () {
    expect(Carrier::pluck('code')->sort()->values()->all())
        ->toBe(collect(CarrierRegistry::ADAPTERS)->keys()->sort()->values()->all());

    foreach (CarrierRegistry::ADAPTERS as $code => $adapter) {
        expect(Lang::hasForLocale("carriers.{$code}.description", 'es'))->toBeTrue()
            ->and($adapter::credentialFields())->not->toBeEmpty();

        foreach ($adapter::credentialFields() as $field) {
            expect(Lang::hasForLocale("carriers.{$code}.fields.{$field->name}", 'es'))->toBeTrue();
        }
    }
});

describe('every adapter', function () {
    test('accepts good credentials and tells wrong ones from no answer', function (string $code) {
        adapter($code)->verifyCredentials();

        expect(fn () => adapter($code, 'wrong')->verifyCredentials())->toThrow(InvalidCredentials::class)
            ->and(fn () => adapter($code, 'down')->verifyCredentials())->toThrow(CarrierUnavailable::class);
    });

    test('checks the credentials in every call, not only when activating', function (string $code) {
        $adapter = adapter($code, 'wrong');

        expect(fn () => $adapter->quote(details()))->toThrow(InvalidCredentials::class)
            ->and(fn () => $adapter->create('ref', details()))->toThrow(InvalidCredentials::class)
            ->and(fn () => $adapter->find('ref'))->toThrow(InvalidCredentials::class)
            ->and(fn () => $adapter->track('any'))->toThrow(InvalidCredentials::class)
            ->and(fn () => $adapter->cancel('any'))->toThrow(InvalidCredentials::class)
            ->and(fn () => $adapter->requestPickup('any', details(), goodWindow()))->toThrow(InvalidCredentials::class);
    });

    test('charges what it quoted, and always the same', function (string $code) {
        $price = adapter($code)->quote(details());

        expect($price)->toBeInt()->toBeGreaterThan(0)
            ->and(adapter($code)->quote(details()))->toBe($price)
            ->and(adapter($code)->create('ref', details())->priceCents)->toBe($price);
    });

    test('registers a shipment and finds it by our reference', function (string $code) {
        $reference = (string) Str::uuid7();
        $created = adapter($code)->create($reference, details());
        $found = adapter($code)->find($reference);

        expect($created->trackingNumber)->not->toBeEmpty()
            ->and($found->trackingNumber)->toBe($created->trackingNumber)
            // The same price or none, but never another one.
            ->and($found->priceCents)->toBeIn([$created->priceCents, null])
            ->and(adapter($code)->find('another'))->toBeNull();
    });

    test('gives a label to print', function (string $code) {
        $created = adapter($code)->create('ref', details());

        expect($created->label ?? adapter($code)->label($created->trackingNumber, details()))->toStartWith('%PDF-')
            // Without a shipment there is no label.
            ->and(fn () => adapter($code)->label('unknown', details()))->toThrow(CarrierRejected::class);
    });

    test('says that it is unavailable when it does not answer', function (string $code) {
        expect(fn () => adapter($code)->create('down', details('99901')))->toThrow(CarrierUnavailable::class)
            ->and(adapter($code)->find('down'))->toBeNull()
            // Here the shipment was registered, but the answer got lost.
            ->and(fn () => adapter($code)->create('lost', details('99902')))->toThrow(CarrierUnavailable::class)
            ->and(adapter($code)->find('lost'))->not->toBeNull();
    });

    test('reports the whole journey with the common statuses', function (string $code) {
        $tracking = adapter($code)->create('ref', details())->trackingNumber;

        foreach (range(1, 3) as $hours) {
            $this->travel(1)->hours();
            advance($code, $tracking);
        }

        $events = adapter($code)->track($tracking);

        expect(array_column($events, 'status'))->toBe([
            ShipmentStatus::Created, ShipmentStatus::PickedUp, ShipmentStatus::InTransit, ShipmentStatus::Delivered,
        ])->and($events[3]->occurredAt->diffInHours($events[0]->occurredAt, absolute: true))->toEqualWithDelta(3, 0.01)
            // In our time zone, whichever the carrier uses.
            ->and($events[3]->occurredAt->toDateTimeString())->toBe(now()->toDateTimeString());
    });

    test('can fail to deliver', function (string $code) {
        $tracking = adapter($code)->create('ref', details('99903'))->trackingNumber;

        foreach (range(1, 3) as $_) {
            advance($code, $tracking);
        }

        expect(array_last(adapter($code)->track($tracking))->status)->toBe(ShipmentStatus::Failed);
    });

    test('cancels only when it says that it can', function (string $code) {
        foreach ([ShipmentStatus::Created, ShipmentStatus::PickedUp, ShipmentStatus::InTransit, ShipmentStatus::Delivered] as $steps => $status) {
            $tracking = adapter($code)->create("ref-{$steps}", details())->trackingNumber;

            for ($step = 0; $step < $steps; $step++) {
                advance($code, $tracking);
            }

            if (adapter($code)::canCancel($status)) {
                adapter($code)->cancel($tracking);
                expect(array_last(adapter($code)->track($tracking))->status)->toBe(ShipmentStatus::Cancelled);
            } else {
                expect(fn () => adapter($code)->cancel($tracking))->toThrow(CarrierRejected::class);
            }
        }
    });

    test('arranges a pickup', function (string $code) {
        $tracking = adapter($code)->create('ref', details())->trackingNumber;

        expect(adapter($code)->requestPickup($tracking, details(), goodWindow()))->not->toBeEmpty();
    });

    test('rejects what it does not know or cannot carry, and explains it', function (string $code) {
        foreach ([
            fn () => adapter($code)->track('unknown'),
            fn () => adapter($code)->cancel('unknown'),
            fn () => adapter($code)->create('ref', details(grams: 1_000_000)),
            fn () => adapter($code)->create('ref', details(parcels: 99)),
        ] as $call) {
            try {
                $call();
                $this->fail('It should have been rejected.');
            } catch (CarrierRejected $exception) {
                // A real sentence, not the key of a missing translation.
                expect($exception->getMessage())->toContain(' ')->not->toContain('carriers.');
            }
        }

        expect(adapter($code)->find('ref'))->toBeNull();
    });
})->with('carriers');
