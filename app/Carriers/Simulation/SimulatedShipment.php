<?php

namespace App\Carriers\Simulation;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A shipment as a fictional carrier remembers it, on its side of the wire.
 *
 * Without it the simulation could not answer what a real carrier can: whether it
 * has a shipment, or what has happened to it since.
 *
 * @property string $carrier_code
 * @property string $reference
 * @property string $tracking_number
 * @property int $price_cents
 * @property string $postal_code
 * @property non-empty-list<array{state: string, at: string}> $history
 */
#[Fillable(['carrier_code', 'reference', 'tracking_number', 'price_cents', 'postal_code', 'history'])]
class SimulatedShipment extends Model
{
    public function state(): string
    {
        return $this->history[array_key_last($this->history)]['state'];
    }

    public function moveTo(string $state): void
    {
        $this->update(['history' => [...$this->history, self::step($state)]]);
    }

    /**
     * @return array{state: string, at: string}
     */
    public static function step(string $state): array
    {
        return ['state' => $state, 'at' => now()->toIso8601String()];
    }

    /**
     * Always the same digits for the same reference, so nothing depends on chance.
     */
    public static function digits(string $reference, int $length): string
    {
        return substr((string) hexdec(substr(hash('sha256', $reference), 0, 15)), 0, $length);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['history' => 'array'];
    }
}
