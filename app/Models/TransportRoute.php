<?php

namespace App\Models;

use Database\Factories\TransportRouteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $origin_locality_id
 * @property int $destination_locality_id
 * @property bool $is_active
 * @property-read Locality $origin
 * @property-read Locality $destination
 */
class TransportRoute extends Model
{
    /** @use HasFactory<TransportRouteFactory> */
    use HasFactory;

    protected $table = 'routes';

    protected $fillable = ['origin_locality_id', 'destination_locality_id', 'is_active'];

    /** @return BelongsTo<Locality, $this> */
    public function origin(): BelongsTo
    {
        return $this->belongsTo(Locality::class, 'origin_locality_id');
    }

    /** @return BelongsTo<Locality, $this> */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Locality::class, 'destination_locality_id');
    }
}
