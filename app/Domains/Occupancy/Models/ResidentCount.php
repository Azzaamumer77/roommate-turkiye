<?php

namespace App\Domains\Occupancy\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * How many residents of a home belong to one group, as reported by the
 * publisher. Never a record about a person.
 *
 * @property string $category
 * @property int|null $reference_id
 * @property int $residents
 */
class ResidentCount extends Model
{
    public $timestamps = false;

    protected $table = 'property_resident_counts';

    protected $fillable = ['category', 'reference_id', 'residents'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['reference_id' => 'integer', 'residents' => 'integer'];
    }
}
