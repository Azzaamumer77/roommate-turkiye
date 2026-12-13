<?php

use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\ListingWorkflow;
use App\Domains\Listing\Models\Listing;
use App\Domains\Occupancy\Models\Occupancy;
use App\Domains\Property\Models\Bed;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\Room;
use App\Domains\Reference\ImportReferenceData;
use App\Domains\Reference\Models\Amenity;
use App\Domains\Reference\Models\District;
use App\Domains\Reference\Models\ListingType;
use App\Domains\Reference\Models\Neighborhood;
use App\Domains\Reference\Models\PropertyType;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    app(ImportReferenceData::class)->run();
    $this->seed(RoleSeeder::class);
    $this->owner = user();
});

function propertyInput(array $overrides = []): array
{
    $district = District::where('name', 'Kadıköy')->firstOrFail();

    return [
        'title' => 'Three room flat in Moda',
        'property_type_id' => PropertyType::where('code', 'apartment')->value('id'),
        'province_id' => $district->province_id,
        'district_id' => $district->id,
        'neighborhood_id' => Neighborhood::where('district_id', $district->id)->where('name', 'Caferağa')->value('id'),
        'total_rooms' => 4, 'bedrooms' => 3, 'bathrooms' => 2,
        'furnished' => 'full', 'heating' => 'combi',
        'amenities' => [Amenity::where('code', 'elevator')->value('id')],
        ...$overrides,
    ];
}

function listingInput(Property $property, array $overrides = []): array
{
    return [
        'property_id' => $property->id,
        'listing_type_id' => ListingType::where('code', 'apartment')->value('id'),
        'title' => 'Bright flat near the ferry',
        'description' => 'A quiet and bright flat, a short walk from the ferry.',
        'text_locale' => 'en',
        'rent' => '30000.50', 'deposit' => '60000', 'commission' => '0',
        'bills_included' => false,
        'available_from' => now()->addMonth()->toDateString(),
        'min_stay_months' => 12,
        'gender_preference' => 'any',
        ...$overrides,
    ];
}

test('a publisher creates a property, rooms and beds', function () {
    $this->actingAs($this->owner)->post('/my/properties', propertyInput())->assertSessionHasNoErrors()->assertRedirect();
    $property = Property::firstOrFail();

    expect($property->owner_id)->toBe($this->owner->id)->and($property->amenities)->toHaveCount(1);

    $this->post("/my/properties/{$property->id}/rooms", [
        'name' => 'Room 1', 'room_type' => 'bedroom', 'is_private' => false, 'gender_preference' => 'female',
        'capacity' => 1, 'is_available' => true, 'furnished' => 'full',
    ])->assertSessionHasNoErrors();
    $room = Room::firstOrFail();
    $bed = ['label' => 'A', 'bed_type' => 'single', 'is_available' => true, 'occupancy_status' => 'vacant'];

    $this->post("/my/rooms/{$room->id}/beds", $bed)->assertSessionHasNoErrors();
    $this->post("/my/rooms/{$room->id}/beds", [...$bed, 'label' => 'B'])->assertSessionHasErrors('label');

    expect(Bed::count())->toBe(1);
    $this->get("/my/properties/{$property->id}/edit")->assertOk();
});

test('a district must belong to its province and a neighbourhood to its district', function () {
    $ankara = District::where('name', 'Çankaya')->firstOrFail();

    $this->actingAs($this->owner)->post('/my/properties', propertyInput(['district_id' => $ankara->id]))
        ->assertSessionHasErrors(['district_id', 'neighborhood_id']);
});

test('a listing goes from draft to public only through review', function () {
    $this->actingAs($this->owner)->post('/my/properties', propertyInput());
    $property = Property::firstOrFail();

    $this->post('/my/listings', listingInput($property))->assertSessionHasNoErrors();
    $listing = Listing::firstOrFail();

    expect($listing->status)->toBe(ListingStatus::Draft)->and($listing->rent)->toBe('30000.50');

    // A draft cannot be published, and the publisher cannot approve it.
    $status = "/my/listings/{$listing->id}/status";
    $this->post($status, ['to' => 'published'])->assertSessionHasErrors('to');
    $this->post($status, ['to' => 'approved'])->assertSessionHasErrors('to');
    $this->post($status, ['to' => 'submitted'])->assertSessionHasNoErrors();

    app(ListingWorkflow::class)->transition($listing->refresh(), ListingStatus::Approved);
    $this->post($status, ['to' => 'published'])->assertSessionHasNoErrors();

    expect($listing->refresh()->isVisible())->toBeTrue();

    // A new price stays live; new wording goes back to review.
    $url = "/my/listings/{$listing->id}";
    $this->patch($url, listingInput($property, ['rent' => '32000']))->assertSessionHasNoErrors();
    expect($listing->refresh()->status)->toBe(ListingStatus::Published);

    $this->patch($url, listingInput($property, ['rent' => '32000', 'title' => 'A different title']))->assertSessionHasNoErrors();
    expect($listing->refresh()->status)->toBe(ListingStatus::Submitted)
        ->and(DB::table('listing_price_history')->count())->toBe(2);
});

test('the unit must suit the kind of listing', function () {
    $property = Property::factory()->create(['owner_id' => $this->owner->id]);
    $bedSpace = ListingType::where('code', 'bed_space')->value('id');

    $this->actingAs($this->owner)->post('/my/listings', listingInput($property, ['listing_type_id' => $bedSpace]))
        ->assertSessionHasErrors('room_id');
});

test('nobody can touch another publisher’s property or listing', function () {
    $listing = Listing::factory()->create();
    $property = $listing->property;
    $room = Room::factory()->for($property)->create();
    $bed = Bed::factory()->for($room)->create();

    $this->actingAs($this->owner);
    $this->get("/my/properties/{$property->id}/edit")->assertForbidden();
    $this->patch("/my/properties/{$property->id}", propertyInput())->assertForbidden();
    $this->post("/my/properties/{$property->id}/rooms", [])->assertForbidden();
    $this->post("/my/rooms/{$room->id}/beds", [])->assertForbidden();
    $this->delete("/my/beds/{$bed->id}")->assertForbidden();
    $this->post("/my/properties/{$property->id}/residents", [])->assertForbidden();
    $this->get("/my/listings/{$listing->id}/edit")->assertForbidden();
    $this->patch("/my/listings/{$listing->id}", listingInput($property))->assertForbidden();
    $this->post("/my/listings/{$listing->id}/status", ['to' => 'submitted'])->assertForbidden();
    $this->post('/my/listings', listingInput($property))->assertForbidden();
    $this->get('/my/listings')->assertInertia(fn (Page $page) => $page->has('listings', 0)->has('properties', 0));

    // Nor can a visitor see a listing that is not public.
    $this->get(listingUrl($listing))->assertNotFound();
});

test('browser events are accepted only for public listings and known names', function () {
    $listing = Listing::factory()->create();

    $this->postJson('/events', ['name' => 'share_clicked', 'listing' => $listing->id])->assertNoContent();
    $this->postJson('/events', ['name' => 'listing_published', 'listing' => $listing->id])->assertUnprocessable();

    expect(DB::table('events')->where('name', 'share_clicked')->count())->toBe(0);
});

test('browsing does not use up the report limit', function () {
    $listing = Listing::factory()->create();
    $workflow = app(ListingWorkflow::class);
    foreach ([ListingStatus::Submitted, ListingStatus::Approved, ListingStatus::Published] as $status) {
        $workflow->transition($listing, $status);
    }

    foreach (range(1, 8) as $ignored) {
        $this->getJson('/locations/districts?province=1')->assertOk();
    }

    $this->post("/listings/{$listing->id}/report", ['reason' => 'other'])->assertRedirect();
});

test('a publisher records a resident, then withdraws consent and ends the stay', function () {
    $property = Property::factory()->create(['owner_id' => $this->owner->id]);
    $bed = Bed::factory()->for(Room::factory()->for($property)->create())->create();

    $this->actingAs($this->owner)->post("/my/properties/{$property->id}/residents", [
        'bed_id' => $bed->id, 'gender' => 'female', 'starts_on' => now()->subMonth()->toDateString(), 'consent' => true,
    ])->assertSessionHasNoErrors()->assertRedirect();
    $resident = Occupancy::firstOrFail();

    $this->patch("/my/residents/{$resident->id}/withdraw")->assertRedirect();
    $this->patch("/my/residents/{$resident->id}/end")->assertRedirect();
    expect($resident->refresh()->ends_on)->not->toBeNull();

    $this->actingAs(user())->patch("/my/residents/{$resident->id}/end")->assertForbidden();
});
