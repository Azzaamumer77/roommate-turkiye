<?php

namespace App\Domains\Listing;

use App\Domains\Listing\Models\Listing;
use Illuminate\Database\Eloquent\Builder;

/**
 * Splits a set of listings into groups that add up to the whole, so a chart and
 * the cards beside it always agree. "Published" means publicly visible; a
 * listing a moderator has suspended is counted as suspended, whatever its
 * status; a published one that is hidden for any other reason (an expired date,
 * a suspended publisher) is counted as "hidden".
 */
final class ListingBreakdown
{
    /**
     * @param  Builder<Listing>  $listings  the listings to describe, archived ones already left out
     * @param  int  $visible  how many of them are publicly visible
     * @return array{total: int, suspended: int, counts: array<string, int>, statuses: list<array{status: string, value: int}>}
     */
    public static function of(Builder $listings, int $visible): array
    {
        $rows = (clone $listings)->toBase()
            ->selectRaw('status, suspended_at is not null as held, count(*) as total')
            ->groupBy('status')->groupByRaw('suspended_at is not null')->get();

        $net = [];
        $total = 0;
        $suspended = 0;
        $heldPublished = 0;
        $published = 0;

        foreach ($rows as $row) {
            $count = (int) $row->total;
            $total += $count;

            if ($row->held) {
                $suspended += $count;
                $heldPublished += $row->status === ListingStatus::Published->value ? $count : 0;

                continue;
            }
            $net[$row->status] = ($net[$row->status] ?? 0) + $count;
        }
        $published = ($net[ListingStatus::Published->value] ?? 0) + $heldPublished;

        $counts = [];
        foreach (ListingStatus::cases() as $status) {
            $counts[$status->value] = $status === ListingStatus::Published ? $visible : ($net[$status->value] ?? 0);
        }
        $counts['suspended'] = $suspended;
        $counts['hidden'] = max(0, $published - $heldPublished - $visible);

        return [
            'total' => $total,
            'suspended' => $suspended,
            'counts' => $counts,
            'statuses' => array_values(array_filter(
                array_map(fn (string $status, int $value) => ['status' => $status, 'value' => $value], array_keys($counts), $counts),
                fn (array $row) => $row['value'] > 0,
            )),
        ];
    }
}
