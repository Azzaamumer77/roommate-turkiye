<?php

namespace App\Domains\Occupancy\Models;

use Illuminate\Database\Eloquent\Model;

class ConsentRecord extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['granted_at' => 'datetime', 'withdrawn_at' => 'datetime'];
    }
}
