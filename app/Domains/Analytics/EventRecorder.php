<?php

namespace App\Domains\Analytics;

use Illuminate\Support\Facades\DB;

/**
 * Writes analytics events. No IP address or user agent is stored, and the
 * session is kept only as a hash that changes every day.
 */
final class EventRecorder
{
    /** @param  array<string, mixed>  $properties */
    public function record(EventName $name, ?int $listingId = null, array $properties = []): void
    {
        // Obvious crawlers are not counted as visitors.
        if (preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit/i', (string) request()->userAgent()) === 1) {
            return;
        }

        $session = request()->hasSession() ? request()->session()->getId() : null;

        DB::table('events')->insert([
            'name' => $name->value,
            'listing_id' => $listingId,
            'user_id' => auth()->id(),
            'session_hash' => $session === null ? null : hash_hmac('sha256', $session.'|'.now()->toDateString(), (string) config('app.key')),
            'locale' => app()->getLocale(),
            'properties' => $properties === [] ? null : json_encode($properties),
            'occurred_at' => now(),
        ]);
    }
}
