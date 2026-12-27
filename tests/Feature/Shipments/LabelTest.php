<?php

use App\Carriers\Simulation\SimulatedLabel;
use App\Enums\ShipmentStatus;
use App\Models\CarrierConnection;
use App\Models\Shipment;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeFedex;

test('the owner downloads the label as a PDF', function (string $carrier) {
    $shipment = createdShipment($user = userWithCarriers(), $carrier);

    $response = $this->actingAs($user)->get(route('shipments.label', $shipment))
        ->assertOk()
        ->assertDownload("etiqueta-{$shipment->tracking_number}.pdf")
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->streamedContent())->toStartWith('%PDF-')
        // It has addresses: no cache on the way may keep it.
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');
})->with(['garbi', 'llevant']);

test('the label is kept, so it can still be printed when the carrier is deactivated', function () {
    $shipment = createdShipment($user = userWithCarriers());
    $this->actingAs($user);
    $first = $this->get(route('shipments.label', $shipment))->streamedContent();
    Storage::assertExists("labels/{$user->id}/{$shipment->id}.pdf");

    $user->carrierConnections()->update(['is_active' => false]);

    expect($this->get(route('shipments.label', $shipment))->assertOk()->streamedContent())->toBe($first);
});

test('a label that was never downloaded needs the carrier', function () {
    $shipment = createdShipment($user = userWithCarriers());
    $user->carrierConnections()->update(['is_active' => false]);

    $this->actingAs($user)->from(route('shipments.show', $shipment))->get(route('shipments.label', $shipment))
        ->assertRedirect(route('shipments.show', $shipment))
        ->assertSessionHasErrors(['carrier' => __('carriers.errors.not_active')]);

    expect(Storage::allFiles())->toBeEmpty();
});

test('there is no label without a confirmed shipment, or after cancelling it', function (ShipmentStatus $status) {
    $user = userWithCarriers();
    $shipment = Shipment::factory()->for($user)->create([
        'status' => $status,
        'tracking_number' => $status === ShipmentStatus::Unconfirmed ? null : 'GRB0000000001',
    ]);
    Storage::put($shipment->labelPath(), '%PDF-');

    $this->actingAs($user)->get(route('shipments.label', $shipment))
        ->assertSessionHasErrors(['carrier' => __('carriers.errors.no_label')]);
})->with([ShipmentStatus::Unconfirmed, ShipmentStatus::Cancelled]);

test('the label is served even if it cannot be kept', function () {
    $shipment = createdShipment($user = userWithCarriers());
    Storage::shouldReceive('exists')->andReturnFalse();
    Storage::shouldReceive('put')->andThrow(new RuntimeException('The bucket does not answer.'));

    $this->actingAs($user)->get(route('shipments.label', $shipment))->assertOk();
});

test('if the storage does not answer at all, the label is asked for again', function () {
    $shipment = createdShipment($user = userWithCarriers());
    Storage::shouldReceive('exists', 'put')->andThrow(new RuntimeException('The bucket does not answer.'));

    $this->actingAs($user)->get(route('shipments.label', $shipment))->assertOk();
});

test('a failure of the storage does not look like a lost label', function () {
    $user = userWithCarriers();
    $shipment = Shipment::factory()->for($user)->create([
        'carrier_code' => 'fedex-test', 'status' => ShipmentStatus::Created, 'tracking_number' => '794600000000',
    ]);
    CarrierConnection::factory()->for($user)->create(['carrier_code' => 'fedex-test', 'credentials' => FakeFedex::CREDENTIALS]);
    Storage::shouldReceive('exists')->andThrow(new RuntimeException('The bucket does not answer.'));

    // FedEx only gives it once, and its message says to cancel the shipment.
    $this->actingAs($user)->get(route('shipments.label', $shipment))
        ->assertSessionHasErrors(['carrier' => __('carriers.errors.label_unavailable')]);
});

test('nobody else can download it, not even after it has been kept', function () {
    $shipment = createdShipment($user = userWithCarriers());
    $this->actingAs($user)->get(route('shipments.label', $shipment))->assertOk();

    $this->actingAs(userWithCarriers())->get(route('shipments.label', $shipment))->assertNotFound();

    auth()->logout();
    $this->get(route('shipments.label', $shipment))->assertRedirect(route('login'));
});

test('deleting the account deletes its labels, and only its own', function () {
    $mine = createdShipment($user = userWithCarriers());
    $other = createdShipment($somebodyElse = userWithCarriers());
    $this->actingAs($somebodyElse)->get(route('shipments.label', $other));
    $this->actingAs($user)->get(route('shipments.label', $mine));

    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect();

    expect(Storage::allFiles())->toBe([$other->labelPath()]);
});

test('the barcode has the tracking number', function () {
    $svg = simplexml_load_string(SimulatedLabel::barcode('GRB-0123456789L'));

    // 15 characters and the two marks at the ends, with five bars each and always three wide elements out of nine.
    expect($svg->rect)->toHaveCount(17 * 5)
        ->and((int) $svg['width'])->toBe(17 * (6 + 3 * 3 + 1));
});
