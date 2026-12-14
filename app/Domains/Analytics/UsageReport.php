<?php

namespace App\Domains\Analytics;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Counts of recorded events only. Nothing is estimated or filled in. */
final class UsageReport
{
    /** Searches whose filters are tallied, newest first. */
    private const SEARCH_SAMPLE = 5000;

    /**
     * @return array{days: int, totals: array<string, int>, filters: array<int, array{label: string, value: int}>}
     */
    public function lastDays(int $days): array
    {
        $since = now()->subDays($days);
        $events = fn (): Builder => DB::table('events')->where('occurred_at', '>=', $since);
        $counts = $events()->groupBy('name')->selectRaw('name, count(*) as total')->pluck('total', 'name');
        $count = fn (EventName ...$names) => (int) array_sum(array_map(fn (EventName $n) => $counts[$n->value] ?? 0, $names));

        $filters = [];
        $searches = $events()->where('name', EventName::SearchPerformed->value)
            ->orderByDesc('id')->limit(self::SEARCH_SAMPLE)->pluck('properties');
        foreach ($searches as $json) {
            foreach (array_keys((array) json_decode((string) $json, true)) as $key) {
                if (! in_array($key, ['results', 'sort', 'page'], true)) {
                    $filters[$key] = ($filters[$key] ?? 0) + 1;
                }
            }
        }
        arsort($filters);
        $top = [];
        foreach (array_slice($filters, 0, 10, true) as $key => $value) {
            $top[] = ['label' => (string) $key, 'value' => $value];
        }

        return [
            'days' => $days,
            'totals' => [
                'page_views' => $count(EventName::PageViewed),
                // A session is counted once per day; there is no cross-day identifier.
                'sessions' => $events()->where('name', EventName::PageViewed->value)->distinct()->count('session_hash'),
                'registrations' => $count(EventName::UserRegistered),
                'views' => $count(EventName::ListingViewed),
                'searches' => $count(EventName::SearchPerformed),
                'favorites' => $count(EventName::ListingFavorited),
                'contacts' => $count(EventName::ContactRequested),
                'phone_clicks' => $count(EventName::PhoneClicked),
                'share_clicks' => $count(EventName::ShareClicked, EventName::LinkCopied),
                'new_listings' => $count(EventName::ListingCreated),
                'active_publishers' => DB::table('events')
                    ->join('listings', 'listings.id', '=', 'events.listing_id')
                    ->whereColumn('events.user_id', 'listings.publisher_id')
                    ->whereIn('events.name', [EventName::ListingCreated->value, EventName::ListingStatusChanged->value, EventName::ListingPriceChanged->value])
                    ->where('events.occurred_at', '>=', $since)
                    ->distinct()->count('listings.publisher_id'),
            ],
            'filters' => $top,
        ];
    }
}
