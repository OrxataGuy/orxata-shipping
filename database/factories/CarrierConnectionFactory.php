<?php

namespace Database\Factories;

use App\Models\CarrierConnection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CarrierConnection>
 */
class CarrierConnectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'carrier_code' => 'garbi',
            'credentials' => ['api_key' => 'GARBI-TEST'],
            'is_active' => true,
            'verified_at' => now(),
        ];
    }

    public function llevant(): static
    {
        return $this->state([
            'carrier_code' => 'llevant',
            'credentials' => ['username' => 'test', 'password' => 'secret', 'customer_code' => '123456'],
        ]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
