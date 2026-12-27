<?php

namespace App\Http\Requests\Shipments;

use App\Carriers\Data\Address;
use App\Carriers\Data\ShipmentDetails;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuoteShipmentRequest extends FormRequest
{
    /**
     * What any carrier needs. Each one's own limits are checked by its adapter.
     *
     * @return array<string, array<int, ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        return [
            'carrier' => ['required', 'string', 'max:40'],
            ...$this->addressRules('sender'),
            ...$this->addressRules('recipient'),
            'parcels' => ['required', 'integer', 'between:1,99'],
            'weight_grams' => ['required', 'integer', 'between:1,1000000'],
        ];
    }

    public function details(): ShipmentDetails
    {
        return new ShipmentDetails(
            sender: $this->address('sender'),
            recipient: $this->address('recipient'),
            parcels: $this->integer('parcels'),
            weightGrams: $this->integer('weight_grams'),
        );
    }

    /**
     * @return array<string, array<int, ValidationRule|\Stringable|string>>
     */
    private function addressRules(string $party): array
    {
        return [
            $party => ['required', 'array'],
            "{$party}.name" => ['required', 'string', 'max:100'],
            "{$party}.street" => ['required', 'string', 'max:150'],
            "{$party}.postal_code" => ['required', 'string', $this->postalCodeRule($party)],
            "{$party}.city" => ['required', 'string', 'max:100'],
            "{$party}.country" => ['required', 'string', Rule::in(Address::COUNTRIES)],
            "{$party}.phone" => ['required', 'string', 'regex:/^\+?[0-9 ]{9,20}$/'],
            "{$party}.email" => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    private function postalCodeRule(string $party): string
    {
        return $this->input("{$party}.country") === 'PT' ? 'regex:/^\d{4}-\d{3}$/' : 'regex:/^\d{5}$/';
    }

    private function address(string $party): Address
    {
        /** @var array{name: string, street: string, postal_code: string, city: string, country: string, phone: string, email?: string|null} $data */
        $data = $this->validated($party);

        return new Address(
            name: $data['name'],
            street: $data['street'],
            postalCode: $data['postal_code'],
            city: $data['city'],
            country: $data['country'],
            phone: $data['phone'],
            email: $data['email'] ?? null,
        );
    }
}
