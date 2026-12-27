<?php

namespace App\Models;

use Database\Factories\CarrierConnectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $user_id
 * @property string $carrier_code
 * @property array<string, string> $credentials
 * @property bool $is_active
 * @property Carbon $verified_at
 * @property-read Carrier $carrier
 * @property-read User $user
 */
#[Fillable(['carrier_code', 'credentials', 'is_active', 'verified_at'])]
#[Hidden(['credentials'])]
class CarrierConnection extends Model
{
    /** @use HasFactory<CarrierConnectionFactory> */
    use HasFactory, HasUuids;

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
     * Activated by the user, and with a carrier that is still offered.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function usable(Builder $query): void
    {
        $query->where('is_active', true)
            ->whereIn('carrier_code', Carrier::query()->offered()->select('code'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'is_active' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }
}
