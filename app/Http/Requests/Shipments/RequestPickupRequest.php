<?php

namespace App\Http\Requests\Shipments;

use App\Carriers\Data\PickupWindow;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class RequestPickupRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $today = now(PickupWindow::TIMEZONE)->toDateString();

        return [
            'date' => ['required', 'date_format:Y-m-d', "after:{$today}"],
            'from' => ['required', 'date_format:H:i'],
            'until' => ['required', 'date_format:H:i', 'after:from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['date.after' => __('Choose a date from tomorrow on.')];
    }

    public function window(): PickupWindow
    {
        return new PickupWindow(
            CarbonImmutable::parse($this->string('date')->value(), PickupWindow::TIMEZONE),
            $this->string('from')->value(),
            $this->string('until')->value(),
        );
    }
}
