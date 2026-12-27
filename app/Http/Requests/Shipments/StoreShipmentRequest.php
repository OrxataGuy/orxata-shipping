<?php

namespace App\Http\Requests\Shipments;

class StoreShipmentRequest extends QuoteShipmentRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'reference' => ['nullable', 'string', 'max:60'],
        ];
    }
}
