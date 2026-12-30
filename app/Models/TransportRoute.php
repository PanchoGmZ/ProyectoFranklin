<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportRoute extends Model
{
    use HasFactory;

    protected $table = 'routes';

    protected $fillable = ['origin_locality_id', 'destination_locality_id', 'is_active'];

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Locality::class, 'origin_locality_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Locality::class, 'destination_locality_id');
    }
}
