<?php

namespace App\Carriers\Data;

use Carbon\CarbonImmutable;

/**
 * When the user can hand over the parcels, in the local time of the sender's address.
 */
final readonly class PickupWindow
{
    /** The carriers work with Spanish calendar days. */
    public const string TIMEZONE = 'Europe/Madrid';

    /**
     * @param  string  $from  "09:00"
     * @param  string  $until  "14:00"
     */
    public function __construct(
        public CarbonImmutable $date,
        public string $from,
        public string $until,
    ) {}
}
