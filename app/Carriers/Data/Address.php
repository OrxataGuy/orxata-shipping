<?php

namespace App\Carriers\Data;

final readonly class Address
{
    /** Countries that at least one carrier can reach. */
    public const array COUNTRIES = ['ES', 'PT', 'FR'];

    public function __construct(
        public string $name,
        public string $street,
        public string $postalCode,
        public string $city,
        public string $country,
        public string $phone,
        public ?string $email = null,
    ) {}

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'street' => $this->street,
            'postal_code' => $this->postalCode,
            'city' => $this->city,
            'country' => $this->country,
            'phone' => $this->phone,
            'email' => $this->email,
        ];
    }
}
