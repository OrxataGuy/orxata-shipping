<?php

namespace App\Http\Requests\Carriers;

use App\Carriers\CarrierRegistry;
use App\Models\Carrier;
use Illuminate\Foundation\Http\FormRequest;
use LogicException;

class ConnectCarrierRequest extends FormRequest
{
    /**
     * One required text for each credential that the carrier asks for.
     *
     * @return array<string, list<string>>
     */
    public function rules(CarrierRegistry $carriers): array
    {
        $rules = [];

        foreach ($carriers->credentialFields($this->carrier()->code) as $field) {
            $rules["credentials.{$field->name}"] = ['required', 'string', 'max:500'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = [];

        foreach (__("carriers.{$this->carrier()->code}.fields") as $field => $name) {
            $names["credentials.{$field}"] = mb_strtolower($name);
        }

        return $names;
    }

    public function carrier(): Carrier
    {
        $carrier = $this->route('carrier');

        return $carrier instanceof Carrier ? $carrier : throw new LogicException('This request needs a {carrier} in its route.');
    }
}
