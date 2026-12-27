<?php

namespace Database\Factories;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Only the row in our database: the carrier knows nothing about it. To test the whole
 * path, create the shipment with the CreateShipment action.
 *
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'carrier_code' => 'garbi',
            'status' => ShipmentStatus::Created,
            'tracking_number' => fake()->unique()->numerify('GRB##########'),
            'sender' => $this->address(),
            'recipient' => $this->address(),
            'parcels' => 1,
            'weight_grams' => 1500,
            'price_cents' => 695,
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function address(): array
    {
        return [
            'name' => fake()->name(),
            'street' => 'Calle de Prueba, '.fake()->numberBetween(1, 200),
            'postal_code' => '46001',
            'city' => 'València',
            'country' => 'ES',
            'phone' => '600000000',
            'email' => null,
        ];
    }
}
