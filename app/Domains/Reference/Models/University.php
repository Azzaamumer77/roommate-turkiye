<?php

namespace App\Domains\Reference\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class University extends ReferenceModel
{
    /** @return BelongsTo<Province, $this> */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }
}
