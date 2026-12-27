<?php

use App\Actions\Shipments\CreateShipment;
use App\Carriers\CarrierAdapter;
use App\Carriers\CarrierRegistry;
use App\Carriers\Data\Address;
use App\Carriers\Data\ShipmentDetails;
use App\Carriers\SimulatesProgress;
use App\Models\CarrierConnection;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use PragmaRX\Google2FA\Google2FA;
use Tests\Support\FakeFedex;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * A user with a working second factor, and the secret to generate codes for it.
 *
 * @return array{User, string}
 */
function userWithTwoFactor(): array
{
    $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();

    $user = User::factory()->withTwoFactor()->create(['two_factor_secret' => encrypt($secret)]);

    return [$user, $secret];
}

function currentTwoFactorCode(string $secret): string
{
    return app(Google2FA::class)->getCurrentOtp($secret);
}

/**
 * The addresses and parcels of a shipment that every carrier accepts, as the form sends them.
 *
 * @param  array<string, mixed>  $overrides  With dots: ['recipient.postal_code' => '99901']
 * @return array<string, mixed>
 */
function shipmentForm(array $overrides = []): array
{
    $form = [
        'carrier' => 'garbi',
        'reference' => 'Pedido 1',
        'sender' => [
            'name' => 'Tienda de Prueba',
            'street' => 'Calle de Prueba, 1',
            'postal_code' => '46001',
            'city' => 'València',
            'country' => 'ES',
            'phone' => '600000001',
            'email' => null,
        ],
        'recipient' => [
            'name' => 'Persona de Prueba',
            'street' => 'Avenida de Prueba, 2',
            'postal_code' => '28001',
            'city' => 'Madrid',
            'country' => 'ES',
            'phone' => '600000002',
            'email' => 'recipient@example.com',
        ],
        'parcels' => 1,
        'weight_grams' => 2500,
    ];

    foreach ($overrides as $key => $value) {
        data_set($form, $key, $value);
    }

    return $form;
}

/**
 * What talks to a carrier, with credentials that it accepts, that are wrong or that make it stop answering.
 */
function adapter(string $code, string $credentials = 'valid'): CarrierAdapter
{
    return app(CarrierRegistry::class)->adapter($code, [
        'fedex-test' => [
            'valid' => FakeFedex::CREDENTIALS,
            'wrong' => [...FakeFedex::CREDENTIALS, 'secret_key' => 'wrong', 'tracking_secret_key' => 'wrong'],
            'down' => ['api_key' => 'down', 'secret_key' => 'down', 'account_number' => '123456789', 'tracking_api_key' => 'down', 'tracking_secret_key' => 'down'],
        ],
        'garbi' => [
            'valid' => ['api_key' => 'GARBI-TEST'],
            'wrong' => ['api_key' => 'something-else'],
            'down' => ['api_key' => 'GARBI-DOWN'],
        ],
        'llevant' => [
            'valid' => ['username' => 'test', 'password' => 'secret', 'customer_code' => '123456'],
            'wrong' => ['username' => 'test', 'password' => 'secret', 'customer_code' => 'abc'],
            'down' => ['username' => 'test', 'password' => 'secret', 'customer_code' => '000000'],
        ],
    ][$code][$credentials]);
}

/**
 * Move the parcel on the carrier's side.
 */
function advance(string $code, string $trackingNumber): void
{
    $adapter = adapter($code);

    $adapter instanceof SimulatesProgress ? $adapter->advance($trackingNumber) : app(FakeFedex::class)->advance($trackingNumber);
}

/**
 * A user with both fictional carriers active.
 */
function userWithCarriers(): User
{
    $user = User::factory()->create();
    CarrierConnection::factory()->for($user)->create();
    CarrierConnection::factory()->for($user)->llevant()->create();

    return $user;
}

/**
 * A shipment that exists on both sides: in the app and in the carrier's simulation.
 */
function createdShipment(User $user, string $carrier = 'garbi', string $postalCode = '28001'): Shipment
{
    $address = fn (string $postalCode) => new Address('Prueba', 'Calle de Prueba, 1', $postalCode, 'Madrid', 'ES', '600000000');

    return app(CreateShipment::class)->handle($user, $carrier, new ShipmentDetails($address('46001'), $address($postalCode), 1, 2500));
}
