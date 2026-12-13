<?php

namespace App\Domains\Reference\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Neighborhood extends ReferenceModel
{
    /** @return BelongsTo<District, $this> */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }
}
