<?php

use App\Actions\Shipments\GetLabel;
use App\Actions\Shipments\RefreshShipment;
use App\Carriers\CarrierAdapter;
use App\Carriers\CarrierRegistry;
use App\Carriers\Data\Address;
use App\Carriers\Data\PickupWindow;
use App\Carriers\Data\ShipmentDetails;
use App\Carriers\Exceptions\CarrierRejected;
use App\Carriers\Exceptions\CarrierUnavailable;
use App\Carriers\Exceptions\InvalidCredentials;
use App\Enums\ShipmentStatus;
use App\Models\CarrierConnection;
use App\Models\Shipment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeFedex;

function fedex(): FakeFedex
{
    return app(FakeFedex::class);
}

/** @param  array<string, string>  $changes */
function fedexWith(array $changes): CarrierAdapter
{
    return app(CarrierRegistry::class)->adapter('fedex-test', [...FakeFedex::CREDENTIALS, ...$changes]);
}

function userWithFedex(): User
{
    return CarrierConnection::factory()->create(['carrier_code' => 'fedex-test', 'credentials' => FakeFedex::CREDENTIALS])->user;
}

test('it only talks to the test environment', function () {
    adapter('fedex-test')->create('ref', details());

    Http::assertSentCount(2);
    Http::assertNotSent(fn (Request $request) => parse_url($request->url(), PHP_URL_HOST) !== 'apis-sandbox.fedex.com');
});

test('each credential is checked', function (string $field, string $value) {
    expect(fn () => fedexWith([$field => $value])->verifyCredentials())->toThrow(InvalidCredentials::class);
})->with([
    ['api_key', 'wrong'],
    ['secret_key', 'wrong'],
    ['tracking_api_key', 'wrong'],
    ['tracking_secret_key', 'wrong'],
    ['account_number', '12345'],
    ['account_number', '12345678a'],
]);

test('it sends the shipment as FedEx asks for it', function () {
    adapter('fedex-test')->create('our-id', new ShipmentDetails(
        new Address('Tienda', 'Calle Colón, 1', '46001', 'València', 'ES', '+34 600 000 001'),
        new Address('Begoña', 'Avenida de la Constitución Española, 128, escalera B, 3.º izquierda', '28001', 'Madrid', 'ES', '600000002', 'bego@example.com'),
        parcels: 1,
        weightGrams: 2501,
    ));

    $body = fedex()->requests[0]->data();
    $shipment = $body['requestedShipment'];

    expect($body['accountNumber'])->toBe(['value' => '123456789'])
        ->and($shipment['shipper'])->toBe([
            'contact' => ['personName' => 'Tienda', 'phoneNumber' => '34600000001'],
            'address' => ['streetLines' => ['Calle Colón, 1'], 'city' => 'València', 'postalCode' => '46001', 'countryCode' => 'ES'],
        ])
        ->and($shipment['recipients'][0]['contact']['emailAddress'])->toBe('bego@example.com')
        ->and($shipment['recipients'][0]['address']['streetLines'])->toBe(['Avenida de la Constitución', 'Española, 128, escalera B, 3.º', 'izquierda'])
        ->and($shipment['requestedPackageLineItems'][0])->toBe([
            // Never less than what it weighs.
            'weight' => ['units' => 'KG', 'value' => 2.51],
            'customerReferences' => [['customerReferenceType' => 'CUSTOMER_REFERENCE', 'value' => 'our-id']],
        ]);
});

test('it explains what it cannot send, without asking FedEx', function (ShipmentDetails $details, string $message) {
    expect(fn () => adapter('fedex-test')->quote($details))->toThrow(CarrierRejected::class, $message)
        ->and(fn () => adapter('fedex-test')->create('ref', $details))->toThrow(CarrierRejected::class, $message);

    Http::assertNothingSent();
})->with([
    'two parcels' => [fn () => details(parcels: 2), 'un bulto'],
    'another country' => [fn () => details('1000-001', 'PT'), 'dentro de España'],
    'a street of four lines' => [fn () => new ShipmentDetails(
        details()->sender,
        new Address('Prueba', str_repeat('Calle larguísima de verdad ', 5), '28001', 'Madrid', 'ES', '600000000'),
        1, 1000,
    ), '105 letras'],
    'a town that does not fit' => [fn () => new ShipmentDetails(
        details()->sender,
        new Address('Prueba', 'Calle Mayor, 1', '09550', 'Villarcayo de Merindad de Castilla la Vieja', 'ES', '600000000'),
        1, 1000,
    ), '35 para la población'],
]);

test('a price that is not in euros is no price', function (array $rate, ?int $cents) {
    fedex()->overrides['/rate/v1/rates/quotes'] = fn () => Http::response(['output' => ['rateReplyDetails' => [['ratedShipmentDetails' => [$rate]]]]]);

    expect(adapter('fedex-test')->quote(details()))->toBe($cents);
})->with([
    'euros' => [['totalNetCharge' => 20.1, 'currency' => 'EUR'], 2010],
    'the currency in the other place' => [['totalNetCharge' => 20.1, 'shipmentRateDetail' => ['currency' => 'EUR']], 2010],
    'dollars' => [['totalNetCharge' => 20.1, 'currency' => 'USD'], null],
    'nothing' => [[], null],
]);

test('the form says it when there is no price', function () {
    fedex()->overrides['/rate/v1/rates/quotes'] = fn () => Http::response(['output' => []]);

    $this->actingAs(userWithFedex())->postJson(route('shipments.quote'), shipmentForm(['carrier' => 'fedex-test']))
        ->assertOk()->assertExactJson(['price_cents' => null]);
});

test('each error of FedEx becomes one of ours', function (Closure $answer, string $exception, ?string $message = null) {
    fedex()->overrides['/ship/v1/shipments'] = $answer;

    expect(fn () => adapter('fedex-test')->create('ref', details()))->toThrow($exception, $message);
})->with([
    'its own explanation' => [
        fn () => Http::response(['errors' => [['code' => 'SHIPPER.POSTALCODE.INVALID', 'message' => 'El código postal no existe.']]], 400),
        CarrierRejected::class, 'FedEx no lo acepta: El código postal no existe.',
    ],
    'without explanation' => [fn () => Http::response('', 422), CarrierRejected::class, 'no dice por qué'],
    'an API that is not in the project' => [fn () => Http::response([], 403), CarrierRejected::class, 'no da permiso'],
    'the token is no longer valid' => [fn () => Http::response([], 401), InvalidCredentials::class],
    'too many requests' => [fn () => Http::response([], 429), CarrierUnavailable::class],
    'it is broken' => [fn () => Http::response([], 500), CarrierUnavailable::class],
    'it answers something else' => [fn () => Http::response('<html>'), CarrierUnavailable::class],
    'there is no tracking number' => [fn () => Http::response(['output' => ['transactionShipments' => []]]), CarrierUnavailable::class],
]);

test('a shipment without answer is recovered, and never sent twice', function () {
    Exceptions::fake();
    $user = userWithFedex();
    $this->actingAs($user)->post(route('shipments.store'), shipmentForm(['carrier' => 'fedex-test', 'recipient.postal_code' => '99902']));

    $shipment = $user->shipments()->sole();
    expect($shipment->status)->toBe(ShipmentStatus::Unconfirmed);

    $shipment = app(RefreshShipment::class)->handle($shipment);
    expect($shipment->status)->toBe(ShipmentStatus::Created)
        ->and($shipment->price_cents)->toBeNull()
        // FedEx does not give the label again.
        ->and(fn () => app(GetLabel::class)->handle($shipment))->toThrow(CarrierRejected::class, 'Cancela el envío');

    $sent = array_filter(fedex()->requests, fn (Request $request) => str_ends_with($request->url(), '/ship/v1/shipments'));
    expect($sent)->toHaveCount(1);

    // Neither the keys nor the address reach the logs with the exception.
    Exceptions::assertReported(fn (CarrierUnavailable $exception) => $exception->getPrevious() === null);
});

test('the label that came with the shipment can be downloaded', function () {
    $user = userWithFedex();
    $this->actingAs($user)->post(route('shipments.store'), shipmentForm(['carrier' => 'fedex-test']))->assertSessionHasNoErrors();

    $response = $this->get(route('shipments.label', $user->shipments()->sole()))->assertOk();

    expect($response->streamedContent())->toBe('%PDF-1.4 FedEx');
});

test('something that is not a PDF is not kept as a label', function (?string $encoded) {
    fedex()->overrides['/ship/v1/shipments'] = fn () => Http::response(['output' => ['transactionShipments' => [[
        'masterTrackingNumber' => '794600000000',
        'pieceResponses' => [['packageDocuments' => [['encodedLabel' => $encoded]]]],
    ]]]]);

    expect(adapter('fedex-test')->create('ref', details())->label)->toBeNull();
})->with(['nothing' => null, 'not base64' => '***', 'another format' => base64_encode('^XA^XZ')]);

test('only the scans that change the status count, in order', function () {
    $tracking = adapter('fedex-test')->create('ref', details())->trackingNumber;
    // FedEx tells the time in minutes, so several can have the same one.
    foreach (['PU', 'DP', 'SE', 'DL'] as $scan) {
        fedex()->scan($tracking, $scan);
    }

    expect(array_column(adapter('fedex-test')->track($tracking), 'status'))->toBe([
        ShipmentStatus::Created, ShipmentStatus::PickedUp, ShipmentStatus::InTransit, ShipmentStatus::Delivered,
    ]);
});

test('it does not believe a cancellation that FedEx does not confirm', function () {
    $tracking = adapter('fedex-test')->create('ref', details())->trackingNumber;
    fedex()->overrides['/ship/v1/shipments/cancel'] = fn () => Http::response(['output' => ['cancelledShipment' => false]]);

    expect(fn () => adapter('fedex-test')->cancel($tracking))->toThrow(CarrierRejected::class, 'no ha cancelado');
});

test('the pickup carries the address and the local time', function () {
    $window = new PickupWindow(CarbonImmutable::parse('2027-01-05', PickupWindow::TIMEZONE), '09:00', '14:00');

    expect(adapter('fedex-test')->requestPickup('794600000000', details(), $window))->toBe('3001')
        ->and(fedex()->requests[0]->data()['originDetail'])->toMatchArray([
            'readyDateTimestamp' => '2027-01-05T09:00:00',
            'customerCloseTime' => '14:00:00',
        ])
        ->and(fedex()->requests[0]->data()['originDetail']['pickupLocation']['address']['postalCode'])->toBe('46001');
});

test('the keys of one project do not work for the other', function () {
    $adapter = fedexWith(['tracking_api_key' => 'ship-key', 'tracking_secret_key' => 'ship-secret']);

    expect(fn () => $adapter->track('any'))->toThrow(CarrierRejected::class, 'no da permiso');
});

test('two test shipments can have the same tracking number, the others cannot', function () {
    $create = fn (string $carrier) => Shipment::factory()->create(['carrier_code' => $carrier])
        ->forceFill(['tracking_number' => 'REPEATED', 'status' => ShipmentStatus::Created])->save();

    $create('fedex-test');
    $create('fedex-test');
    $create('garbi');

    expect(fn () => $create('garbi'))->toThrow(UniqueConstraintViolationException::class);
});
