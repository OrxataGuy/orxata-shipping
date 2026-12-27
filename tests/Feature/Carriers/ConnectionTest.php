<?php

use App\Models\Carrier;
use App\Models\CarrierConnection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('the catalogue shows each carrier and whether it is active, never the credentials', function () {
    $user = User::factory()->create();
    CarrierConnection::factory()->for($user)->create();

    $this->actingAs($user)->get(route('carriers.index'))
        ->assertOk()
        ->assertDontSee('GARBI-TEST')
        ->assertInertia(fn (Assert $page) => $page
            ->component('carriers/Index')
            ->has('carriers', 3)
            ->where('carriers.0.code', 'fedex-test')
            ->where('carriers.0.is_tested', false)
            ->where('carriers.0.connection', null)
            ->where('carriers.1.code', 'garbi')
            ->where('carriers.1.connection.is_active', true)
            ->missing('carriers.1.connection.credentials')
            ->where('carriers.2.connection', null));
});

test('the fictional carriers are hidden unless they are enabled', function () {
    config(['carriers.fictional' => false]);
    $user = userWithCarriers();
    $this->actingAs($user);

    $this->get(route('carriers.index'))->assertInertia(fn (Assert $page) => $page
        ->has('carriers', 1)
        ->where('carriers.0.is_fictional', false));
    $this->get(route('connections.create', 'garbi'))->assertNotFound();
    // Having activated it before does not help.
    $this->post(route('shipments.store'), shipmentForm())->assertSessionHasErrors('carrier');
});

test('a carrier is activated with credentials that work, and they are saved encrypted', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('connections.store', 'llevant'), ['credentials' => ['username' => 'ada', 'password' => 'secret-word', 'customer_code' => '123456']])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('carriers.index'));

    $connection = $user->carrierConnections()->sole();

    expect($connection->is_active)->toBeTrue()
        ->and($connection->credentials['password'])->toBe('secret-word')
        ->and(DB::table('carrier_connections')->value('credentials'))->not->toContain('secret-word', 'ada')
        ->and($connection->toArray())->not->toHaveKey('credentials');
});

test('credentials that do not work are not saved', function (string $key, string $message) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('connections.store', 'garbi'), ['credentials' => ['api_key' => $key]])
        ->assertSessionHasErrors(['carrier' => __("carriers.errors.{$message}")]);

    expect($user->carrierConnections()->count())->toBe(0);
})->with([
    'rejected' => ['wrong-key', 'invalid_credentials'],
    'no answer' => ['GARBI-DOWN', 'unavailable'],
]);

test('wrong credentials do not replace the ones that worked', function () {
    $connection = CarrierConnection::factory()->create();

    $this->actingAs($connection->user)
        ->post(route('connections.store', 'garbi'), ['credentials' => ['api_key' => 'wrong-key']]);

    expect($connection->refresh()->credentials)->toBe(['api_key' => 'GARBI-TEST'])
        ->and($connection->is_active)->toBeTrue();
});

test('all the credentials are required, and what was typed is not kept in the session', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('connections.store', 'llevant'), ['credentials' => ['username' => 'ada', 'password' => 'secret-word']])
        ->assertSessionHasErrors(['credentials.customer_code' => 'El campo código de cliente es obligatorio.']);

    expect(json_encode(session()->all()))->not->toContain('secret-word');
});

test('extra fields are not saved', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('connections.store', 'garbi'), ['credentials' => ['api_key' => 'GARBI-1', 'other' => 'x']]);

    expect($user->carrierConnections()->sole()->credentials)->toBe(['api_key' => 'GARBI-1']);
});

test('deactivating keeps the credentials, and activating again does not ask for them', function () {
    $connection = CarrierConnection::factory()->create();
    $this->actingAs($connection->user);

    $this->post(route('connections.deactivate', $connection))->assertRedirect();
    expect($connection->refresh()->is_active)->toBeFalse()
        ->and($connection->credentials)->toBe(['api_key' => 'GARBI-TEST']);

    $this->travel(1)->days();
    $this->post(route('connections.activate', $connection))->assertSessionHasNoErrors();
    expect($connection->refresh()->is_active)->toBeTrue()
        ->and($connection->verified_at->isToday())->toBeTrue();
});

test('if they no longer work, it asks for them again', function () {
    $connection = CarrierConnection::factory()->inactive()->create(['credentials' => ['api_key' => 'expired']]);

    $this->actingAs($connection->user)
        ->post(route('connections.activate', $connection))
        ->assertRedirect(route('connections.create', 'garbi'))
        ->assertSessionHasErrors('carrier');

    expect($connection->refresh()->is_active)->toBeFalse();
});

test('if the carrier does not answer, it stays inactive without asking for them', function () {
    $connection = CarrierConnection::factory()->inactive()->create(['credentials' => ['api_key' => 'GARBI-DOWN']]);

    $this->actingAs($connection->user)->from(route('carriers.index'))
        ->post(route('connections.activate', $connection))
        ->assertRedirect(route('carriers.index'))
        ->assertSessionHasErrors(['carrier' => __('carriers.errors.unavailable')]);

    expect($connection->refresh()->is_active)->toBeFalse();
});

test('the owner can see the credentials after confirming the password', function () {
    $connection = CarrierConnection::factory()->create();
    $this->actingAs($connection->user);

    $this->get(route('connections.show', $connection))->assertRedirect(route('password.confirm'));

    $this->withSession(['auth.password_confirmed_at' => now()->unix()])
        ->get(route('connections.show', $connection))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('carriers/Credentials')
            ->where('credentials.0.value', 'GARBI-TEST'));
});

test('nobody else can see or touch a connection', function (string $method, string $route) {
    $connection = CarrierConnection::factory()->create();

    $this->actingAs(User::factory()->create())
        ->withSession(['auth.password_confirmed_at' => now()->unix()])
        ->call($method, route($route, $connection))
        ->assertNotFound();

    expect($connection->refresh()->is_active)->toBeTrue();
})->with([
    ['GET', 'connections.show'],
    ['POST', 'connections.activate'],
    ['POST', 'connections.deactivate'],
]);

test('it needs a verified account', function () {
    $this->get(route('carriers.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('carriers.index'))
        ->assertRedirect(route('verification.notice'));
});

test('an unknown carrier does not exist', function () {
    $this->actingAs(User::factory()->create())->get(route('connections.create', 'unknown'))->assertNotFound();
    expect(Carrier::find('unknown'))->toBeNull();
});

test('trying credentials is limited', function () {
    $this->actingAs(User::factory()->create());

    foreach (range(1, 30) as $_) {
        $this->post(route('connections.store', 'garbi'), ['credentials' => ['api_key' => 'wrong']])->assertRedirect();
    }

    $this->post(route('connections.store', 'garbi'), ['credentials' => ['api_key' => 'wrong']])->assertTooManyRequests();
});
