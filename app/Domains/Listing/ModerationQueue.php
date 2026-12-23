<?php

namespace App\Domains\Listing;

use App\Domains\Listing\Models\Listing;
use Illuminate\Support\Facades\DB;

/** What is waiting for a moderator. */
final class ModerationQueue
{
    public static function pending(): int
    {
        return Listing::query()->where('status', ListingStatus::Submitted->value)->whereNull('archived_at')->count();
    }

    /** Open reports about listings and about people, in one query. */
    public static function openReports(): int
    {
        return (int) DB::selectOne(
            'select (select count(*) from listing_reports where status = ?) + (select count(*) from user_reports where status = ?) as total',
            ['open', 'open'],
        )->total;
    }

    public static function size(): int
    {
        return self::pending() + self::openReports();
    }
}
