<?php

namespace App\Models;

use Database\Factories\LocalityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property bool $is_active
 */
class Locality extends Model
{
    /** @use HasFactory<LocalityFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'is_active'];
}
