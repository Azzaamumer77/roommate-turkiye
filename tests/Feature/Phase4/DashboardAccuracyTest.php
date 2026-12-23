<?php

use App\Domains\Identity\StaffRole;
use App\Domains\Listing\ListingBreakdown;
use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\ListingWorkflow;
use App\Domains\Listing\Models\Listing;
use App\Domains\Messaging\Models\Inquiry;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

function published(array $attributes = []): Listing
{
    $listing = Listing::factory()->create($attributes);
    $workflow = app(ListingWorkflow::class);
    $workflow->transition($listing, ListingStatus::Submitted);
    $workflow->transition($listing, ListingStatus::Approved);

    return $workflow->transition($listing, ListingStatus::Published);
}

test('the status groups add up to every listing and match the published card', function () {
    $this->seed(RoleSeeder::class);
    published();
    published();
    $held = published();
    app(ListingWorkflow::class)->suspend($held, staff(StaffRole::Admin));
    // Published, but past its date: still "published" in the database, not public.
    published()->forceFill(['expires_at' => now()->subDay()])->save();
    Listing::factory()->create();

    $this->actingAs(staff(StaffRole::Admin))->get('/admin')->assertInertia(function (Page $page) {
        $props = $page->toArray()['props'];
        $rows = collect($props['market']['statuses'])->pluck('value', 'status');

        expect($props['counts']['published'])->toBe(2)
            ->and($rows['published'])->toBe(2)
            ->and($rows['suspended'])->toBe(1)
            ->and($rows['hidden'])->toBe(1)
            ->and($rows['draft'])->toBe(1)
            ->and($rows->sum())->toBe($props['market']['listings'])
            ->and($props['market']['suspended'])->toBe(1);
    });
});

test('a publisher sees the same groups for their own listings only', function () {
    $mine = published();
    published();
    $held = Listing::factory()->create(['property_id' => $mine->property_id]);
    DB::table('listings')->where('id', $held->id)->update(['status' => 'rented']);

    $this->actingAs($mine->publisher)->get('/dashboard')->assertInertia(function (Page $page) {
        $publisher = $page->toArray()['props']['publisher'];

        expect($publisher['active'])->toBe(1)
            ->and($publisher['listings'])->toBe(2)
            ->and(collect($publisher['statuses'])->sum('value'))->toBe($publisher['listings']);
    });
});

test('the breakdown never loses or invents a listing', function () {
    published();
    $breakdown = ListingBreakdown::of(Listing::query(), 0);

    expect($breakdown['total'])->toBe(1)
        ->and($breakdown['counts']['hidden'])->toBe(1)
        ->and(array_sum($breakdown['counts']))->toBe(1);
});

test('contact charts come from stored enquiries, and are empty without them', function () {
    $this->seed(RoleSeeder::class);
    $listing = published();
    $admin = staff(StaffRole::Admin);

    $this->actingAs($admin)->get('/admin')->assertInertia(function (Page $page) {
        expect(collect($page->toArray()['props']['engagement']['contactDays'])->sum('value'))->toBe(0);
    });

    // A recorded event is not an enquiry.
    DB::table('events')->insert(['name' => 'contact_requested', 'listing_id' => $listing->id, 'occurred_at' => now()]);
    Inquiry::create(['listing_id' => $listing->id, 'publisher_id' => $listing->publisher_id, 'seeker_id' => User::factory()->create()->id, 'type' => 'other', 'message' => 'Hello']);

    $this->actingAs($admin)->get('/admin')->assertInertia(function (Page $page) {
        expect(collect($page->toArray()['props']['engagement']['contactDays'])->sum('value'))->toBe(1);
    });
});

test('the dashboards stay within a small number of queries', function (string $path, int $limit) {
    $this->seed(RoleSeeder::class);
    published();
    $user = $path === '/admin' ? staff(StaffRole::Admin) : Listing::query()->first()->publisher;

    DB::enableQueryLog();
    $this->actingAs($user)->get($path)->assertOk();
    $count = count(DB::getQueryLog());

    expect($count)->toBeLessThanOrEqual($limit);
})->with([['/admin', 40], ['/dashboard', 30]]);
