<?php

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('a shipment is registered with the carrier and opens its history', function () {
    $user = userWithCarriers();

    $response = $this->actingAs($user)->post(route('shipments.store'), shipmentForm())->assertSessionHasNoErrors();

    $shipment = $user->shipments()->sole();
    $response->assertRedirect(route('shipments.show', $shipment));

    expect($shipment->status)->toBe(ShipmentStatus::Created)
        ->and($shipment->tracking_number)->toStartWith('GRB')
        ->and($shipment->price_cents)->toBe(695)
        ->and($shipment->reference)->toBe('Pedido 1')
        ->and($shipment->recipient['city'])->toBe('Madrid')
        ->and($shipment->events->pluck('status')->all())->toBe([ShipmentStatus::Created]);
});

test('the price can be known before creating it', function () {
    $user = userWithCarriers();

    $this->actingAs($user)
        ->postJson(route('shipments.quote'), shipmentForm(['carrier' => 'llevant', 'parcels' => 3]))
        ->assertOk()
        ->assertExactJson(['price_cents' => 1230]);

    expect($user->shipments()->count())->toBe(0);
});

test('invalid data never reaches the carrier', function (array $changes, string $field) {
    $user = userWithCarriers();

    $this->actingAs($user)->post(route('shipments.store'), shipmentForm($changes))->assertSessionHasErrors($field);

    expect($user->shipments()->count())->toBe(0)
        ->and(DB::table('simulated_shipments')->count())->toBe(0);
})->with([
    'no recipient' => [['recipient' => null], 'recipient'],
    'no street' => [['recipient.street' => ''], 'recipient.street'],
    'a wrong Spanish postal code' => [['recipient.postal_code' => '123'], 'recipient.postal_code'],
    'a Spanish postal code in Portugal' => [['recipient.country' => 'PT'], 'recipient.postal_code'],
    'an unknown country' => [['recipient.country' => 'XX'], 'recipient.country'],
    'a wrong phone' => [['sender.phone' => 'call me'], 'sender.phone'],
    'no weight' => [['weight_grams' => 0], 'weight_grams'],
    'half a parcel' => [['parcels' => 1.5], 'parcels'],
    'a carrier that is not text' => [['carrier' => ['garbi']], 'carrier'],
]);

test('if the carrier says no, the reason is shown and nothing is saved', function () {
    $user = userWithCarriers();

    $this->actingAs($user)
        ->post(route('shipments.store'), shipmentForm(['parcels' => 2]))
        ->assertSessionHasErrors(['carrier' => 'Garbí Express solo admite un bulto por envío.']);

    expect($user->shipments()->count())->toBe(0);
});

test('a carrier that is not active cannot be used', function (string $carrier) {
    $user = User::factory()->create();
    // Somebody else has it active.
    userWithCarriers();

    $this->actingAs($user)
        ->post(route('shipments.store'), shipmentForm(['carrier' => $carrier]))
        ->assertSessionHasErrors(['carrier' => __('carriers.errors.not_active')]);

    expect(Shipment::count())->toBe(0);
})->with(['garbi', 'unknown']);

test('if the carrier does not answer, the shipment stays unconfirmed and is not sent again', function () {
    $user = userWithCarriers();

    $this->actingAs($user)->post(route('shipments.store'), shipmentForm(['recipient.postal_code' => '99902']))->assertSessionHasNoErrors();

    $shipment = $user->shipments()->sole();
    expect($shipment->status)->toBe(ShipmentStatus::Unconfirmed)
        ->and($shipment->tracking_number)->toBeNull()
        ->and($shipment->events()->count())->toBe(0)
        ->and(DB::table('simulated_shipments')->count())->toBe(1);

    // The carrier did have it: asking is enough to recover it.
    $this->post(route('shipments.refresh', $shipment))->assertSessionHasNoErrors();

    expect($shipment->refresh()->status)->toBe(ShipmentStatus::Created)
        ->and($shipment->tracking_number)->not->toBeNull()
        ->and($shipment->price_cents)->toBe(695)
        ->and(DB::table('simulated_shipments')->count())->toBe(1);
});

test('if the carrier never got it, it is marked as failed after a while', function () {
    $user = userWithCarriers();
    $this->actingAs($user)->post(route('shipments.store'), shipmentForm(['recipient.postal_code' => '99901']));
    $shipment = $user->shipments()->sole();

    // It is too soon to be sure.
    $this->post(route('shipments.refresh', $shipment))->assertSessionHasErrors(['carrier' => __('carriers.errors.not_registered_yet')]);
    expect($shipment->refresh()->status)->toBe(ShipmentStatus::Unconfirmed);

    $this->travel(6)->minutes();
    $this->post(route('shipments.refresh', $shipment))->assertSessionHasNoErrors();
    expect($shipment->refresh()->status)->toBe(ShipmentStatus::Failed);
});

test('refreshing brings every step that is missing, with its date', function () {
    $shipment = createdShipment($user = userWithCarriers());
    $adapter = adapter('garbi');
    $this->travel(1)->hours();
    $adapter->advance($shipment->tracking_number);
    $this->travel(1)->hours();
    $adapter->advance($shipment->tracking_number);
    $this->travel(5)->hours();

    $this->actingAs($user)->post(route('shipments.refresh', $shipment));
    $this->post(route('shipments.refresh', $shipment));

    $events = $shipment->events()->get();
    expect($shipment->refresh()->status)->toBe(ShipmentStatus::InTransit)
        ->and($events->pluck('status')->all())->toBe([ShipmentStatus::Created, ShipmentStatus::PickedUp, ShipmentStatus::InTransit])
        ->and($events[2]->occurred_at->diffInHours($events[1]->occurred_at, absolute: true))->toEqualWithDelta(1, 0.01);
});

test('the simulation takes a shipment to the end', function () {
    $shipment = createdShipment($user = userWithCarriers(), 'llevant');
    $this->actingAs($user);

    foreach ([ShipmentStatus::PickedUp, ShipmentStatus::InTransit, ShipmentStatus::Delivered] as $status) {
        $this->post(route('shipments.simulate', $shipment))->assertSessionHasNoErrors();
        expect($shipment->refresh()->status)->toBe($status);
    }

    $this->post(route('shipments.simulate', $shipment))->assertSessionHasErrors('carrier');
});

test('a shipment can be cancelled while its carrier allows it', function () {
    $user = userWithCarriers();
    $this->actingAs($user);

    foreach (['garbi' => false, 'llevant' => true] as $carrier => $afterPickup) {
        $fresh = createdShipment($user, $carrier);
        $this->post(route('shipments.cancel', $fresh))->assertSessionHasNoErrors();
        expect($fresh->refresh()->status)->toBe(ShipmentStatus::Cancelled);

        $collected = createdShipment($user, $carrier);
        $this->post(route('shipments.simulate', $collected));
        $this->post(route('shipments.cancel', $collected))->{$afterPickup ? 'assertSessionHasNoErrors' : 'assertSessionHasErrors'}();
        expect($collected->refresh()->status)->toBe($afterPickup ? ShipmentStatus::Cancelled : ShipmentStatus::PickedUp);
    }
});

test('if the parcel was collected in the meantime, the carrier decides', function () {
    $shipment = createdShipment($user = userWithCarriers());
    adapter('garbi')->advance($shipment->tracking_number);

    $this->actingAs($user)->post(route('shipments.cancel', $shipment))
        ->assertSessionHasErrors(['carrier' => __('carriers.garbi.errors.ALREADY_COLLECTED')]);

    expect($shipment->refresh()->status)->toBe(ShipmentStatus::Created);
});

test('a pickup can be requested once', function () {
    $this->travelTo('2027-01-04 10:00');
    $shipment = createdShipment($user = userWithCarriers());
    $form = ['date' => '2027-01-05', 'from' => '09:00', 'until' => '14:00'];
    $this->actingAs($user);

    $this->post(route('shipments.pickup', $shipment), [...$form, 'from' => '12:00'])->assertSessionHasErrors('carrier');
    expect($shipment->refresh()->pickup_reference)->toBeNull();

    $this->post(route('shipments.pickup', $shipment), $form)->assertSessionHasNoErrors();
    expect($shipment->refresh()->pickup_date)->toBe('2027-01-05')
        ->and($shipment->pickup_reference)->not->toBeNull();

    $this->post(route('shipments.pickup', $shipment), $form)->assertSessionHasErrors(['carrier' => __('carriers.errors.pickup_not_possible')]);
});

test('a pickup needs a future date and a window that makes sense', function (array $changes, string $field) {
    $this->travelTo('2027-01-04 10:00');
    $shipment = createdShipment($user = userWithCarriers());

    $this->actingAs($user)
        ->post(route('shipments.pickup', $shipment), [...['date' => '2027-01-05', 'from' => '09:00', 'until' => '14:00'], ...$changes])
        ->assertSessionHasErrors($field);
})->with([
    'today' => [['date' => '2027-01-04'], 'date'],
    'not a date' => [['date' => 'tomorrow'], 'date'],
    'backwards' => [['until' => '08:00'], 'until'],
]);

test('deactivating the carrier stops everything that talks to it, but the shipment can still be seen', function () {
    $shipment = createdShipment($user = userWithCarriers());
    $user->carrierConnections()->update(['is_active' => false]);
    $this->actingAs($user);

    $this->get(route('shipments.show', $shipment))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('carrierIsActive', false)
        ->where('can', ['label' => true, 'refresh' => false, 'cancel' => false, 'requestPickup' => false, 'simulate' => false]));

    foreach (['refresh', 'cancel', 'simulate'] as $action) {
        $this->post(route("shipments.{$action}", $shipment))->assertSessionHasErrors(['carrier' => __('carriers.errors.not_active')]);
    }

    expect($shipment->refresh()->status)->toBe(ShipmentStatus::Created);
});

test('the detail shows the shipment, its history and what can be done', function () {
    $shipment = createdShipment($user = userWithCarriers());

    $this->actingAs($user)->get(route('shipments.show', $shipment))->assertInertia(fn (Assert $page) => $page
        ->component('shipments/Show')
        ->where('shipment.tracking_number', $shipment->tracking_number)
        ->where('shipment.recipient.postal_code', '28001')
        ->missing('shipment.user_id')
        ->has('shipment.events', 1)
        ->where('can', ['label' => true, 'refresh' => true, 'cancel' => true, 'requestPickup' => true, 'simulate' => true]));
});

test('nobody else can see or touch a shipment', function (string $method, string $route) {
    $shipment = createdShipment(userWithCarriers());

    $this->actingAs(userWithCarriers())
        ->call($method, route($route, $shipment), ['date' => '2099-01-05', 'from' => '09:00', 'until' => '14:00'])
        ->assertNotFound();

    expect($shipment->refresh()->status)->toBe(ShipmentStatus::Created)
        ->and($shipment->pickup_reference)->toBeNull();
})->with([
    ['GET', 'shipments.show'],
    ['GET', 'shipments.label'],
    ['POST', 'shipments.refresh'],
    ['POST', 'shipments.cancel'],
    ['POST', 'shipments.pickup'],
    ['POST', 'shipments.simulate'],
]);

test('the list only has your own shipments, the newest first and in pages', function () {
    $user = userWithCarriers();
    Shipment::factory()->create();
    Shipment::factory()->for($user)->count(21)->create();
    $this->actingAs($user);

    $this->get(route('shipments.index'))->assertInertia(fn (Assert $page) => $page
        ->component('shipments/Index')
        ->has('shipments', 20)
        ->where('shipments.0.id', $user->shipments()->orderByDesc('id')->value('id'))
        ->missing('shipments.0.recipient')
        ->where('previousPage', null)
        ->whereNot('nextPage', null));

    $next = $this->get(route('shipments.index'))->inertiaProps('nextPage');
    $this->get($next)->assertInertia(fn (Assert $page) => $page->has('shipments', 1)->where('nextPage', null));
});

test('the list does not ask the database for each carrier', function () {
    $user = userWithCarriers();
    Shipment::factory()->for($user)->count(10)->create();
    $this->actingAs($user);

    DB::enableQueryLog();
    $this->get(route('shipments.index'))->assertOk();

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(4);
});

test('the form remembers the last sender', function () {
    $user = userWithCarriers();
    $this->actingAs($user);

    $this->get(route('shipments.create'))->assertInertia(fn (Assert $page) => $page
        ->component('shipments/Create')->has('carriers', 2)->where('lastSender', null));

    $this->post(route('shipments.store'), shipmentForm());
    $this->get(route('shipments.create'))->assertInertia(fn (Assert $page) => $page->where('lastSender.name', 'Tienda de Prueba'));
});

test('the summary counts only your own shipments', function () {
    $user = userWithCarriers();
    Shipment::factory()->create();
    Shipment::factory()->for($user)->count(2)->create();
    Shipment::factory()->for($user)->create(['status' => ShipmentStatus::Delivered]);

    $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('activeCarriers', 2)
        ->has('latest', 3)
        ->where('counts', fn ($counts) => collect($counts)->pluck('total', 'status')->only(['created', 'delivered', 'failed'])->all() === ['created' => 2, 'delivered' => 1, 'failed' => 0]));
});

test('deleting the account deletes its shipments, history and credentials', function () {
    createdShipment($user = userWithCarriers());

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect();

    foreach (['shipments', 'shipment_events', 'carrier_connections'] as $table) {
        expect(DB::table($table)->count())->toBe(0);
    }
});
