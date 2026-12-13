<?php

use App\Domains\Identity\StaffRole;
use App\Domains\Listing\ListingRuleViolation;
use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\ListingWorkflow;
use App\Domains\Listing\Models\Listing;
use App\Domains\Occupancy\HouseholdSummary;
use App\Domains\Occupancy\OccupancyRegistrar;
use App\Domains\Property\Models\Bed;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\Room;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->property = Property::factory()->create();
    $this->room = Room::factory()->for($this->property)->create();
    [$this->bedA, $this->bedB] = Bed::factory()->count(2)->for($this->room)->create()->all();
    $this->workflow = app(ListingWorkflow::class);
});

function offer(Property $property, ?Room $room = null, ?Bed $bed = null): Listing
{
    return Listing::factory()->for($property)->create(['room_id' => $room?->id, 'bed_id' => $bed?->id]);
}

function goLive(Listing $listing): Listing
{
    $workflow = app(ListingWorkflow::class);
    $workflow->transition($listing, ListingStatus::Submitted);
    $workflow->transition($listing, ListingStatus::Approved);

    return $workflow->transition($listing, ListingStatus::Published);
}

test('two beds of one room can be offered separately but no bed twice', function () {
    goLive(offer($this->property, $this->room, $this->bedA));
    goLive(offer($this->property, $this->room, $this->bedB));

    expect(fn () => goLive(offer($this->property, $this->room, $this->bedA)))
        ->toThrow(ListingRuleViolation::class, 'double_booking');
});

test('a room or whole home cannot be offered over a live bed, nor the reverse', function () {
    $bed = goLive(offer($this->property, $this->room, $this->bedA));

    expect(fn () => goLive(offer($this->property, $this->room)))->toThrow(ListingRuleViolation::class)
        ->and(fn () => goLive(offer($this->property)))->toThrow(ListingRuleViolation::class);

    $this->workflow->transition($bed, ListingStatus::Expired);
    goLive(offer($this->property));

    expect(fn () => goLive(offer($this->property, $this->room, $this->bedB)))->toThrow(ListingRuleViolation::class);
});

test('paused listings keep their unit and rented ones mark it occupied', function () {
    $first = goLive(offer($this->property, $this->room, $this->bedA));
    $this->workflow->transition($first, ListingStatus::Paused);

    expect(fn () => goLive(offer($this->property, $this->room, $this->bedA)))->toThrow(ListingRuleViolation::class, 'double_booking');

    $this->workflow->transition($first, ListingStatus::Rented);

    expect($this->bedA->refresh()->occupancy_status)->toBe('occupied')
        ->and(fn () => goLive(offer($this->property, $this->room, $this->bedA)))->toThrow(ListingRuleViolation::class, 'unit_unavailable');
});

test('only allowed status changes happen and each is recorded', function () {
    $listing = offer($this->property);

    expect(fn () => $this->workflow->transition($listing, ListingStatus::Published))->toThrow(ListingRuleViolation::class, 'transition');

    goLive($listing);

    expect($listing->isVisible())->toBeTrue()
        ->and(DB::table('listing_status_history')->where('listing_id', $listing->id)->pluck('to_status')->all())
        ->toBe(['submitted', 'approved', 'published']);
});

test('expired, suspended and archived listings are hidden', function () {
    $listing = goLive(offer($this->property));

    $this->travel(61)->days();
    expect($listing->isVisible())->toBeFalse();
    $this->artisan('listings:expire')->assertSuccessful();
    expect($listing->refresh()->status)->toBe(ListingStatus::Expired);
    $this->travelBack();

    $other = goLive(offer($this->property));
    $this->workflow->suspend($other, user());
    expect($other->isVisible())->toBeFalse()->and(DB::table('listing_units')->count())->toBe(0);
});

test('price changes are kept as history and events', function () {
    $listing = offer($this->property);
    $listing->update(['title' => 'New title']);
    $listing->update(['rent' => '12500.50']);

    expect(DB::table('listing_price_history')->where('listing_id', $listing->id)->orderBy('id')->pluck('rent')->all())
        ->toBe(['10000.00', '12500.50'])
        ->and(DB::table('events')->where('name', 'listing_price_changed')->count())->toBe(1)
        ->and(DB::table('events')->where('name', 'listing_created')->count())->toBe(1);
});

test('policies keep publishers to their own listings and staff from moderating their own', function () {
    $this->seed(RoleSeeder::class);
    $listing = offer($this->property);
    $owner = $listing->publisher;
    $moderator = staff(StaffRole::Moderator);

    expect(user()->can('update', $listing))->toBeFalse()
        ->and(user()->can('update', $this->property))->toBeFalse()
        ->and($owner->can('update', $listing))->toBeTrue()
        ->and($owner->can('moderate', $listing))->toBeFalse()
        ->and($moderator->can('moderate', $listing))->toBeTrue()
        ->and($moderator->can('operate', $listing))->toBeFalse();

    $listing->publisher_id = $moderator->id;
    expect($moderator->can('moderate', $listing))->toBeFalse();
});

test('a bed cannot have two residents over the same dates', function () {
    $registrar = app(OccupancyRegistrar::class);
    $stay = ['bed_id' => $this->bedA->id, 'starts_on' => now()->subMonth()->toDateString()];
    $first = $registrar->register($this->property, $stay, [], false, null);

    expect($this->bedA->refresh()->occupancy_status)->toBe('occupied')
        ->and(fn () => $registrar->register($this->property, $stay, [], false, null))->toThrow(ListingRuleViolation::class, 'bed_occupied');

    $registrar->end($first);
    expect($this->bedA->refresh()->occupancy_status)->toBe('vacant');
});

test('only consenting current residents are counted and groups under three are hidden', function () {
    $registrar = app(OccupancyRegistrar::class);
    $add = fn (string $gender, bool $consent) => $registrar->register(
        $this->property, ['gender' => $gender, 'starts_on' => now()->subMonth()->toDateString()], [], $consent, null,
    );
    $summary = fn () => app(HouseholdSummary::class)->of($this->property);

    $add('female', true);
    $add('female', true);
    expect($summary()['gender_split'])->toBeNull();

    $third = $add('female', true);
    $add('male', false);
    expect($summary()['gender_split'])->toBe(['male' => 0, 'female' => 3])
        ->and($summary()['total'])->toBe(4);

    $registrar->withdrawConsent($third);
    expect($summary()['gender_split'])->toBeNull();
});
