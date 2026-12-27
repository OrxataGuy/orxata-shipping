<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Append-only: a trigger in the database rejects any update.
 *
 * @property int $id
 * @property string $shipment_id
 * @property ShipmentStatus $status
 * @property Carbon $occurred_at
 */
#[Fillable(['status', 'occurred_at'])]
class ShipmentEvent extends Model
{
    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'occurred_at' => 'datetime',
        ];
    }
}
