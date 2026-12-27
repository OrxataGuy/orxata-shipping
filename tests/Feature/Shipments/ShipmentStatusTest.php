<?php

use App\Actions\Shipments\ChangeShipmentStatus;
use App\Enums\ShipmentStatus;
use App\Exceptions\InvalidStatusChange;
use App\Models\Shipment;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

test('only these changes are valid', function () {
    $valid = [
        'unconfirmed' => ['created', 'failed'],
        'created' => ['picked_up', 'in_transit', 'delivered', 'cancelled', 'failed'],
        'picked_up' => ['in_transit', 'delivered', 'cancelled', 'failed'],
        'in_transit' => ['delivered', 'failed'],
        'delivered' => [],
        'cancelled' => [],
        'failed' => [],
    ];

    foreach (ShipmentStatus::cases() as $from) {
        foreach (ShipmentStatus::cases() as $to) {
            expect($from->canChangeTo($to))->toBe(in_array($to->value, $valid[$from->value], true), "{$from->value} to {$to->value}");
        }

        expect($from->isFinal())->toBe($valid[$from->value] === []);
    }
});

test('a change is saved together with its event', function () {
    $shipment = Shipment::factory()->create();

    $changed = app(ChangeShipmentStatus::class)->handle($shipment, ShipmentStatus::PickedUp);

    expect($changed->status)->toBe(ShipmentStatus::PickedUp)
        ->and($shipment->refresh()->status)->toBe(ShipmentStatus::PickedUp)
        ->and($shipment->events()->sole()->status)->toBe(ShipmentStatus::PickedUp);
});

test('an invalid change leaves everything as it was', function () {
    $shipment = Shipment::factory()->create(['status' => ShipmentStatus::Delivered]);

    expect(fn () => app(ChangeShipmentStatus::class)->handle($shipment, ShipmentStatus::Cancelled))->toThrow(InvalidStatusChange::class)
        ->and($shipment->refresh()->status)->toBe(ShipmentStatus::Delivered)
        ->and($shipment->events()->count())->toBe(0);
});

test('repeating a change does not repeat the event', function () {
    $shipment = Shipment::factory()->create();

    app(ChangeShipmentStatus::class)->handle($shipment, ShipmentStatus::PickedUp);
    // With the old data, as a second request at the same time would have.
    app(ChangeShipmentStatus::class)->handle($shipment, ShipmentStatus::PickedUp);

    expect($shipment->events()->count())->toBe(1);
});

test('the status cannot be changed by filling the model', function () {
    $shipment = Shipment::factory()->create();

    $shipment->update(['status' => 'delivered', 'price_cents' => 0]);

    expect($shipment->refresh()->status)->toBe(ShipmentStatus::Created)
        ->and($shipment->price_cents)->toBe(695);
});

test('the database does not let anyone edit the history', function () {
    $shipment = Shipment::factory()->create();
    app(ChangeShipmentStatus::class)->handle($shipment, ShipmentStatus::PickedUp);

    $shipment->events()->toBase()->update(['status' => 'delivered']);
})->throws(QueryException::class, 'Shipment events cannot be edited');

test('the database rejects impossible shipments', function (array $values) {
    Shipment::factory()->create($values);
})->with([
    'no parcels' => [['parcels' => 0]],
    'no weight' => [['weight_grams' => 0]],
    'created without tracking number' => [['tracking_number' => null]],
    'an unknown carrier' => [['carrier_code' => 'unknown']],
])->throws(QueryException::class);

test('two shipments of a carrier cannot share the tracking number', function () {
    Shipment::factory()->count(2)->create(['tracking_number' => 'GRB1']);
})->throws(QueryException::class);

test('a database error does not write addresses in the logs', function () {
    $log = Log::spy();

    try {
        Shipment::factory()->create(['parcels' => 0, 'recipient' => ['street' => 'Calle Secreta, 5']]);
    } catch (QueryException $exception) {
        report($exception);
    }

    $log->shouldHaveReceived('error')->once()->withArgs(fn (string $message, array $context) => str_contains($message, 'shipments_positive_amounts')
        && ! str_contains($message.json_encode($context), 'Secreta'));
});
