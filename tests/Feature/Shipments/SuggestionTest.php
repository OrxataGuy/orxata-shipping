<?php

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * A place as CartoCiudad sends it. Real answers have more fields that we do not use.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function place(array $changes = []): array
{
    return [
        'type' => 'portal',
        'address' => 'CALLE COLÓN 12, València',
        'postalCode' => '46004',
        'poblacion' => 'València',
        'muni' => 'València',
        'tip_via' => 'CALLE',
        'portalNumber' => 12,
        ...$changes,
    ];
}

/** @param  array<string, string|null>  $recipient */
function sentTo(User $user, array $recipient): Shipment
{
    return Shipment::factory()->for($user)->create([
        'sender' => [...shipmentForm()['sender'], 'name' => 'The sender'],
        'recipient' => [...shipmentForm()['recipient'], ...$recipient],
    ]);
}

test('it proposes the people you have already sent to, with all their data', function () {
    $user = User::factory()->create();
    sentTo($user, ['name' => 'Begoña Núñez', 'phone' => '600111222', 'email' => 'bego@example.com']);
    sentTo($user, ['name' => 'Another Person']);

    // Any part of the name, without caring about accents or capitals.
    foreach (['b', 'bego', 'NUNEZ', 'ña nú'] as $text) {
        $this->actingAs($user)->postJson(route('suggestions.contacts'), ['text' => $text])
            ->assertOk()
            ->assertJsonCount(1, 'contacts')
            ->assertJsonPath('contacts.0', [
                'name' => 'Begoña Núñez',
                'street' => 'Avenida de Prueba, 2',
                'postal_code' => '28001',
                'city' => 'Madrid',
                'country' => 'ES',
                'phone' => '600111222',
                'email' => 'bego@example.com',
            ]);
    }
});

test('the senders are proposed too', function () {
    $user = User::factory()->create();
    Shipment::factory()->for($user)->create(['sender' => [...shipmentForm()['sender'], 'name' => 'Taller Ferrer']]);

    $this->actingAs($user)->postJson(route('suggestions.contacts'), ['text' => 'ferrer'])
        ->assertJsonPath('contacts.0.name', 'Taller Ferrer');
});

test('each person at each address is proposed once, with the latest phone', function () {
    $user = User::factory()->create();
    sentTo($user, ['name' => 'Ana Pla', 'phone' => '600000001']);
    sentTo($user, ['name' => 'Ana Pla', 'street' => 'Calle Nueva, 5']);
    sentTo($user, ['name' => 'ANA PLA', 'phone' => '600000009']);

    $contacts = $this->actingAs($user)->postJson(route('suggestions.contacts'), ['text' => 'ana'])->json('contacts');

    expect(array_column($contacts, 'phone', 'street'))->toBe([
        'Avenida de Prueba, 2' => '600000009',
        'Calle Nueva, 5' => '600000002',
    ]);
});

test('nobody sees the contacts of other users', function () {
    sentTo(User::factory()->create(), ['name' => 'Begoña Núñez']);

    $this->actingAs(User::factory()->create())->postJson(route('suggestions.contacts'), ['text' => 'bego'])
        ->assertOk()->assertExactJson(['contacts' => []]);
});

test('it proposes addresses with their postal code and town', function () {
    Http::fake(['www.cartociudad.es/*' => Http::response([
        place(),
        place(),
        place(['address' => 'GRAN VIA GRAN VIA 27, Mula', 'tip_via' => 'GRAN VIA', 'postalCode' => '30170', 'poblacion' => 'Mula', 'portalNumber' => 27]),
        place(['address' => 'PASEO VALL D"HEBRON DE LA PAU 119 A, Barcelona', 'tip_via' => 'PASEO', 'postalCode' => '08035', 'poblacion' => 'Barcelona', 'portalNumber' => 119]),
        place(['address' => 'CALLE CALMA (Calvià)', 'postalCode' => '07160', 'poblacion' => null, 'muni' => 'Calvià', 'portalNumber' => null]),
        place(['address' => 'CALLE ALCALA, Madrid', 'postalCode' => '28001 28009 28014', 'poblacion' => 'Madrid', 'portalNumber' => null]),
    ])]);

    $this->actingAs(User::factory()->create())->postJson(route('suggestions.addresses'), ['text' => 'calle colon 12'])
        ->assertOk()
        ->assertExactJson(['addresses' => [
            ['street' => 'Calle Colón 12', 'postal_code' => '46004', 'city' => 'València', 'has_number' => true],
            ['street' => 'Gran Via 27', 'postal_code' => '30170', 'city' => 'Mula', 'has_number' => true],
            ['street' => "Paseo Vall d'Hebron de la Pau 119 A", 'postal_code' => '08035', 'city' => 'Barcelona', 'has_number' => true],
            ['street' => 'Calle Calma', 'postal_code' => '07160', 'city' => 'Calvià', 'has_number' => false],
            // Several postal codes: it has to be chosen with the number.
            ['street' => 'Calle Alcala', 'postal_code' => null, 'city' => 'Madrid', 'has_number' => false],
        ]]);

    Http::assertSent(fn ($request) => $request['q'] === 'calle colon 12');
});

test('without the address service the form keeps working, and the address is not logged', function (Closure $failure) {
    Http::fake(['www.cartociudad.es/*' => $failure]);
    Log::spy();

    $this->actingAs(User::factory()->create())->postJson(route('suggestions.addresses'), ['text' => 'calle secreta 1'])
        ->assertOk()->assertExactJson(['addresses' => []]);

    Log::shouldNotHaveReceived('error');
    Log::shouldHaveReceived('warning')->once()->with('CartoCiudad did not answer.');
})->with([
    'no connection' => [fn () => throw new ConnectionException('Timeout for https://www.cartociudad.es/?q=calle+secreta+1')],
    'an error' => [fn () => Http::response('Error', 500)],
]);

test('an answer that makes no sense is ignored', function () {
    Http::fake(['www.cartociudad.es/*' => Http::sequence()->push('<html>')->push(['error' => 'x'])->push([['address' => null]])]);
    $this->actingAs(User::factory()->create());

    foreach (range(1, 3) as $_) {
        $this->postJson(route('suggestions.addresses'), ['text' => 'calle colon'])->assertOk()->assertExactJson(['addresses' => []]);
    }
});

test('the suggestions need an account and some text, and have a limit', function (string $route) {
    Http::fake(['www.cartociudad.es/*' => Http::response([])]);
    $this->postJson(route($route), ['text' => 'calle'])->assertUnauthorized();

    $this->actingAs(User::factory()->create());
    $this->postJson(route($route), ['text' => ''])->assertUnprocessable();
    $this->postJson(route($route), ['text' => ['a']])->assertUnprocessable();
    $this->postJson(route($route), ['text' => str_repeat('a', 151)])->assertUnprocessable();

    foreach (range(1, 87) as $_) {
        $this->postJson(route($route), ['text' => 'calle'])->assertOk();
    }
    $this->postJson(route($route), ['text' => 'calle'])->assertTooManyRequests();
})->with(['suggestions.contacts', 'suggestions.addresses']);
