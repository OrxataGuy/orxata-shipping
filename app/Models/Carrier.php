<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $code
 * @property string $name
 * @property bool $is_available
 * @property bool $is_fictional
 * @property bool $is_tested
 */
class Carrier extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    /**
     * The carriers that can be used now. The fictional ones are only for the demo and the tests.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function offered(Builder $query): void
    {
        $query->where('is_available', true)
            ->when(! config('carriers.fictional'), fn (Builder $query) => $query->where('is_fictional', false));
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        return self::query()->offered()->where('code', $value)->first();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'is_fictional' => 'boolean',
            'is_tested' => 'boolean',
        ];
    }
}
