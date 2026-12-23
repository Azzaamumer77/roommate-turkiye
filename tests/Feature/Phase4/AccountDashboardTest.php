<?php

use App\Domains\Analytics\EventName;
use App\Domains\Listing\Models\Listing;
use App\Domains\Messaging\Models\Inquiry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('counts only the signed-in publisher\'s own figures', function () {
    $mine = Listing::factory()->create();
    $other = Listing::factory()->create();
    $seeker = User::factory()->create();

    foreach ([$mine, $other, $other] as $listing) {
        DB::table('events')->insert(['name' => EventName::ListingViewed->value, 'listing_id' => $listing->id, 'occurred_at' => now()]);
        Inquiry::create(['listing_id' => $listing->id, 'publisher_id' => $listing->publisher_id, 'seeker_id' => $seeker->id, 'type' => 'other', 'message' => 'Private words', 'phone' => '+905550000000']);
    }

    $this->actingAs($mine->publisher)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('publisher.views', 1)
        ->where('publisher.inquiries', 1)
        ->has('publisher.recent', 1)
        ->where('publisher.recent.0.id', $mine->id)
        ->has('publisher.messages', 1)
        ->where('publisher.messages.0.listing', $mine->title)
        ->missing('publisher.messages.0.message')
        ->missing('publisher.messages.0.phone'));
});
