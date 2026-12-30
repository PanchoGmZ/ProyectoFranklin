<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Departure extends Model
{
    use HasFactory;

    protected $fillable = ['route_id', 'vehicle_id', 'departs_at', 'fare_minor', 'status'];

    protected function casts(): array
    {
        return ['departs_at' => 'immutable_datetime'];
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(TransportRoute::class, 'route_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function scopeBookable(Builder $query): Builder
    {
        return $query->where('status', 'scheduled')
            ->where('departs_at', '>', now())
            ->whereHas('route', fn (Builder $route) => $route->where('is_active', true)
                ->whereHas('origin', fn (Builder $locality) => $locality->where('is_active', true))
                ->whereHas('destination', fn (Builder $locality) => $locality->where('is_active', true)));
    }
}
