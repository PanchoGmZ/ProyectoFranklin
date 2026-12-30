<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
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

    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class);
    }
}
