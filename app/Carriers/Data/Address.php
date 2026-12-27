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
     * @param  array<string, string|null>  $data  As toArray() gives it
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            street: (string) $data['street'],
            postalCode: (string) $data['postal_code'],
            city: (string) $data['city'],
            country: (string) $data['country'],
            phone: (string) $data['phone'],
            email: $data['email'] ?? null,
        );
    }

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
