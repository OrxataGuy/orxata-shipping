<?php

namespace App\Enums;

enum ShipmentStatus: string
{
    /** Sent to the carrier, but it did not answer: it may or may not have it. */
    case Unconfirmed = 'unconfirmed';
    case Created = 'created';
    case PickedUp = 'picked_up';
    case InTransit = 'in_transit';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Failed = 'failed';

    /**
     * The only place that defines which changes are valid. A shipment never goes
     * back, but it can skip steps: carriers do not always report all of them.
     */
    public function canChangeTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Unconfirmed => [self::Created, self::Failed],
            self::Created => [self::PickedUp, self::InTransit, self::Delivered, self::Cancelled, self::Failed],
            self::PickedUp => [self::InTransit, self::Delivered, self::Cancelled, self::Failed],
            self::InTransit => [self::Delivered, self::Failed],
            self::Delivered, self::Cancelled, self::Failed => [],
        }, true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Delivered, self::Cancelled, self::Failed], true);
    }
}
