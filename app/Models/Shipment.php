<?php

namespace App\Models;

use App\Carriers\Data\Address;
use App\Carriers\Data\ShipmentDetails;
use App\Enums\ShipmentStatus;
use Database\Factories\ShipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The status is not fillable: it only changes through the ChangeShipmentStatus action.
 *
 * @property string $id
 * @property string $user_id
 * @property string $carrier_code
 * @property string|null $reference
 * @property ShipmentStatus $status
 * @property string|null $tracking_number
 * @property array<string, string|null> $sender
 * @property array<string, string|null> $recipient
 * @property int $parcels
 * @property int $weight_grams
 * @property int|null $price_cents
 * @property string|null $pickup_date
 * @property string|null $pickup_from
 * @property string|null $pickup_until
 * @property string|null $pickup_reference
 * @property Carbon $created_at
 * @property-read Carrier $carrier
 * @property-read User $user
 */
#[Fillable([
    'carrier_code', 'reference', 'sender', 'recipient', 'parcels', 'weight_grams',
    'pickup_date', 'pickup_from', 'pickup_until', 'pickup_reference',
])]
class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory, HasUuids;

    protected $attributes = [
        'status' => ShipmentStatus::Unconfirmed->value,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Carrier, $this>
     */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'carrier_code');
    }

    /**
     * @return HasMany<ShipmentEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(ShipmentEvent::class)->orderBy('id');
    }

    public function details(): ShipmentDetails
    {
        return new ShipmentDetails(
            Address::fromArray($this->sender),
            Address::fromArray($this->recipient),
            $this->parcels,
            $this->weight_grams,
        );
    }

    /**
     * Where its label is kept. One folder per user, to delete them all with the account.
     */
    public function labelPath(): string
    {
        return self::labelFolder($this->user_id)."/{$this->id}.pdf";
    }

    public static function labelFolder(string $userId): string
    {
        return "labels/{$userId}";
    }

    /**
     * Nobody should stick the label of a shipment that is not going to travel.
     */
    public function hasLabel(): bool
    {
        return $this->tracking_number !== null && $this->status !== ShipmentStatus::Cancelled;
    }

    public function canRequestPickup(): bool
    {
        return $this->status === ShipmentStatus::Created && $this->pickup_reference === null;
    }

    /**
     * What the lists show. No addresses, only who and where to.
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        return [
            'id' => $this->id,
            'carrier' => $this->carrier->name,
            'reference' => $this->reference,
            'status' => $this->status->value,
            'tracking_number' => $this->tracking_number,
            'recipient_name' => $this->recipient['name'],
            'recipient_city' => $this->recipient['city'],
            'price_cents' => $this->price_cents,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'sender' => 'array',
            'recipient' => 'array',
        ];
    }
}
