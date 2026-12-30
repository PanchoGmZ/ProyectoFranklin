<?php

namespace App\Models;

use Database\Factories\DepartureFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\CarbonImmutable;

/**
 * @use HasFactory<DepartureFactory>
 *
 * @property int $id
 * @property int $route_id
 * @property int $vehicle_id
 * @property CarbonImmutable $departs_at
 * @property string $status
 * @property int $fare_minor
 * @property string $currency
 * @property-read TransportRoute $route
 * @property-read Vehicle $vehicle
 */
class Departure extends Model
{
    use HasFactory;

    protected $fillable = ['route_id', 'vehicle_id', 'departs_at', 'fare_minor', 'status'];

    protected function casts(): array
    {
        return ['departs_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<TransportRoute, $this> */
    public function route(): BelongsTo
    {
        return $this->belongsTo(TransportRoute::class, 'route_id');
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @param  Builder<Departure>  $query
     * @return Builder<Departure>
     */
    public function scopeBookable(Builder $query): Builder
    {
        return $query->where('status', 'scheduled')
            ->where('departs_at', '>', now())
            ->whereHas('route', fn (Builder $route) => $route->where('is_active', true)
                ->whereHas('origin', fn (Builder $locality) => $locality->where('is_active', true))
                ->whereHas('destination', fn (Builder $locality) => $locality->where('is_active', true)));
    }
}
