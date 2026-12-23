<?php

namespace App\Domains\Places\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A place mapped in OpenStreetMap. Public data only: nothing here comes from
 * a publisher or a listing.
 *
 * @property int $id
 * @property string $osm_type n, w or r
 * @property int $osm_id
 * @property string $category
 * @property string|null $name
 * @property array<string, string>|null $names
 */
class Place extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['names' => 'array', 'latitude' => 'float', 'longitude' => 'float'];
    }
}
