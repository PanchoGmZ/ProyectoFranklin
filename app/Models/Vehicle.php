<?php

namespace App\Models;

use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $brand
 * @property string $model
 * @property int $passenger_capacity
 * @property string $seat_prefix
 * @property string|null $driver_name
 * @property string|null $driver_document_number
 * @property string|null $driver_phone
 * @property bool $is_active
 * @property-read Collection<int, Seat> $seats
 */
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'brand',
        'model',
        'passenger_capacity',
        'seat_prefix',
        'driver_name',
        'driver_document_number',
        'driver_phone',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['passenger_capacity' => 'integer', 'is_active' => 'boolean'];
    }

    /** @return HasMany<Seat, $this> */
    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class);
    }
}
