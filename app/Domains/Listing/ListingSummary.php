<?php

namespace App\Domains\Listing;

use App\Domains\Listing\Models\Listing;

/**
 * One line about a listing for a dashboard, for someone already allowed to see
 * it. No address and no coordinates.
 */
final class ListingSummary
{
    /** @return array<string, mixed> */
    public static function of(Listing $listing): array
    {
        return [
            'id' => $listing->id,
            'title' => $listing->title,
            'status' => $listing->suspended_at !== null ? 'suspended' : $listing->status->value,
            'type' => $listing->type->label(),
            'district' => $listing->property->district->label(),
            'rent' => (float) $listing->rent,
            'image' => $listing->property->photos->first()?->url('thumb'),
            'date' => $listing->created_at?->toDateString(),
        ];
    }
}
