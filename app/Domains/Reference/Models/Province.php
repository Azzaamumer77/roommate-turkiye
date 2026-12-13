<?php

namespace App\Domains\Reference\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Province extends ReferenceModel
{
    /** @return HasMany<District, $this> */
    public function districts(): HasMany
    {
        return $this->hasMany(District::class);
    }
}
