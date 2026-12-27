<?php

namespace App\Http\Requests\Shipments;

use Illuminate\Foundation\Http\FormRequest;

class SuggestionRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['text' => ['required', 'string', 'max:150']];
    }

    public function text(): string
    {
        return $this->string('text')->value();
    }
}
